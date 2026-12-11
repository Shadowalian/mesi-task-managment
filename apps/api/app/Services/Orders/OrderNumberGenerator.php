<?php

namespace App\Services\Orders;

use App\Models\Branch;
use App\Models\Order;
use App\Support\SequenceGenerator;

class OrderNumberGenerator
{
    public function __construct(
        private readonly SequenceGenerator $sequenceGenerator,
    ) {}

    public function generate(Branch $branch): string
    {
        $prefix = $this->sequenceGenerator->monthlyPrefix($branch->code);

        return $this->sequenceGenerator->next($prefix, function () use ($prefix): int {
            $latest = Order::query()
                // Numbers are globally unique: ignore branch scope and soft deletes.
                ->withoutGlobalScopes()
                ->where('number', 'like', $prefix.'-%')
                ->lockForUpdate()
                ->orderByDesc('number')
                ->value('number');

            if ($latest === null) {
                return 0;
            }

            $parts = explode('-', $latest);

            return (int) end($parts);
        });
    }
}
