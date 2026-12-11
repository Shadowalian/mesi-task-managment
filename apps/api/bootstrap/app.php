<?php

use App\Exceptions\BranchScopeViolation;
use App\Exceptions\InvalidStateTransition;
use App\Http\Middleware\ClampPagination;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\ResolveActiveBranch;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Cookie/CSRF SPA auth only when explicitly enabled (local same-origin).
        // Production Vercel ↔ Railway uses Bearer tokens — statefulApi would CSRF-fail.
        if (filter_var(env('SANCTUM_STATEFUL_API', false), FILTER_VALIDATE_BOOLEAN)) {
            $middleware->statefulApi();
        }

        $middleware->api(prepend: [
            ForceJsonResponse::class,
            ClampPagination::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'branch' => ResolveActiveBranch::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (InvalidStateTransition $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }
        });

        $exceptions->render(function (BranchScopeViolation $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 403);
            }
        });

        $exceptions->render(function (ValidationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }
        });
    })->create();
