<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'causer_id' => $this->causer_id,
            'causer' => UserResource::make($this->whenLoaded('causer')),
            'branch_id' => $this->branch_id,
            'event' => $this->event,
            'description' => $this->description,
            'properties' => $this->properties,
            'ip' => $this->ip,
            'created_at' => $this->created_at,
        ];
    }
}
