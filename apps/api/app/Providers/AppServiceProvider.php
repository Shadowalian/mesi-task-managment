<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Support\BranchContext;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BranchContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // NOTE: HandleOrderStatusChanged is auto-discovered from app/Listeners.
        // Registering it here as well made it run twice per status change
        // (duplicate notifications, doubled cascading transitions).

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }
}
