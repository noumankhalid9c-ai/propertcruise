<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Super Admin bypass
        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }
        });

        // Dynamic permission checking
        Gate::define('export-leads', function (User $user) {
            return $user->hasPermission('leads.export') || $user->isCompanyOwner();
        });

        Gate::define('manage-staff', function (User $user) {
            return $user->hasPermission('staff.manage') || $user->isCompanyOwner();
        });

        Gate::define('approve-deals', function (User $user) {
            return $user->hasPermission('deals.approve') || $user->isCompanyOwner();
        });

        Gate::define('manage-payroll', function (User $user) {
            return $user->hasPermission('payroll.manage') || $user->isCompanyOwner();
        });
    }
}

