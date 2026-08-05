<?php

namespace App\Models;

use App\Enums\DesignRequestStatus;
use App\Enums\OrderPriority;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DesignRequest extends Model
{
    use Auditable;
    use BelongsToBranch;

    protected $fillable = [
        'order_id',
        'order_item_id',
        'branch_id',
        'requested_by',
        'assigned_designer_id',
        'status',
        'priority',
        'brief',
        'due_at',
        'assigned_at',
        'approved_at',
        'revision_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => DesignRequestStatus::class,
            'priority' => OrderPriority::class,
            'due_at' => 'datetime',
            'assigned_at' => 'datetime',
            'approved_at' => 'datetime',
            'revision_count' => 'integer',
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

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function assignedDesigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_designer_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DesignVersion::class)->orderByDesc('version_number');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(DesignVersion::class)->latestOfMany('version_number');
    }
}
