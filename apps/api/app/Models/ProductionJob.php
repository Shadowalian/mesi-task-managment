<?php

namespace App\Models;

use App\Enums\OrderPriority;
use App\Enums\ProductionJobStatus;
use App\Enums\ProductionStage;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionJob extends Model
{
    use Auditable;
    use BelongsToBranch;

    protected $fillable = [
        'number',
        'order_id',
        'order_item_id',
        'branch_id',
        'stage_route',
        'current_stage',
        'status',
        'assigned_to',
        'machine_id',
        'qty_planned',
        'qty_done',
        'qty_rejected',
        'scheduled_start',
        'scheduled_end',
        'started_at',
        'completed_at',
        'rework_count',
        'priority',
    ];

    protected function casts(): array
    {
        return [
            'stage_route' => 'array',
            'current_stage' => ProductionStage::class,
            'status' => ProductionJobStatus::class,
            'qty_planned' => 'decimal:2',
            'qty_done' => 'decimal:2',
            'qty_rejected' => 'decimal:2',
            'scheduled_start' => 'datetime',
            'scheduled_end' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'rework_count' => 'integer',
            'priority' => OrderPriority::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function stageEvents(): HasMany
    {
        return $this->hasMany(ProductionStageEvent::class)->orderByDesc('created_at');
    }
}
