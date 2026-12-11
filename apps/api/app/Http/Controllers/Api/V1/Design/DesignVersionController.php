<?php

namespace App\Http\Controllers\Api\V1\Design;

use App\Actions\Design\ApproveDesignVersion;
use App\Actions\Design\RequestRevision;
use App\Actions\Design\UploadDesignVersion;
use App\Enums\DesignRequestStatus;
use App\Enums\DesignVersionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DesignVersionResource;
use App\Models\DesignRequest;
use App\Models\DesignVersion;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\DesignRequestStateMachine;
use App\StateMachines\DesignVersionStateMachine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DesignVersionController extends Controller
{
    public function index(DesignRequest $designRequest)
    {
        $this->authorize('view', $designRequest);

        $versions = $designRequest->versions()
            ->with(['creator', 'reviewer'])
            ->orderBy('version_number')
            ->get();

        return DesignVersionResource::collection($versions);
    }

    public function show(DesignVersion $designVersion)
    {
        $this->authorize('view', $designVersion);

        return DesignVersionResource::make($designVersion->load(['creator', 'reviewer', 'designRequest']));
    }

    public function store(Request $request, DesignRequest $designRequest, UploadDesignVersion $uploadDesignVersion)
    {
        $this->authorize('create', new DesignVersion([
            'design_request_id' => $designRequest->id,
        ]));

        $data = $request->validate([
            'file' => ['required', 'file', 'max:51200'],
            'change_note' => ['nullable', 'string'],
            'submit' => ['sometimes'],
        ]);

        $version = $uploadDesignVersion->execute(
            designRequest: $designRequest,
            file: $data['file'],
            creator: $request->user(),
            changeNote: $data['change_note'] ?? null,
            submit: $request->boolean('submit', true),
        );

        return DesignVersionResource::make($version->load('creator'))->response()->setStatusCode(201);
    }

    public function submit(
        Request $request,
        DesignVersion $designVersion,
        DesignVersionStateMachine $versionStateMachine,
        DesignRequestStateMachine $requestStateMachine,
        ActivityLogger $activityLogger,
        UploadDesignVersion $uploadDesignVersion,
    ) {
        $this->authorize('create', $designVersion);

        $versionStateMachine->assertTransition($designVersion->status, DesignVersionStatus::Submitted);

        $designVersion->update([
            'status' => DesignVersionStatus::Submitted,
            'submitted_at' => now(),
        ]);

        $designRequest = $designVersion->designRequest;

        if ($designRequest !== null) {
            $requestStateMachine->assertTransition($designRequest->status, DesignRequestStatus::SubmittedForReview);
            $designRequest->update(['status' => DesignRequestStatus::SubmittedForReview]);
            $uploadDesignVersion->notifyReviewers($designRequest->fresh(), $designVersion->fresh());
        }

        $activityLogger->log(
            subject: $designVersion,
            event: 'design.version_submitted',
            description: "Design version {$designVersion->version_number} submitted for review.",
            causer: $request->user(),
        );

        return DesignVersionResource::make($designVersion->fresh());
    }

    public function approve(Request $request, DesignVersion $designVersion, ApproveDesignVersion $approveDesignVersion)
    {
        $this->authorize('review', $designVersion);

        $data = $request->validate(['note' => ['nullable', 'string']]);

        $version = $approveDesignVersion->execute(
            designVersion: $designVersion,
            reviewer: $request->user(),
            note: $data['note'] ?? null,
        );

        return DesignVersionResource::make($version->load(['reviewer', 'designRequest']));
    }

    public function requestRevision(Request $request, DesignVersion $designVersion, RequestRevision $requestRevision)
    {
        $this->authorize('review', $designVersion);

        $data = $request->validate([
            'comment' => ['required', 'string'],
            'annotation' => ['nullable', 'array'],
        ]);

        $comment = $requestRevision->execute(
            designVersion: $designVersion,
            reviewer: $request->user(),
            comment: $data['comment'],
            annotation: $data['annotation'] ?? null,
        );

        return response()->json([
            'message' => 'Revision requested.',
            'comment' => new \App\Http\Resources\RevisionCommentResource($comment),
        ], 201);
    }

    public function download(DesignVersion $designVersion)
    {
        $this->authorize('view', $designVersion);

        $disk = Storage::disk($designVersion->file_disk);

        if (! $disk->exists($designVersion->file_path)) {
            abort(404, 'File not found.');
        }

        return $disk->download($designVersion->file_path, $designVersion->original_name);
    }
}
