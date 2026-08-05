<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\OrderItem;

class OrderPricingService
{
    public function recalculate(Order $order): Order
    {
        $order->loadMissing('items');

        $subtotal = 0.0;
        $tax = 0.0;

        foreach ($order->items as $item) {
            $line = $this->calculateLineTotal($item);
            $item->line_total = $line;
            $item->saveQuietly();

            $subtotal += (float) $item->qty * (float) $item->unit_price - (float) $item->discount;
            $tax += $this->calculateLineTax($item);
        }

        $order->subtotal = round($subtotal, 2);
        $order->tax = round($tax, 2);
        $order->total = round($subtotal - (float) $order->discount + $tax, 2);
        $order->saveQuietly();

        return $order->refresh();
    }

    public function calculateLineTotal(OrderItem $item): string
    {
        $base = ((float) $item->qty * (float) $item->unit_price) - (float) $item->discount;
        $lineTax = $this->calculateLineTax($item);

        return number_format($base + $lineTax, 2, '.', '');
    }

    private function calculateLineTax(OrderItem $item): float
    {
        $taxable = ((float) $item->qty * (float) $item->unit_price) - (float) $item->discount;

        return round($taxable * ((float) $item->tax_rate / 100), 2);
    }
}
