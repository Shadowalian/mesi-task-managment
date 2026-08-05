<?php

namespace App\Services\Production;

use App\Enums\ProductionStage;
use App\Models\OrderItem;
use App\Models\Product;

class ProductionRoutingService
{
    /** @return array<int, string> */
    public function defaultRoute(?Product $product = null): array
    {
        if ($product?->default_stage_route) {
            return $product->default_stage_route;
        }

        return [
            ProductionStage::Waiting->value,
            ProductionStage::Scheduled->value,
            ProductionStage::Printing->value,
            ProductionStage::Finishing->value,
            ProductionStage::QualityControl->value,
            ProductionStage::Packaging->value,
            ProductionStage::Completed->value,
        ];
    }

    /** @return array<int, string> */
    public function resolveForOrderItem(OrderItem $item): array
    {
        if ($item->stage_route) {
            return $item->stage_route;
        }

        $item->loadMissing('product');

        return $this->defaultRoute($item->product);
    }

    public function initialStage(array $route): ProductionStage
    {
        $stages = array_values(array_filter($route));

        $first = $stages[0] ?? ProductionStage::Waiting->value;

        return ProductionStage::tryFrom((string) $first) ?? ProductionStage::Waiting;
    }
}
