<?php

namespace App\Support;

class BranchContext
{
    private ?int $branchId = null;

    public function set(?int $branchId): void
    {
        $this->branchId = $branchId;
    }

    public function id(): ?int
    {
        return $this->branchId;
    }

    public function resolve(?int $fallback = null): ?int
    {
        return $this->branchId ?? $fallback;
    }

    public function clear(): void
    {
        $this->branchId = null;
    }
}
