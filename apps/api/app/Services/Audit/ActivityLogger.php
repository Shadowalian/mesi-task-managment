<?php

namespace App\Services\Audit;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    public function __construct(
        private readonly BranchContext $branchContext,
    ) {}

    public function log(
        Model $subject,
        string $event,
        array $properties = [],
        ?string $description = null,
        ?User $causer = null,
    ): ActivityLog {
        $causer ??= Auth::user();

        return ActivityLog::query()->create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'causer_id' => $causer?->getKey(),
            'branch_id' => $this->resolveBranchId($subject, $causer),
            'event' => $event,
            'description' => $description,
            'properties' => $properties ?: null,
            'ip' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }

    private function resolveBranchId(Model $subject, ?User $causer): ?int
    {
        if ($this->branchContext->id() !== null) {
            return $this->branchContext->id();
        }

        if (isset($subject->branch_id)) {
            return (int) $subject->branch_id;
        }

        return $causer?->branch_id;
    }
}
