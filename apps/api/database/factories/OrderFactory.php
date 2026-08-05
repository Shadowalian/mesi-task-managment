<?php

namespace Database\Factories;

use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('ORD-####-###')),
            'branch_id' => Branch::factory(),
            'customer_id' => Customer::factory(),
            'created_by' => User::factory(),
            'status' => OrderStatus::Draft,
            'priority' => OrderPriority::Normal,
            'source' => 'walk_in',
            'currency' => 'USD',
            'subtotal' => 0,
            'discount' => 0,
            'tax' => 0,
            'total' => 0,
            'paid_amount' => 0,
        ];
    }
}
