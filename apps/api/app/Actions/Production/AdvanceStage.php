<?php

namespace App\Actions\Production;

use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\ProductionStage;
use App\Events\ProductionStageAdvanced;
use App\Models\ProductionJob;
use App\Models\ProductionStageEvent;
use App\Models\User;
use App\Notifications\ProductionCompletedNotification;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\ProductionStageMachine;
use Illuminate\Support\Facades\DB;

class AdvanceStage
{
    public function __construct(
        private readonly ProductionStageMachine $stageMachine,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(
        ProductionJob $job,
        ProductionStage $toStage,
        User $operator,
        ?int $machineId = null,
        float $qtyOk = 0,
        float $qtyRejected = 0,
        ?string $reason = null,
        ?string $notes = null,
        string $type = 'advance',
    ): ProductionJob {
        return DB::transaction(function () use (
            $job,
            $toStage,
            $operator,
            $machineId,
            $qtyOk,
            $qtyRejected,
            $reason,
            $notes,
            $type,
        ): ProductionJob {
            $job = ProductionJob::query()
                ->withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($job->getKey());

            $fromStage = $job->current_stage;
            $route = $job->stage_route ?? [];

            if ($type === 'rework') {
                $this->stageMachine->assertTransition($fromStage, $toStage);
                $job->increment('rework_count');
            } else {
                $this->stageMachine->assertAdvanceAlongRoute($fromStage, $toStage, $route);
            }

            $this->applyStageChange(
                job: $job,
                fromStage: $fromStage,
                toStage: $toStage,
                operator: $operator,
                machineId: $machineId,
                qtyOk: $qtyOk,
                qtyRejected: $qtyRejected,
                reason: $reason,
                notes: $notes,
                type: $type,
            );

            // Workshop finished → send the work back to the office that took the client.
            if ($toStage === ProductionStage::Completed && $type === 'advance') {
                $completedFrom = ProductionStage::Completed;
                $this->applyStageChange(
                    job: $job,
                    fromStage: $completedFrom,
                    toStage: ProductionStage::ReturnedToBranch,
                    operator: $operator,
                    machineId: null,
                    qtyOk: 0,
                    qtyRejected: 0,
                    reason: null,
                    notes: 'Returned to originating branch for customer pickup.',
                    type: 'advance',
                );
                $toStage = ProductionStage::ReturnedToBranch;
            }

            if ($toStage === ProductionStage::ReturnedToBranch) {
                $this->markOrderReadyForPickup($job, $operator);
                $this->notifyProductionCompleted($job->fresh());
            }

            return $job->fresh();
        });
    }

    private function applyStageChange(
        ProductionJob $job,
        ?ProductionStage $fromStage,
        ProductionStage $toStage,
        User $operator,
        ?int $machineId,
        float $qtyOk,
        float $qtyRejected,
        ?string $reason,
        ?string $notes,
        string $type,
    ): void {
        ProductionStageEvent::query()->create([
            'production_job_id' => $job->getKey(),
            'from_stage' => $fromStage?->value,
            'to_stage' => $toStage->value,
            'machine_id' => $machineId,
            'operator_id' => $operator->getKey(),
            'type' => $type,
            'qty_ok' => $qtyOk,
            'qty_rejected' => $qtyRejected,
            'reason' => $reason,
            'notes' => $notes,
            'started_at' => now(),
            'ended_at' => now(),
            'created_at' => now(),
        ]);

        $job->current_stage = $toStage;
        $job->qty_done = (float) $job->qty_done + $qtyOk;
        $job->qty_rejected = (float) $job->qty_rejected + $qtyRejected;

        if ($machineId !== null) {
            $job->machine_id = $machineId;
        }

        if ($fromStage === ProductionStage::Waiting && $job->started_at === null) {
            $job->started_at = now();
        }

        if ($toStage === ProductionStage::Completed) {
            $job->completed_at = now();
            $job->status = ProductionJobStatus::Completed;
        }

        $job->save();

        $this->activityLogger->log(
            subject: $job,
            event: 'production.stage_advanced',
            properties: [
                'from' => $fromStage?->value,
                'to' => $toStage->value,
                'type' => $type,
            ],
            description: "Production job advanced to {$toStage->label()}.",
            causer: $operator,
        );

        ProductionStageAdvanced::dispatch($job->fresh(), $fromStage, $toStage, $operator);
    }

    private function markOrderReadyForPickup(ProductionJob $job, User $operator): void
    {
        $order = $job->order()->withoutGlobalScopes()->lockForUpdate()->first();

        if ($order === null) {
            return;
        }

        $pending = ProductionJob::query()
            ->where('order_id', $order->id)
            ->where('id', '!=', $job->id)
            ->whereNotIn('current_stage', [
                ProductionStage::Completed->value,
                ProductionStage::ReturnedToBranch->value,
            ])
            ->where('status', '!=', ProductionJobStatus::Cancelled->value)
            ->exists();

        if ($pending) {
            return;
        }

        while ($order->status !== OrderStatus::ReadyForPickup) {
            $next = match ($order->status) {
                OrderStatus::DesignApproved => OrderStatus::WaitingProduction,
                OrderStatus::WaitingProduction => OrderStatus::Printing,
                OrderStatus::Printing => OrderStatus::Finishing,
                OrderStatus::Finishing => OrderStatus::QualityCheck,
                OrderStatus::QualityCheck => OrderStatus::Packaging,
                OrderStatus::Packaging => OrderStatus::ReadyForPickup,
                default => null,
            };

            if ($next === null) {
                // Last resort: if somehow still short of pickup, stop without rolling back
                // the production return — desk can still see returned_to_branch on the job.
                break;
            }

            $order = $this->transitionOrderStatus->execute(
                order: $order,
                to: $next,
                changedBy: $operator,
                reason: $next === OrderStatus::ReadyForPickup
                    ? 'Workshop finished; returned to branch for customer pickup.'
                    : 'Workshop progress synced.',
            );
        }
    }

    private function notifyProductionCompleted(ProductionJob $job): void
    {
        $order = $job->order()->withoutGlobalScopes()->with([
            'creator',
            'assignedManager',
            'assignedReceptionist',
        ])->first();

        $recipients = collect([
            $order?->assignedReceptionist,
            $order?->creator,
            $order?->assignedManager,
        ])->filter()->unique('id');

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(new ProductionCompletedNotification($job));
            } catch (\Throwable) {
                // Stage advance already saved.
            }
        }
    }
}
