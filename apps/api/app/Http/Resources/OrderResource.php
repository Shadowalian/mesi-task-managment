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
            'assigned_receptionist_id' => $this->assigned_receptionist_id,
            'assigned_receptionist' => UserResource::make($this->whenLoaded('assignedReceptionist')),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'held_from_status' => $this->held_from_status?->value,
            'priority' => $this->priority?->value,
            'priority_label' => $this->priority?->label(),
            'source' => $this->source,
            // Money is front-desk business only. Designers and workshop staff
            // (no orders.manage) never receive prices, advances or balances.
            'can_see_money' => $this->canSeeMoney($request),
            'currency' => $this->when($this->canSeeMoney($request), fn () => $this->currency),
            'subtotal' => $this->when($this->canSeeMoney($request), fn () => (float) $this->subtotal),
            'discount' => $this->when($this->canSeeMoney($request), fn () => (float) $this->discount),
            'tax' => $this->when($this->canSeeMoney($request), fn () => (float) $this->tax),
            'total' => $this->when($this->canSeeMoney($request), fn () => (float) $this->total),
            'paid_amount' => $this->when($this->canSeeMoney($request), fn () => (float) $this->paid_amount),
            'balance_due' => $this->when(
                $this->canSeeMoney($request),
                fn () => round(max(0, (float) $this->total - (float) $this->paid_amount), 2),
            ),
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

    private function canSeeMoney(Request $request): bool
    {
        return (bool) $request->user()?->can('orders.manage');
    }
}
