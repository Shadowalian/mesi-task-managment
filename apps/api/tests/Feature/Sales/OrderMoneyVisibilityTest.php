<?php

namespace Tests\Feature\Sales;

use App\Enums\DesignRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderMoneyVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private const MONEY_KEYS = ['subtotal', 'discount', 'tax', 'total', 'paid_amount', 'balance_due', 'currency'];

    /** @return array{0: User, 1: User, 2: Order} */
    private function scenario(): array
    {
        $this->seed([RoleAndPermissionSeeder::class, BranchSeeder::class]);
        $branch = Branch::query()->where('code', 'BR-01')->firstOrFail();

        $manager = User::factory()->create(['branch_id' => $branch->id, 'is_active' => true]);
        $manager->assignRole(RoleName::Manager->value);

        $designer = User::factory()->create(['branch_id' => $branch->id, 'is_active' => true]);
        $designer->assignRole(RoleName::Designer->value);

        $customer = Customer::query()->create([
            'branch_id' => $branch->id, 'code' => 'C-1', 'name' => 'Acme', 'type' => 'company',
            'phone' => '1', 'is_active' => true, 'created_by' => $manager->id,
        ]);

        $order = Order::query()->create([
            'number' => 'T-1', 'branch_id' => $branch->id, 'customer_id' => $customer->id,
            'created_by' => $manager->id, 'status' => OrderStatus::WaitingDesign, 'priority' => 'normal',
            'source' => 'walk_in', 'currency' => 'ETB', 'total' => 1000, 'paid_amount' => 400,
        ]);

        DesignRequest::query()->create([
            'order_id' => $order->id, 'branch_id' => $branch->id, 'requested_by' => $manager->id,
            'assigned_designer_id' => $designer->id, 'status' => DesignRequestStatus::Assigned,
            'priority' => 'normal', 'assigned_at' => now(),
        ]);

        return [$manager, $designer, $order];
    }

    #[Test]
    public function designer_never_receives_job_money(): void
    {
        [, $designer] = $this->scenario();

        $rows = $this->actingAs($designer)
            ->getJson('/api/v1/design-requests?mine=1')
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $rows);
        $order = $rows[0]['order'];
        $this->assertSame('Acme', $order['customer']['name']);
        $this->assertFalse($order['can_see_money']);
        foreach (self::MONEY_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $order, "Designer should not see {$key}");
        }
    }

    #[Test]
    public function manager_still_sees_job_money(): void
    {
        [$manager, , $order] = $this->scenario();

        $data = $this->actingAs($manager)->getJson("/api/v1/orders/{$order->id}")->assertOk()->json('data');

        $this->assertTrue($data['can_see_money']);
        $this->assertEquals(1000.0, $data['total']);
        $this->assertEquals(400.0, $data['paid_amount']);
        $this->assertEquals(600.0, $data['balance_due']);
    }
}
