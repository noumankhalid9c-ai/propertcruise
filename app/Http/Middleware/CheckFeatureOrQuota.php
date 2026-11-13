<?php

namespace App\Http\Middleware;

use App\Services\Subscription\QuotaManager;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeatureOrQuota
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected QuotaManager $quotaManager
    ) {
    }

    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        $tenant = $this->tenantContext->getTenant();

        if (!$tenant) {
            return response()->json(['success' => false, 'message' => 'Tenant context missing.'], 404);
        }

        if (!$this->quotaManager->hasFeature($tenant, $featureKey)) {
            return response()->json([
                'success' => false,
                'error' => 'FEATURE_NOT_IN_PLAN',
                'message' => "The feature '{$featureKey}' is not enabled on your current plan. Please upgrade to access this feature.",
            ], 403);
        }

        return $next($request);
    }
}

