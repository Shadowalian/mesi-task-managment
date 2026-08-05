<?php

namespace App\Services\Design;

use App\Models\DesignRequest;
use Illuminate\Support\Facades\DB;

class DesignVersionService
{
    public function nextVersionNumber(DesignRequest $designRequest): int
    {
        return DB::transaction(function () use ($designRequest): int {
            $current = $designRequest->versions()
                ->lockForUpdate()
                ->max('version_number');

            return ((int) $current) + 1;
        });
    }
}
