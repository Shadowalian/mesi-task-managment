<?php

namespace Database\Seeders;

use App\Enums\ProductionStage;
use App\Models\JobType;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $standardRoute = [
            ProductionStage::Waiting->value,
            ProductionStage::Scheduled->value,
            ProductionStage::Printing->value,
            ProductionStage::Finishing->value,
            ProductionStage::QualityControl->value,
            ProductionStage::Packaging->value,
            ProductionStage::Completed->value,
        ];

        $jobTypes = [
            ['code' => 'STATIONERY', 'name' => 'Stationery', 'description' => 'Cards, letterheads, envelopes'],
            ['code' => 'MARKETING', 'name' => 'Marketing print', 'description' => 'Flyers, posters, brochures'],
            ['code' => 'SIGNAGE', 'name' => 'Signage', 'description' => 'Banners and large format'],
            ['code' => 'LABELS', 'name' => 'Labels & stickers', 'description' => 'Vinyl and sticker sheets'],
            ['code' => 'PUBLISHING', 'name' => 'Publishing', 'description' => 'Booklets and bound work'],
            ['code' => 'DECOR', 'name' => 'Decor', 'description' => 'Canvas and display prints'],
        ];

        $typeIds = [];
        foreach ($jobTypes as $type) {
            $model = JobType::query()->updateOrCreate(
                ['code' => $type['code']],
                array_merge($type, ['is_active' => true]),
            );
            $typeIds[$type['code']] = $model->id;
        }

        $products = [
            ['code' => 'BC-001', 'name' => 'Business Cards', 'job_type' => 'STATIONERY', 'category' => 'Stationery', 'unit' => 'set', 'base_price' => 45.00, 'requires_design' => true, 'default_stage_route' => $standardRoute],
            ['code' => 'FL-001', 'name' => 'Flyers A5', 'job_type' => 'MARKETING', 'category' => 'Marketing', 'unit' => 'sheet', 'base_price' => 0.35, 'requires_design' => true, 'default_stage_route' => $standardRoute],
            ['code' => 'BN-001', 'name' => 'Roll-up Banner', 'job_type' => 'SIGNAGE', 'category' => 'Signage', 'unit' => 'piece', 'base_price' => 120.00, 'requires_design' => true, 'default_stage_route' => [
                ProductionStage::Waiting->value,
                ProductionStage::Scheduled->value,
                ProductionStage::Printing->value,
                ProductionStage::Laminating->value,
                ProductionStage::Finishing->value,
                ProductionStage::QualityControl->value,
                ProductionStage::Packaging->value,
                ProductionStage::Completed->value,
            ]],
            ['code' => 'BR-001', 'name' => 'Tri-fold Brochure', 'job_type' => 'MARKETING', 'category' => 'Marketing', 'unit' => 'piece', 'base_price' => 2.50, 'requires_design' => true, 'default_stage_route' => $standardRoute],
            ['code' => 'LH-001', 'name' => 'Letterhead', 'job_type' => 'STATIONERY', 'category' => 'Stationery', 'unit' => 'sheet', 'base_price' => 0.25, 'requires_design' => true, 'default_stage_route' => $standardRoute],
            ['code' => 'ST-001', 'name' => 'Vinyl Stickers', 'job_type' => 'LABELS', 'category' => 'Labels', 'unit' => 'sheet', 'base_price' => 15.00, 'requires_design' => false, 'default_stage_route' => [
                ProductionStage::Waiting->value,
                ProductionStage::Scheduled->value,
                ProductionStage::Printing->value,
                ProductionStage::Cutting->value,
                ProductionStage::Packaging->value,
                ProductionStage::Completed->value,
            ]],
            ['code' => 'PO-001', 'name' => 'Poster A2', 'job_type' => 'MARKETING', 'category' => 'Marketing', 'unit' => 'piece', 'base_price' => 18.00, 'requires_design' => true, 'default_stage_route' => $standardRoute],
            ['code' => 'EV-001', 'name' => 'Envelopes', 'job_type' => 'STATIONERY', 'category' => 'Stationery', 'unit' => 'piece', 'base_price' => 0.15, 'requires_design' => false, 'default_stage_route' => $standardRoute],
            ['code' => 'BK-001', 'name' => 'Booklet A5', 'job_type' => 'PUBLISHING', 'category' => 'Publishing', 'unit' => 'piece', 'base_price' => 8.50, 'requires_design' => true, 'default_stage_route' => [
                ProductionStage::Waiting->value,
                ProductionStage::Scheduled->value,
                ProductionStage::Printing->value,
                ProductionStage::Binding->value,
                ProductionStage::Finishing->value,
                ProductionStage::QualityControl->value,
                ProductionStage::Packaging->value,
                ProductionStage::Completed->value,
            ]],
            ['code' => 'CP-001', 'name' => 'Canvas Print', 'job_type' => 'DECOR', 'category' => 'Decor', 'unit' => 'piece', 'base_price' => 65.00, 'requires_design' => true, 'default_stage_route' => [
                ProductionStage::Waiting->value,
                ProductionStage::Scheduled->value,
                ProductionStage::Printing->value,
                ProductionStage::Laminating->value,
                ProductionStage::Finishing->value,
                ProductionStage::QualityControl->value,
                ProductionStage::Packaging->value,
                ProductionStage::Completed->value,
            ]],
        ];

        foreach ($products as $product) {
            $jobTypeCode = $product['job_type'];
            unset($product['job_type']);

            Product::query()->updateOrCreate(
                ['code' => $product['code']],
                array_merge($product, [
                    'job_type_id' => $typeIds[$jobTypeCode],
                    'is_active' => true,
                ]),
            );
        }
    }
}
