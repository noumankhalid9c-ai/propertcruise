<?php

namespace App\Services\Tenancy;

use App\Enums\UserType;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TenantService
{
    public function __construct(protected TenantContext $context)
    {
    }

    /**
     * Get Current Active Tenant.
     */
    public function getCurrentTenant(): ?Company
    {
        return $this->context->getTenant();
    }

    /**
     * Check Tenant Status (active, inactive, suspended, pending).
     */
    public function checkTenantStatus(?Company $tenant = null): string
    {
        $tenant = $tenant ?? $this->getCurrentTenant();
        if (!$tenant) {
            return 'inactive';
        }

        if (!$tenant->is_active || $tenant->status === 'suspended') {
            return 'suspended';
        }

        if ($tenant->status === 'pending' || $tenant->status === 'pending_approval') {
            return 'pending';
        }

        if ($tenant->status === 'inactive') {
            return 'inactive';
        }

        return 'active';
    }

    /**
     * Check whether a given user belongs to a specific tenant.
     */
    public function checkUserTenantMembership(User $user, Company $tenant): bool
    {
        // Global Super Admin has authorized platform-wide oversight
        if ($user->user_type === UserType::PLATFORM || $user->roles()->where('slug', 'super_admin')->exists()) {
            return true;
        }

        return (int) $user->company_id === (int) $tenant->id;
    }

    /**
     * Resolve the tenant for the current request.
     * Hierarchy: Authenticated User Tenant -> Subdomain -> Header (X-Tenant-ID).
     */
    public function resolveTenant(Request $request): ?Company
    {
        // 1. Resolve from Authenticated User (Highest Security)
        $user = $request->user();
        if ($user && $user->company_id) {
            return Company::find($user->company_id);
        }

        // 2. Resolve via Header (API or testing context)
        if ($request->hasHeader('X-Tenant-ID')) {
            $headerId = $request->header('X-Tenant-ID');
            return Company::find($headerId);
        }

        // 3. Resolve via Subdomain (e.g. apex.propertcruise.test)
        $host = $request->getHost();
        $baseDomain = config('app.base_domain', 'propertycruise.com');
        if (str_contains($host, '.') && !in_array($host, ['localhost', '127.0.0.1'])) {
            $subdomain = explode('.', $host)[0];
            $company = Company::where('slug', $subdomain)->first();
            if ($company) {
                return $company;
            }
        }

        return null;
    }

    /**
     * Validate whether a user has access to a tenant workspace, throwing or returning boolean.
     */
    public function validateTenantAccess(User $user, ?Company $tenant = null, bool $throw = false): bool
    {
        $tenant = $tenant ?? $this->getCurrentTenant();

        if (!$tenant) {
            if ($throw) {
                throw new HttpException(404, 'No active tenant workspace found.');
            }
            return false;
        }

        // 1. Verify user membership
        if (!$this->checkUserTenantMembership($user, $tenant)) {
            if ($throw) {
                throw new HttpException(403, 'Cross-tenant access forbidden. You do not belong to this company workspace.');
            }
            return false;
        }

        // 2. Verify tenant status
        $status = $this->checkTenantStatus($tenant);
        if ($status === 'suspended') {
            if ($throw) {
                throw new HttpException(403, 'This agency workspace is currently suspended. Please contact platform support.');
            }
            return false;
        }

        if ($status === 'pending') {
            if ($throw) {
                throw new HttpException(403, 'This agency workspace is pending administrator approval.');
            }
            return false;
        }

        if ($status === 'inactive') {
            if ($throw) {
                throw new HttpException(403, 'This agency workspace is inactive.');
            }
            return false;
        }

        return true;
    }

    /**
     * Set active tenant context.
     */
    public function setTenant(?Company $tenant): void
    {
        $this->context->setTenant($tenant);
    }
}

