<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function dashboard_aggregates_are_correct(): void
    {
        $this->seed([RoleAndPermissionSeeder::class, BranchSeeder::class]);
        $branch = Branch::query()->where('code', 'BR-01')->firstOrFail();

        $manager = User::factory()->create(['branch_id' => $branch->id, 'is_active' => true]);
        $manager->assignRole(RoleName::Manager->value);

        $customer = Customer::query()->create([
            'branch_id' => $branch->id, 'code' => 'C-1', 'name' => 'Acme', 'type' => 'company',
            'phone' => '1', 'is_active' => true, 'created_by' => $manager->id,
        ]);

        $make = fn (array $attrs) => Order::query()->create(array_merge([
            'number' => 'T-'.uniqid(), 'branch_id' => $branch->id, 'customer_id' => $customer->id,
            'created_by' => $manager->id, 'status' => OrderStatus::Confirmed, 'priority' => 'normal',
            'source' => 'walk_in', 'currency' => 'ETB', 'paid_amount' => 0,
        ], $attrs));

        $make(['due_date' => now()->subDays(3)->toDateString(), 'paid_amount' => 50]); // overdue 3d
        $make(['due_date' => now()->subDay()->toDateString()]);                         // overdue 1d
        $make(['due_date' => now()->addDays(2)->toDateString(), 'paid_amount' => 25]);  // upcoming
        $make(['due_date' => now()->subDays(9)->toDateString(), 'status' => OrderStatus::Cancelled]); // closed

        $data = $this->actingAs($manager)->getJson('/api/v1/dashboard')->assertOk()->json('data');

        $this->assertSame(4, $data['orders_total']);
        $this->assertSame(3, $data['orders_active']);
        $this->assertSame(2, $data['orders_overdue']);
        $this->assertSame(4, $data['overdue_total_days']);
        $this->assertCount(2, $data['overdue_jobs']);
        $this->assertCount(1, $data['upcoming_due']);
        $this->assertEquals(75.0, $data['advances_total_paid']);
        $this->assertEquals(75.0, $data['advances_today_total']);
        $this->assertSame(2, $data['jobs_with_advance']);
        $this->assertArrayHasKey('design_requests_pending', $data);
        $this->assertArrayHasKey('production_jobs_open', $data);
    }
}
