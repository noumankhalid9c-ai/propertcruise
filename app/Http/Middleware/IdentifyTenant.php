<?php

namespace App\Http\Middleware;

use App\Exceptions\TenantNotFoundException;
use App\Exceptions\UnauthorizedTenantAccessException;
use App\Models\Company;
use App\Models\CompanyDomain;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next, string $requirement = 'required'): Response
    {
        $company = $this->resolveTenant($request);

        if (!$company && $requirement === 'required') {
            throw new TenantNotFoundException("Tenant company could not be resolved for this request.");
        }

        if ($company) {
            // Check if user is authenticated and validate membership
            $user = $request->user();
            if ($user && !$user->isSuperAdmin()) {
                if ((int)$user->company_id !== (int)$company->id) {
                    throw new UnauthorizedTenantAccessException("Access denied. You do not belong to company {$company->name}.");
                }
            }

            $this->tenantContext->setTenant($company);
        }

        return $next($request);
    }

    protected function resolveTenant(Request $request): ?Company
    {
        // 1. Check custom domain or subdomain
        $host = $request->getHost();
        $centralDomains = config('tenancy.central_domains', []);

        // Custom domain lookup
        $domainRecord = CompanyDomain::with('company')->where('domain', $host)->where('is_verified', true)->first();
        if ($domainRecord && $domainRecord->company) {
            return $domainRecord->company;
        }

        // Subdomain extraction
        foreach ($centralDomains as $central) {
            if (str_ends_with($host, '.' . $central)) {
                $subdomain = substr($host, 0, -(strlen($central) + 1));
                if (!empty($subdomain) && $subdomain !== 'www') {
                    $company = Company::where('slug', $subdomain)->first();
                    if ($company) {
                        return $company;
                    }
                }
            }
        }

        // 2. Check X-Tenant-Slug or X-Company-ID headers (useful for API clients & mobile apps)
        $headerSlug = $request->header(config('tenancy.header_key', 'X-Tenant-Slug'));
        if ($headerSlug) {
            $company = Company::where('slug', $headerSlug)->first();
            if ($company) {
                return $company;
            }
        }

        $headerCompanyId = $request->header('X-Tenant-ID')
            ?? $request->header(config('tenancy.id_header_key', 'X-Company-ID'));
        if ($headerCompanyId) {
            $company = Company::find($headerCompanyId);
            if ($company) {
                return $company;
            }
        }

        // 3. Authenticated user's company (if available)
        $user = $request->user();
        if ($user && $user->company_id) {
            return $user->company;
        }

        return null;
    }
}

