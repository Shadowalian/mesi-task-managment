<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'branch_id' => $this->branch_id,
            'branch' => BranchResource::make($this->whenLoaded('branch')),
            'customer_id' => $this->customer_id,
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            'created_by' => $this->created_by,
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'assigned_manager_id' => $this->assigned_manager_id,
            'assigned_manager' => UserResource::make($this->whenLoaded('assignedManager')),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'held_from_status' => $this->held_from_status?->value,
            'priority' => $this->priority?->value,
            'priority_label' => $this->priority?->label(),
            'source' => $this->source,
            'due_date' => $this->due_date,
            'promised_at' => $this->promised_at,
            'notes' => $this->notes,
            'cancel_reason' => $this->cancel_reason,
            'completed_at' => $this->completed_at,
            'delivered_at' => $this->delivered_at,
            'requires_design' => $this->when(
                $this->relationLoaded('items'),
                fn () => $this->items->contains('requires_design', true),
            ),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'status_histories' => OrderStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
            'design_requests' => DesignRequestResource::collection($this->whenLoaded('designRequests')),
            'production_jobs' => ProductionJobResource::collection($this->whenLoaded('productionJobs')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
