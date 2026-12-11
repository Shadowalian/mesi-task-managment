<?php

namespace Tests\Feature\Sales;

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use App\Events\OrderStatusChanged;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionist;

    private Branch $branch;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);

        Notification::fake();
        Event::fake([OrderStatusChanged::class]);

        $this->seed([
            RoleAndPermissionSeeder::class,
            BranchSeeder::class,
            ProductSeeder::class,
        ]);

        $this->branch = Branch::query()->where('code', 'BR-01')->firstOrFail();
        $this->product = Product::query()->where('code', 'FL-001')->firstOrFail();

        $this->receptionist = User::factory()->create([
            'email' => 'reception@br01.printhouse.test',
            'password' => Hash::make('password'),
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
        $this->receptionist->assignRole(RoleName::BranchReceptionist->value);

        $this->customer = Customer::query()->create([
            'branch_id' => $this->branch->id,
            'code' => 'BR-01-CUST-TEST',
            'name' => 'Workflow Test Customer',
            'type' => 'company',
            'phone' => '+1-555-0199',
            'email' => 'workflow-customer@example.com',
            'is_active' => true,
            'created_by' => $this->receptionist->id,
        ]);
    }

    #[Test]
    public function receptionist_can_create_order_and_transition_statuses(): void
    {
        $this->actingAs($this->receptionist);

        $createResponse = $this->postJson('/api/v1/orders', [
            'customer_id' => $this->customer->id,
            'items' => [[
                'product_id' => $this->product->id,
                'qty' => 100,
                'unit' => $this->product->unit,
                'unit_price' => $this->product->base_price,
                'requires_design' => true,
            ]],
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.status', OrderStatus::Draft->value);

        $orderId = $createResponse->json('data.id');

        $this->postJson("/api/v1/orders/{$orderId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Quotation->value);

        $this->postJson("/api/v1/orders/{$orderId}/status", [
            'status' => OrderStatus::PendingPayment->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::PendingPayment->value);

        $this->postJson("/api/v1/orders/{$orderId}/status", [
            'status' => OrderStatus::Confirmed->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Confirmed->value);

        $this->postJson("/api/v1/orders/{$orderId}/status", [
            'status' => OrderStatus::WaitingDesign->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::WaitingDesign->value);
    }

    #[Test]
    public function invalid_status_transition_returns_422(): void
    {
        $this->actingAs($this->receptionist);

        $createResponse = $this->postJson('/api/v1/orders', [
            'customer_id' => $this->customer->id,
            'items' => [[
                'product_id' => $this->product->id,
                'qty' => 50,
                'unit' => $this->product->unit,
            ]],
        ])->assertCreated();

        $orderId = $createResponse->json('data.id');

        $this->postJson("/api/v1/orders/{$orderId}/status", [
            'status' => OrderStatus::Confirmed->value,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Invalid order state transition from [draft] to [confirmed].');
    }

    private function orderPayload(): array
    {
        return [
            'customer_id' => $this->customer->id,
            'items' => [[
                'product_id' => $this->product->id,
                'qty' => 10,
                'unit' => $this->product->unit,
            ]],
        ];
    }

    #[Test]
    public function receptionists_with_separate_inboxes_get_unique_order_numbers(): void
    {
        // Regression: the number generator went through BranchScope, so a receptionist
        // who could not "see" another's orders reused their number → unique violation.
        $other = User::factory()->create([
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
        $other->assignRole(RoleName::BranchReceptionist->value);

        $first = $this->actingAs($this->receptionist)
            ->postJson('/api/v1/orders', $this->orderPayload())
            ->assertCreated()
            ->json('data.number');

        $second = $this->actingAs($other)
            ->postJson('/api/v1/orders', $this->orderPayload())
            ->assertCreated()
            ->json('data.number');

        $this->assertNotSame($first, $second);
    }

    #[Test]
    public function per_page_is_clamped(): void
    {
        $this->actingAs($this->receptionist)
            ->getJson('/api/v1/orders?per_page=100000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    #[Test]
    public function items_cannot_be_replaced_once_production_or_design_exists(): void
    {
        $this->actingAs($this->receptionist);

        $orderId = $this->postJson('/api/v1/orders', $this->orderPayload())
            ->assertCreated()
            ->json('data.id');

        $order = \App\Models\Order::query()->findOrFail($orderId);
        \App\Models\DesignRequest::query()->create([
            'order_id' => $order->id,
            'order_item_id' => $order->items()->first()->id,
            'branch_id' => $order->branch_id,
            'requested_by' => $this->receptionist->id,
            'status' => \App\Enums\DesignRequestStatus::Pending,
            'priority' => $order->priority,
        ]);

        $this->putJson("/api/v1/orders/{$orderId}", $this->orderPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $this->assertSame(1, \App\Models\DesignRequest::query()->withoutGlobalScopes()->count());
    }
}
