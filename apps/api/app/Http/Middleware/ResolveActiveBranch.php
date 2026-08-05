<?php

namespace App\Http\Middleware;

use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveBranch
{
    public function __construct(
        private readonly BranchContext $branchContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $branchId = $request->header('X-Branch-Id');

        if ($branchId !== null && $branchId !== '') {
            $branchId = (int) $branchId;
        } else {
            $branchId = $user?->branch_id;
        }

        if ($user !== null && $branchId !== null) {
            if (! $user->canAccessBranch((int) $branchId)) {
                $branchId = $user->branch_id;
            }
        }

        $this->branchContext->set($branchId !== null ? (int) $branchId : null);

        return $next($request);
    }
}
