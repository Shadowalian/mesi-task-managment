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
}
