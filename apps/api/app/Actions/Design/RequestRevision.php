<?php

namespace App\Actions\Design;

use App\Enums\DesignRequestStatus;
use App\Enums\DesignVersionStatus;
use App\Enums\OrderStatus;
use App\Models\DesignVersion;
use App\Models\RevisionComment;
use App\Models\User;
use App\Notifications\RevisionRequestedNotification;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\DesignRequestStateMachine;
use App\StateMachines\DesignVersionStateMachine;
use App\Actions\Orders\TransitionOrderStatus;
use Illuminate\Support\Facades\DB;

class RequestRevision
{
    public function __construct(
        private readonly DesignVersionStateMachine $versionStateMachine,
        private readonly DesignRequestStateMachine $requestStateMachine,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(
        DesignVersion $designVersion,
        User $reviewer,
        string $comment,
        ?array $annotation = null,
    ): RevisionComment {
        return DB::transaction(function () use ($designVersion, $reviewer, $comment, $annotation): RevisionComment {
            $designVersion = DesignVersion::query()->lockForUpdate()->findOrFail($designVersion->getKey());
            $designRequest = $designVersion->designRequest()->lockForUpdate()->firstOrFail();

            $this->versionStateMachine->assertTransition(
                $designVersion->status,
                DesignVersionStatus::Rejected,
            );

            $this->requestStateMachine->assertTransition(
                $designRequest->status,
                DesignRequestStatus::ChangesRequested,
            );

            $designVersion->update([
                'status' => DesignVersionStatus::Rejected,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ]);

            $designRequest->update([
                'status' => DesignRequestStatus::ChangesRequested,
                'revision_count' => $designRequest->revision_count + 1,
            ]);

            $revisionComment = RevisionComment::query()->create([
                'design_version_id' => $designVersion->getKey(),
                'author_id' => $reviewer->getKey(),
                'body' => $comment,
                'annotation' => $annotation,
            ]);

            $order = $designRequest->order;

            if ($order !== null && $order->status === OrderStatus::Designing) {
                $this->transitionOrderStatus->execute(
                    order: $order,
                    to: OrderStatus::RevisionRequested,
                    changedBy: $reviewer,
                    reason: $comment,
                );
            }

            $this->activityLogger->log(
                subject: $designVersion,
                event: 'design.revision_requested',
                properties: ['comment' => $comment],
                description: 'Design revision requested.',
                causer: $reviewer,
            );

            try {
                $designRequest->assignedDesigner?->notify(
                    new RevisionRequestedNotification($designVersion, $comment),
                );
            } catch (\Throwable) {
                // Revision already saved.
            }

            return $revisionComment;
        });
    }
}
