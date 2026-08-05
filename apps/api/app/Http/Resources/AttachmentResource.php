<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'attachable_type' => $this->attachable_type,
            'attachable_id' => $this->attachable_id,
            'branch_id' => $this->branch_id,
            'original_name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'visibility' => $this->visibility?->value,
            'uploaded_by' => $this->uploaded_by,
            'uploader' => UserResource::make($this->whenLoaded('uploader')),
            'download_url' => url('/api/v1/attachments/'.$this->id.'/download'),
            'created_at' => $this->created_at,
        ];
    }
}
