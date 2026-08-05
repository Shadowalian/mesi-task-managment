<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignVersionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'design_request_id' => $this->design_request_id,
            'version_number' => $this->version_number,
            'created_by' => $this->created_by,
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'preview_path' => $this->preview_path,
            'original_name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'change_note' => $this->change_note,
            'submitted_at' => $this->submitted_at,
            'reviewed_by' => $this->reviewed_by,
            'reviewer' => UserResource::make($this->whenLoaded('reviewer')),
            'reviewed_at' => $this->reviewed_at,
            'download_url' => url('/api/v1/design-versions/'.$this->id.'/download'),
            'revision_comments' => RevisionCommentResource::collection($this->whenLoaded('revisionComments')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
