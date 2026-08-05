<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function designRequests(): HasMany
    {
        return $this->hasMany(DesignRequest::class);
    }

    public function productionJob(): HasOne
    {
        return $this->hasOne(ProductionJob::class);
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }
}
