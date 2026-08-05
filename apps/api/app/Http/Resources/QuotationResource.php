<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuotationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'order_id' => $this->order_id,
            'branch_id' => $this->branch_id,
            'customer_id' => $this->customer_id,
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            'prepared_by' => $this->prepared_by,
            'prepared_by_user' => UserResource::make($this->whenLoaded('preparedBy')),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'valid_until' => $this->valid_until,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'total' => $this->total,
            'terms' => $this->terms,
            'sent_at' => $this->sent_at,
            'decided_at' => $this->decided_at,
            'decision_note' => $this->decision_note,
            'items' => QuotationItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
