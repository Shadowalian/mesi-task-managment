<?php

namespace App\Services\Production;

use App\Enums\BranchType;
use App\Models\Branch;
use App\Models\Order;

class WorkshopResolver
{
    /**
     * Resolve which workshop location should produce an order.
     * Prefers an active workshop branch; falls back to the order's own branch.
     */
    public function forOrder(Order $order): Branch
    {
        $workshop = Branch::query()
            ->where('type', BranchType::Workshop)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($workshop !== null) {
            return $workshop;
        }

        $order->loadMissing('branch');

        return $order->branch ?? Branch::query()->findOrFail($order->branch_id);
    }
}
