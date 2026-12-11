<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bounds ?per_page for every paginated endpoint so a single request cannot
 * ask the API to hydrate and serialize an entire table.
 */
class ClampPagination
{
    public const MAX_PER_PAGE = 100;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query->has('per_page')) {
            $perPage = (int) $request->query('per_page');
            $request->query->set('per_page', max(1, min(self::MAX_PER_PAGE, $perPage)));
        }

        return $next($request);
    }
}
