<?php

namespace Database\Seeders;

use App\Actions\Orders\CreateOrder;
use App\Enums\DesignRequestStatus;
use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\ProductionStage;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DesignRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionJob;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()->where('is_active', true)->get()->keyBy('code');
        $manager = User::query()->where('email', 'manager@printhouse.test')->firstOrFail();
        $workshop = Branch::query()->where('code', 'WS')->firstOrFail();

        $offices = Branch::query()->whereIn('code', ['HO', 'BR-01', 'BR-02', 'BR-03'])->get();

        foreach ($offices as $index => $branch) {
            $creator = $manager;

            for ($i = 1; $i <= 2; $i++) {
                Customer::query()->updateOrCreate(
                    ['code' => "{$branch->code}-CUST-{$i}"],
                    [
                        'branch_id' => $branch->id,
                        'name' => "{$branch->name} Customer {$i}",
                        'type' => $i === 1 ? 'company' : 'individual',
                        'phone' => "+1-555-{$index}{$i}00",
                        'email' => strtolower(str_replace('-', '', $branch->code))."customer{$i}@example.com",
                        'is_active' => true,
                        'created_by' => $creator->id,
                    ],
                );
            }
        }

        /** @var CreateOrder $createOrder */
        $createOrder = app(CreateOrder::class);

        $branch01 = Branch::query()->where('code', 'BR-01')->firstOrFail();
        $customer01 = Customer::query()->where('code', 'BR-01-CUST-1')->firstOrFail();
        $reception01 = $manager;

        $flyers = $products->get('FL-001');
        $stickers = $products->get('ST-001');
        $businessCards = $products->get('BC-001');

        if ($flyers && $stickers && $businessCards) {
            $draftOrder = $createOrder->execute(
                branch: $branch01,
                customer: $customer01,
                creator: $reception01,
                items: [[
                    'product_id' => $flyers->id,
                    'qty' => 500,
                    'unit' => $flyers->unit,
                    'unit_price' => $flyers->base_price,
                    'requires_design' => true,
                    'stage_route' => $flyers->default_stage_route,
                ]],
                priority: OrderPriority::Normal,
                notes: 'Demo draft order',
            );

            Order::query()->whereKey($draftOrder->id)->update(['status' => OrderStatus::Quotation]);

            $productionOrder = $createOrder->execute(
                branch: $branch01,
                customer: $customer01,
                creator: $reception01,
                items: [[
                    'product_id' => $stickers->id,
                    'qty' => 100,
                    'unit' => $stickers->unit,
                    'unit_price' => $stickers->base_price,
                    'requires_design' => false,
                    'stage_route' => $stickers->default_stage_route,
                ]],
                priority: OrderPriority::High,
                notes: 'Demo production order',
            );

            Order::query()->whereKey($productionOrder->id)->update(['status' => OrderStatus::Printing]);

            ProductionJob::query()->create([
                'number' => 'PJ-DEMO-001',
                'order_id' => $productionOrder->id,
                'order_item_id' => $productionOrder->items()->first()->id,
                'branch_id' => $workshop->id,
                'stage_route' => $stickers->default_stage_route,
                'current_stage' => ProductionStage::Printing,
                'status' => ProductionJobStatus::Open,
                'qty_planned' => 100,
                'priority' => OrderPriority::High,
            ]);

            $designOrder = $createOrder->execute(
                branch: $branch01,
                customer: $customer01,
                creator: $reception01,
                items: [[
                    'product_id' => $businessCards->id,
                    'qty' => 1000,
                    'unit' => $businessCards->unit,
                    'unit_price' => $businessCards->base_price,
                    'requires_design' => true,
                    'stage_route' => $businessCards->default_stage_route,
                ]],
                notes: 'Demo design order',
            );

            Order::query()->whereKey($designOrder->id)->update(['status' => OrderStatus::WaitingDesign]);

            DesignRequest::query()->create([
                'order_id' => $designOrder->id,
                'order_item_id' => $designOrder->items()->first()->id,
                'branch_id' => $branch01->id,
                'requested_by' => $reception01->id,
                'status' => DesignRequestStatus::Pending,
                'priority' => OrderPriority::Normal,
                'brief' => 'Corporate business card layout with logo on front.',
            ]);
        }

        $branch02 = Branch::query()->where('code', 'BR-02')->first();
        $customer02 = Customer::query()->where('code', 'BR-02-CUST-1')->first();
        $posters = $products->get('PO-001');

        if ($branch02 && $customer02 && $posters) {
            $reception02 = $manager;

            $readyOrder = $createOrder->execute(
                branch: $branch02,
                customer: $customer02,
                creator: $reception02,
                items: [[
                    'product_id' => $posters->id,
                    'qty' => 50,
                    'unit' => $posters->unit,
                    'unit_price' => $posters->base_price,
                    'requires_design' => false,
                    'stage_route' => $posters->default_stage_route,
                ]],
            );

            Order::query()->whereKey($readyOrder->id)->update(['status' => OrderStatus::ReadyForPickup]);
        }

        $ho = Branch::query()->where('code', 'HO')->first();
        $hoCustomer = Customer::query()->where('code', 'HO-CUST-1')->first();
        $hoReception = $manager;

        if ($ho && $hoCustomer && $businessCards) {
            $hoOrder = $createOrder->execute(
                branch: $ho,
                customer: $hoCustomer,
                creator: $hoReception,
                items: [[
                    'product_id' => $businessCards->id,
                    'qty' => 250,
                    'unit' => $businessCards->unit,
                    'unit_price' => $businessCards->base_price,
                    'requires_design' => true,
                    'stage_route' => $businessCards->default_stage_route,
                ]],
                notes: 'Head office walk-in demo',
            );

            Order::query()->whereKey($hoOrder->id)->update(['status' => OrderStatus::WaitingDesign]);

            DesignRequest::query()->create([
                'order_id' => $hoOrder->id,
                'order_item_id' => $hoOrder->items()->first()->id,
                'branch_id' => $ho->id,
                'requested_by' => $hoReception->id,
                'status' => DesignRequestStatus::Pending,
                'priority' => OrderPriority::Normal,
                'brief' => 'Head office client — needs logo refresh.',
            ]);
        }
    }
}
