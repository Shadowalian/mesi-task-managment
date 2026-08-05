<?php

namespace App\StateMachines;

use App\Enums\ProductionStage;
use App\Exceptions\InvalidStateTransition;

class ProductionStageMachine extends StateMachine
{
    /** @var array<string, array<int, ProductionStage>> */
    protected array $allowedTransitions = [
        ProductionStage::Waiting->value => [
            ProductionStage::Scheduled,
        ],
        ProductionStage::Scheduled->value => [
            ProductionStage::Printing,
        ],
        ProductionStage::Printing->value => [
            ProductionStage::Cutting,
            ProductionStage::Laminating,
            ProductionStage::Binding,
            ProductionStage::Finishing,
            ProductionStage::QualityControl,
        ],
        ProductionStage::Cutting->value => [
            ProductionStage::Laminating,
            ProductionStage::Binding,
            ProductionStage::Finishing,
            ProductionStage::QualityControl,
        ],
        ProductionStage::Laminating->value => [
            ProductionStage::Binding,
            ProductionStage::Finishing,
            ProductionStage::QualityControl,
        ],
        ProductionStage::Binding->value => [
            ProductionStage::Finishing,
            ProductionStage::QualityControl,
        ],
        ProductionStage::Finishing->value => [
            ProductionStage::QualityControl,
        ],
        ProductionStage::QualityControl->value => [
            ProductionStage::Packaging,
            ProductionStage::Printing,
            ProductionStage::Cutting,
            ProductionStage::Laminating,
            ProductionStage::Binding,
            ProductionStage::Finishing,
        ],
        ProductionStage::Packaging->value => [
            ProductionStage::Completed,
        ],
        ProductionStage::Completed->value => [
            ProductionStage::ReturnedToBranch,
        ],
    ];

    /** @var array<int, ProductionStage> */
    protected array $terminalStates = [
        ProductionStage::ReturnedToBranch,
    ];

    public function canAdvanceAlongRoute(ProductionStage|string $current, ProductionStage|string $next, array $route): bool
    {
        $currentStage = $this->resolveState($current);
        $nextStage = $this->resolveState($next);

        if ($currentStage === null || $nextStage === null) {
            return false;
        }

        if ($currentStage === ProductionStage::QualityControl && $nextStage !== ProductionStage::Packaging) {
            return $this->canTransition($currentStage, $nextStage);
        }

        $routeStages = $this->normalizeRoute($route);
        $currentIndex = array_search($currentStage, $routeStages, true);
        $nextIndex = array_search($nextStage, $routeStages, true);

        if ($currentIndex === false || $nextIndex === false) {
            return $this->canTransition($currentStage, $nextStage);
        }

        return $nextIndex === $currentIndex + 1;
    }

    public function assertAdvanceAlongRoute(ProductionStage|string $current, ProductionStage|string $next, array $route): void
    {
        if (! $this->canAdvanceAlongRoute($current, $next, $route)) {
            throw InvalidStateTransition::fromStates($current, $next, $this->entityName());
        }
    }

    /** @return array<int, ProductionStage> */
    public function normalizeRoute(array $route): array
    {
        return array_values(array_filter(array_map(function ($stage) {
            if ($stage instanceof ProductionStage) {
                return $stage;
            }

            return ProductionStage::tryFrom((string) $stage);
        }, $route)));
    }

    protected function entityName(): string
    {
        return 'production stage';
    }

    protected function stateEnumClass(): string
    {
        return ProductionStage::class;
    }
}
