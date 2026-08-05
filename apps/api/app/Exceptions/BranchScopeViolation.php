<?php

namespace App\Exceptions;

use Exception;

class BranchScopeViolation extends Exception
{
    public static function forModel(string $model, int $branchId): self
    {
        return new self("Access denied: {$model} belongs to branch [{$branchId}] outside your scope.");
    }
}
