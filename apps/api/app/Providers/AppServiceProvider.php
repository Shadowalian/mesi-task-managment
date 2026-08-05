<?php

namespace App\Providers;

use App\Events\OrderStatusChanged;
use App\Listeners\HandleOrderStatusChanged;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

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
        Event::listen(OrderStatusChanged::class, HandleOrderStatusChanged::class);
    }
}
