<?php

namespace App\Exceptions;

use Exception;
use UnitEnum;

class InvalidStateTransition extends Exception
{
    public static function fromStates(UnitEnum|string|null $from, UnitEnum|string $to, string $entity): self
    {
        $fromValue = self::resolveValue($from);
        $toValue = self::resolveValue($to);

        return new self("Invalid {$entity} state transition from [{$fromValue}] to [{$toValue}].");
    }

    private static function resolveValue(UnitEnum|string|null $state): string
    {
        if ($state instanceof UnitEnum) {
            return $state->value ?? $state->name;
        }

        return (string) ($state ?? 'null');
    }
}
