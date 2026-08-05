<?php

namespace App\Models\Concerns;

use App\Services\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    protected function logActivity(string $event, array $properties = [], ?string $description = null): void
    {
        if (! class_exists(ActivityLogger::class)) {
            return;
        }

        /** @var Model $this */
        app(ActivityLogger::class)->log(
            subject: $this,
            event: $event,
            properties: $properties,
            description: $description,
        );
    }
}
