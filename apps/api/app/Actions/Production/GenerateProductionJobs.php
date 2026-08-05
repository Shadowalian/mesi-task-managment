<?php

namespace App\Actions\Production;

use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Models\Order;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Production\ProductionRoutingService;
use App\Services\Production\WorkshopResolver;
use App\Support\SequenceGenerator;
use App\Actions\Orders\TransitionOrderStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateProductionJobs
{
    public function __construct(
        private readonly ProductionRoutingService $routingService,
        private readonly WorkshopResolver $workshopResolver,
        private readonly SequenceGenerator $sequenceGenerator,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /** @return Collection<int, ProductionJob> */
    public function execute(Order $order, User $actor): Collection
    {
        return DB::transaction(function () use ($order, $actor): Collection {
            $order = Order::query()->lockForUpdate()->with('items.product')->findOrFail($order->getKey());
            $workshop = $this->workshopResolver->forOrder($order);

            $jobs = collect();

            foreach ($order->items as $item) {
                if ($item->productionJob()->exists()) {
                    continue;
                }

                $route = $this->routingService->resolveForOrderItem($item);
                $initialStage = $this->routingService->initialStage($route);

                $job = ProductionJob::query()->create([
                    'number' => $this->generateJobNumber($order),
                    'order_id' => $order->getKey(),
                    'order_item_id' => $item->getKey(),
                    'branch_id' => $workshop->id,
                    'stage_route' => $route,
                    'current_stage' => $initialStage,
                    'status' => ProductionJobStatus::Open,
                    'qty_planned' => $item->qty,
                    'priority' => $order->priority,
                ]);

                $jobs->push($job);
            }

            if ($jobs->isNotEmpty() && $order->status === OrderStatus::WaitingProduction) {
                $this->transitionOrderStatus->execute(
                    order: $order,
                    to: OrderStatus::Printing,
                    changedBy: $actor,
                    reason: 'Production jobs generated.',
                );
            }

            $this->activityLogger->log(
                subject: $order,
                event: 'production.jobs_generated',
                properties: ['count' => $jobs->count()],
                description: "{$jobs->count()} production job(s) generated.",
                causer: $actor,
            );

            return $jobs;
        });
    }

    private function generateJobNumber(Order $order): string
    {
        $prefix = $this->sequenceGenerator->monthlyPrefix('PJ');

        return $this->sequenceGenerator->next($prefix, function () use ($prefix): int {
            $latest = ProductionJob::query()
                ->where('number', 'like', $prefix.'-%')
                ->lockForUpdate()
                ->orderByDesc('number')
                ->value('number');

            if ($latest === null) {
                return 0;
            }

            $parts = explode('-', $latest);

            return (int) end($parts);
        });
    }
}
