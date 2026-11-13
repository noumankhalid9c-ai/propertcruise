<?php

namespace App\Providers;

use App\Services\Subscription\QuotaManager;
use App\Services\Subscription\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantProvisioningService;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Singleton TenantContext instance for the request lifecycle
        $this->app->singleton(TenantContext::class, function () {
            return new TenantContext();
        });

        $this->app->singleton(TenantProvisioningService::class);
        $this->app->singleton(QuotaManager::class);
        $this->app->singleton(SubscriptionService::class);
    }

    public function boot(): void
    {
        //
    }
}

