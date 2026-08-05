<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuotationItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quotation_id' => $this->quotation_id,
            'product_id' => $this->product_id,
            'product' => ProductResource::make($this->whenLoaded('product')),
            'description' => $this->description,
            'qty' => $this->qty,
            'unit' => $this->unit,
            'width' => $this->width,
            'height' => $this->height,
            'unit_price' => $this->unit_price,
            'discount' => $this->discount,
            'tax_rate' => $this->tax_rate,
            'line_total' => $this->line_total,
            'specs' => $this->specs,
            'requires_design' => $this->requires_design,
            'stage_route' => $this->stage_route,
            'position' => $this->position,
        ];
    }
}
