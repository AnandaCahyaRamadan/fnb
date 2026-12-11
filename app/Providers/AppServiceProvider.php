<?php

namespace App\Providers;

use App\Services\DomainContextService;
use App\Services\SubscriptionGuardService;
use App\Services\TenantContextService;
use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DomainContextService::class);
        $this->app->scoped(TenantContextService::class);
        $this->app->scoped(SubscriptionGuardService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app()->setLocale('id');
        Carbon::setLocale('id');
    }
}
