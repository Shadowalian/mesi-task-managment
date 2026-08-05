<?php

namespace App\Actions\Design;

use App\Enums\DesignRequestStatus;
use App\Enums\DesignVersionStatus;
use App\Enums\OrderStatus;
use App\Events\DesignApproved;
use App\Models\DesignVersion;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\DesignRequestStateMachine;
use App\StateMachines\DesignVersionStateMachine;
use App\Actions\Orders\TransitionOrderStatus;
use Illuminate\Support\Facades\DB;

class ApproveDesignVersion
{
    public function __construct(
        private readonly DesignVersionStateMachine $versionStateMachine,
        private readonly DesignRequestStateMachine $requestStateMachine,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(DesignVersion $designVersion, User $reviewer, ?string $note = null): DesignVersion
    {
        return DB::transaction(function () use ($designVersion, $reviewer, $note): DesignVersion {
            $designVersion = DesignVersion::query()->lockForUpdate()->findOrFail($designVersion->getKey());
            $designRequest = $designVersion->designRequest()->lockForUpdate()->firstOrFail();

            $this->versionStateMachine->assertTransition(
                $designVersion->status,
                DesignVersionStatus::Approved,
            );

            $this->requestStateMachine->assertTransition(
                $designRequest->status,
                DesignRequestStatus::Approved,
            );

            $designVersion->update([
                'status' => DesignVersionStatus::Approved,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ]);

            $designRequest->update([
                'status' => DesignRequestStatus::Approved,
                'approved_at' => now(),
            ]);

            $order = $designRequest->order;

            if ($order !== null && in_array($order->status, [
                OrderStatus::Designing,
                OrderStatus::RevisionRequested,
                OrderStatus::WaitingDesign,
            ], true)) {
                $this->transitionOrderStatus->execute(
                    order: $order,
                    to: OrderStatus::DesignApproved,
                    changedBy: $reviewer,
                    reason: $note,
                );
            }

            $this->activityLogger->log(
                subject: $designVersion,
                event: 'design.approved',
                properties: ['note' => $note],
                description: "Design version {$designVersion->version_number} approved.",
                causer: $reviewer,
            );

            DesignApproved::dispatch($designVersion->fresh(), $reviewer);

            return $designVersion->fresh();
        });
    }
}
