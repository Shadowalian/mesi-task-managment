<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'order_item_id' => $this->order_item_id,
            'branch_id' => $this->branch_id,
            'requested_by' => $this->requested_by,
            'requested_by_user' => UserResource::make($this->whenLoaded('requestedBy')),
            'assigned_designer_id' => $this->assigned_designer_id,
            'assigned_designer' => UserResource::make($this->whenLoaded('assignedDesigner')),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'priority' => $this->priority?->value,
            'priority_label' => $this->priority?->label(),
            'brief' => $this->brief,
            'due_at' => $this->due_at,
            'assigned_at' => $this->assigned_at,
            'approved_at' => $this->approved_at,
            'revision_count' => $this->revision_count,
            'order' => OrderResource::make($this->whenLoaded('order')),
            'order_item' => OrderItemResource::make($this->whenLoaded('orderItem')),
            'versions' => DesignVersionResource::collection($this->whenLoaded('versions')),
            'latest_version' => DesignVersionResource::make($this->whenLoaded('latestVersion')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
