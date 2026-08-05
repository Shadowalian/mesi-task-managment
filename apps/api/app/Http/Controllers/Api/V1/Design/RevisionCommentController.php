<?php

namespace App\Http\Controllers\Api\V1\Design;

use App\Http\Controllers\Controller;
use App\Http\Resources\RevisionCommentResource;
use App\Models\DesignVersion;
use App\Models\RevisionComment;
use Illuminate\Http\Request;

class RevisionCommentController extends Controller
{
    public function index(Request $request, DesignVersion $designVersion)
    {
        $this->authorize('view', $designVersion);

        $comments = $designVersion->revisionComments()
            ->with(['author', 'replies.author'])
            ->whereNull('parent_id')
            ->orderBy('created_at')
            ->get();

        return RevisionCommentResource::collection($comments);
    }

    public function store(Request $request, DesignVersion $designVersion)
    {
        $this->authorize('view', $designVersion);

        $data = $request->validate([
            'parent_id' => ['nullable', 'exists:revision_comments,id'],
            'body' => ['required', 'string'],
            'annotation' => ['nullable', 'array'],
        ]);

        $comment = $designVersion->revisionComments()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'author_id' => $request->user()->id,
            'body' => $data['body'],
            'annotation' => $data['annotation'] ?? null,
        ]);

        return RevisionCommentResource::make($comment->load('author'))->response()->setStatusCode(201);
    }

    public function resolve(Request $request, RevisionComment $revisionComment)
    {
        $this->authorize('review', $revisionComment->designVersion);

        $revisionComment->update([
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
        ]);

        return RevisionCommentResource::make($revisionComment->fresh(['author', 'resolvedBy']));
    }
}
