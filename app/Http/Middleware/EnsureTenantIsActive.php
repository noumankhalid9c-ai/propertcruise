<?php

namespace App\Http\Middleware;

use App\Exceptions\TenantSuspendedException;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenantContext->getTenant();

        if ($tenant) {
            if (!$tenant->is_active || $tenant->isSuspended()) {
                throw new TenantSuspendedException("The workspace for '{$tenant->name}' has been suspended or deactivated.");
            }
        }

        return $next($request);
    }
}

