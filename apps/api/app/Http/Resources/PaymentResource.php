<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'branch_id' => $this->branch_id,
            'method' => $this->method?->value,
            'method_label' => $this->method?->label(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'amount' => $this->amount,
            'reference' => $this->reference,
            'received_by' => $this->received_by,
            'received_by_user' => UserResource::make($this->whenLoaded('receivedBy')),
            'received_at' => $this->received_at,
            'refunded_payment_id' => $this->refunded_payment_id,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
