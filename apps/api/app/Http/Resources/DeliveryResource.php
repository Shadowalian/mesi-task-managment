<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'order' => OrderResource::make($this->whenLoaded('order')),
            'type' => $this->type?->value,
            'type_label' => $this->type?->label(),
            'from_branch_id' => $this->from_branch_id,
            'from_branch' => BranchResource::make($this->whenLoaded('fromBranch')),
            'to_branch_id' => $this->to_branch_id,
            'to_branch' => BranchResource::make($this->whenLoaded('toBranch')),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'driver_id' => $this->driver_id,
            'driver' => UserResource::make($this->whenLoaded('driver')),
            'courier_name' => $this->courier_name,
            'tracking_code' => $this->tracking_code,
            'recipient_name' => $this->recipient_name,
            'signature_path' => $this->signature_path,
            'dispatched_by' => $this->dispatched_by,
            'dispatched_by_user' => UserResource::make($this->whenLoaded('dispatchedBy')),
            'dispatched_at' => $this->dispatched_at,
            'received_by' => $this->received_by,
            'received_by_user' => UserResource::make($this->whenLoaded('receivedBy')),
            'received_at' => $this->received_at,
            'delivered_at' => $this->delivered_at,
            'failure_reason' => $this->failure_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
