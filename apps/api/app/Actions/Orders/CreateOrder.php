<?php

namespace App\Actions\Orders;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Orders\OrderNumberGenerator;
use App\Services\Orders\OrderPricingService;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(
        private readonly OrderNumberGenerator $orderNumberGenerator,
        private readonly OrderPricingService $orderPricingService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function execute(
        Branch $branch,
        Customer $customer,
        User $creator,
        array $items,
        OrderPriority $priority = OrderPriority::Normal,
        ?string $source = 'walk_in',
        ?string $notes = null,
        ?string $currency = 'USD',
        ?string $dueDate = null,
        ?string $promisedAt = null,
        ?int $assignedReceptionistId = null,
        float $advanceAmount = 0,
        ?float $quotedTotal = null,
    ): Order {
        return DB::transaction(function () use (
            $branch,
            $customer,
            $creator,
            $items,
            $priority,
            $source,
            $notes,
            $currency,
            $dueDate,
            $promisedAt,
            $assignedReceptionistId,
            $advanceAmount,
            $quotedTotal,
        ): Order {
            $order = Order::query()->create([
                'number' => $this->orderNumberGenerator->generate($branch),
                'branch_id' => $branch->getKey(),
                'customer_id' => $customer->getKey(),
                'created_by' => $creator->getKey(),
                'assigned_receptionist_id' => $assignedReceptionistId,
                'status' => OrderStatus::Draft,
                'priority' => $priority,
                'source' => $source,
                'currency' => $currency,
                'notes' => $notes,
                'due_date' => $dueDate,
                'promised_at' => $promisedAt,
                'paid_amount' => 0,
            ]);

            // One query for all products instead of one per line item.
            $products = \App\Models\Product::query()
                ->whereIn('id', array_column($items, 'product_id'))
                ->get()
                ->keyBy('id');

            foreach ($items as $position => $itemData) {
                $product = $products->get((int) $itemData['product_id']);

                $order->items()->create([
                    'product_id' => $itemData['product_id'],
                    'description' => $itemData['description'] ?? $product?->name,
                    'qty' => $itemData['qty'] ?? 1,
                    'unit' => $itemData['unit'] ?? $product?->unit ?? 'pcs',
                    'width' => $itemData['width'] ?? null,
                    'height' => $itemData['height'] ?? null,
                    'unit_price' => $itemData['unit_price'] ?? $product?->base_price ?? 0,
                    'discount' => $itemData['discount'] ?? 0,
                    'tax_rate' => $itemData['tax_rate'] ?? 0,
                    'specs' => $itemData['specs'] ?? null,
                    'requires_design' => $itemData['requires_design'] ?? (bool) ($product?->requires_design),
                    'stage_route' => $itemData['stage_route'] ?? $product?->default_stage_route,
                    'position' => $itemData['position'] ?? $position,
                ]);
            }

            $this->orderPricingService->recalculate($order);
            $order->refresh();

            if ($quotedTotal !== null && $quotedTotal >= 0) {
                $order->total = round($quotedTotal, 2);
                $order->subtotal = round($quotedTotal, 2);
                $order->save();
            }

            if ($advanceAmount > 0) {
                $order->paid_amount = round($advanceAmount, 2);
                $order->save();

                $this->activityLogger->log(
                    subject: $order,
                    event: 'order.advance_recorded',
                    properties: [
                        'amount' => (float) $order->paid_amount,
                        'currency' => $order->currency,
                    ],
                    description: "Advance payment of {$order->paid_amount} {$order->currency} recorded on create.",
                    causer: $creator,
                );
            }

            $this->activityLogger->log(
                subject: $order,
                event: 'order.created',
                properties: ['number' => $order->number],
                description: "Order {$order->number} created.",
                causer: $creator,
            );

            return $order->fresh(['items']);
        });
    }
}
