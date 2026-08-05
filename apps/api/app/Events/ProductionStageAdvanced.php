<?php

namespace App\Events;

use App\Enums\ProductionStage;
use App\Models\ProductionJob;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ProductionStageAdvanced
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly ProductionJob $productionJob,
        public readonly ?ProductionStage $from,
        public readonly ProductionStage $to,
        public readonly ?User $operator = null,
    ) {}
}
