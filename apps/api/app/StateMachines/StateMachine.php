<?php

namespace App\StateMachines;

use App\Exceptions\InvalidStateTransition;
use UnitEnum;

abstract class StateMachine
{
    /** @var array<string, array<int, UnitEnum>> */
    protected array $allowedTransitions = [];

    /** @var array<int, UnitEnum> */
    protected array $terminalStates = [];

    public function canTransition(UnitEnum|string|null $from, UnitEnum|string $to): bool
    {
        $fromEnum = $this->resolveState($from);
        $toEnum = $this->resolveState($to);

        if ($fromEnum === null) {
            return false;
        }

        if ($this->isTerminal($fromEnum) && $fromEnum !== $toEnum) {
            return false;
        }

        $allowed = $this->allowedTransitions[$fromEnum->value] ?? [];

        foreach ($allowed as $candidate) {
            if ($candidate === $toEnum) {
                return true;
            }
        }

        if ($this->allowsCancellation($fromEnum, $toEnum)) {
            return true;
        }

        return false;
    }

    public function assertTransition(UnitEnum|string|null $from, UnitEnum|string $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw InvalidStateTransition::fromStates($from, $to, $this->entityName());
        }
    }

    /** @return array<int, UnitEnum> */
    public function allowedFrom(UnitEnum|string $from): array
    {
        $fromEnum = $this->resolveState($from);

        if ($fromEnum === null) {
            return [];
        }

        $allowed = $this->allowedTransitions[$fromEnum->value] ?? [];

        if ($this->supportsCancellation() && ! $this->isTerminal($fromEnum)) {
            $cancel = $this->cancellationState();
            if ($cancel !== null && ! in_array($cancel, $allowed, true)) {
                $allowed[] = $cancel;
            }
        }

        return $allowed;
    }

    public function isTerminal(UnitEnum|string $state): bool
    {
        $stateEnum = $this->resolveState($state);

        if ($stateEnum === null) {
            return false;
        }

        return in_array($stateEnum, $this->terminalStates, true);
    }

    abstract protected function entityName(): string;

    abstract protected function stateEnumClass(): string;

    protected function supportsCancellation(): bool
    {
        return false;
    }

    protected function cancellationState(): ?UnitEnum
    {
        return null;
    }

    protected function allowsCancellation(UnitEnum $from, UnitEnum $to): bool
    {
        if (! $this->supportsCancellation()) {
            return false;
        }

        $cancel = $this->cancellationState();

        return $cancel !== null
            && $to === $cancel
            && ! $this->isTerminal($from);
    }

    protected function resolveState(UnitEnum|string|null $state): ?UnitEnum
    {
        if ($state instanceof UnitEnum) {
            return $state;
        }

        if ($state === null) {
            return null;
        }

        $enumClass = $this->stateEnumClass();

        return $enumClass::tryFrom($state);
    }
}
