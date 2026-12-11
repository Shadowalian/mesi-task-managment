<?php

namespace App\Actions\Design;

use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\DesignRequestStatus;
use App\Enums\DesignVersionStatus;
use App\Enums\OrderStatus;
use App\Events\DesignVersionSubmitted;
use App\Models\DesignRequest;
use App\Models\DesignVersion;
use App\Models\User;
use App\Notifications\DesignVersionUploadedNotification;
use App\Services\Audit\ActivityLogger;
use App\Services\Design\DesignVersionService;
use App\StateMachines\DesignRequestStateMachine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadDesignVersion
{
    public function __construct(
        private readonly DesignVersionService $designVersionService,
        private readonly DesignRequestStateMachine $requestStateMachine,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(
        DesignRequest $designRequest,
        UploadedFile $file,
        User $creator,
        ?string $changeNote = null,
        bool $submit = true,
        ?string $disk = null,
    ): DesignVersion {
        return DB::transaction(function () use (
            $designRequest,
            $file,
            $creator,
            $changeNote,
            $submit,
            $disk,
        ): DesignVersion {
            $designRequest = DesignRequest::query()
                ->withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($designRequest->getKey());

            // Designer can upload/send without a separate "Start" click.
            $this->ensureInProgress($designRequest, $creator);

            $versionNumber = $this->designVersionService->nextVersionNumber($designRequest);
            $disk ??= config('filesystems.default', 'local');

            $directory = sprintf('designs/%d', $designRequest->getKey());
            $path = $file->store($directory, $disk);
            $checksum = hash_file('sha256', $file->getRealPath());

            $status = $submit ? DesignVersionStatus::Submitted : DesignVersionStatus::Draft;

            $version = DesignVersion::query()->create([
                'design_request_id' => $designRequest->getKey(),
                'version_number' => $versionNumber,
                'created_by' => $creator->getKey(),
                'file_disk' => $disk,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'checksum' => $checksum,
                'status' => $status,
                'change_note' => $changeNote,
                'submitted_at' => $submit ? now() : null,
            ]);

            if ($submit) {
                $this->requestStateMachine->assertTransition(
                    $designRequest->status,
                    DesignRequestStatus::SubmittedForReview,
                );

                $designRequest->update([
                    'status' => DesignRequestStatus::SubmittedForReview,
                ]);

                DesignVersionSubmitted::dispatch($version, $creator);

                $this->notifyReviewers($designRequest->fresh(), $version);
            }

            $this->activityLogger->log(
                subject: $version,
                event: 'design.version_uploaded',
                properties: [
                    'design_request_id' => $designRequest->getKey(),
                    'version_number' => $versionNumber,
                    'submitted' => $submit,
                ],
                description: "Design version {$versionNumber} uploaded.",
                causer: $creator,
            );

            return $version->fresh();
        });
    }

    private function ensureInProgress(DesignRequest $designRequest, User $creator): void
    {
        if (! in_array($designRequest->status, [
            DesignRequestStatus::Assigned,
            DesignRequestStatus::ChangesRequested,
        ], true)) {
            return;
        }

        $this->requestStateMachine->assertTransition(
            $designRequest->status,
            DesignRequestStatus::InProgress,
        );

        $designRequest->update(['status' => DesignRequestStatus::InProgress]);
        $designRequest->refresh();

        $order = $designRequest->order()->withoutGlobalScopes()->first();

        if ($order === null) {
            return;
        }

        if ($order->status === OrderStatus::WaitingDesign) {
            $this->transitionOrderStatus->execute(
                order: $order,
                to: OrderStatus::Designing,
                changedBy: $creator,
                reason: 'Design work started.',
            );
        } elseif ($order->status === OrderStatus::RevisionRequested) {
            $this->transitionOrderStatus->execute(
                order: $order,
                to: OrderStatus::Designing,
                changedBy: $creator,
                reason: 'Designer resumed after revision request.',
            );
        }
    }

    public function notifyReviewers(DesignRequest $designRequest, DesignVersion $version): void
    {
        $order = $designRequest->order()->withoutGlobalScopes()->with([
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
                $recipient->notify(new DesignVersionUploadedNotification($version));
            } catch (\Throwable) {
                // Never fail the upload because a notification could not be stored.
            }
        }
    }
}
