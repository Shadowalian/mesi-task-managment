<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'product_id' => $this->product_id,
            'product' => ProductResource::make($this->whenLoaded('product')),
            'description' => $this->description,
            'qty' => $this->qty,
            'unit' => $this->unit,
            'width' => $this->width,
            'height' => $this->height,
            'specs' => $this->specs,
            'requires_design' => $this->requires_design,
            'stage_route' => $this->stage_route,
            'position' => $this->position,
        ];
    }
}
