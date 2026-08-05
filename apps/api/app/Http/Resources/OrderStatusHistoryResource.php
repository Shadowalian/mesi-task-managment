<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderStatusHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'from_status' => $this->from_status?->value,
            'to_status' => $this->to_status?->value,
            'changed_by' => $this->changed_by,
            'changed_by_user' => UserResource::make($this->whenLoaded('changedBy')),
            'reason' => $this->reason,
            'meta' => $this->meta,
            'created_at' => $this->created_at,
        ];
    }
}
