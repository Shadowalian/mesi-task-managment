<?php

namespace App\Models;

use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\ProductionStage;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Machine extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'code',
        'name',
        'type',
        'stage',
        'status',
        'capacity_per_hour',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => MachineType::class,
            'stage' => ProductionStage::class,
            'status' => MachineStatus::class,
            'capacity_per_hour' => 'decimal:2',
        ];
    }

    public function productionJobs(): HasMany
    {
        return $this->hasMany(ProductionJob::class);
    }
}
