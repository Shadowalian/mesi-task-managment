<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RevisionCommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'design_version_id' => $this->design_version_id,
            'parent_id' => $this->parent_id,
            'author_id' => $this->author_id,
            'author' => UserResource::make($this->whenLoaded('author')),
            'body' => $this->body,
            'annotation' => $this->annotation,
            'resolved_at' => $this->resolved_at,
            'resolved_by' => $this->resolved_by,
            'replies' => self::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
