<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id',
        'product_id',
        'description',
        'qty',
        'unit',
        'width',
        'height',
        'unit_price',
        'discount',
        'tax_rate',
        'line_total',
        'specs',
        'requires_design',
        'stage_route',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'width' => 'decimal:3',
            'height' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'line_total' => 'decimal:2',
            'specs' => 'array',
            'requires_design' => 'boolean',
            'stage_route' => 'array',
            'position' => 'integer',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
