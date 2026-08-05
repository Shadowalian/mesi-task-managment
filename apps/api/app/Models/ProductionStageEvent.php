<?php

namespace App\Models;

use App\Enums\ProductionStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionStageEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'production_job_id',
        'from_stage',
        'to_stage',
        'machine_id',
        'operator_id',
        'type',
        'qty_ok',
        'qty_rejected',
        'reason',
        'notes',
        'started_at',
        'ended_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_stage' => ProductionStage::class,
            'to_stage' => ProductionStage::class,
            'qty_ok' => 'decimal:2',
            'qty_rejected' => 'decimal:2',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function productionJob(): BelongsTo
    {
        return $this->belongsTo(ProductionJob::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
