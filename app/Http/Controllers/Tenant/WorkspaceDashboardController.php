<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\SubscriptionUsage;
use App\Models\User;
use App\Services\Analytics\ReportingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceDashboardController extends Controller
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    public function index(): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $subscription = $company->activeSubscription;
        $package = $subscription?->package;

        // Current usages & counts (automatically scoped to tenant via BelongsToTenant)
        $currentStaffCount = User::count();
        $currentListingsCount = Property::count();
        $totalLeads = Lead::count();

        // Monthly leads used
        $startOfMonth = now()->startOfMonth()->toDateString();
        $monthlyLeadsUsage = SubscriptionUsage::where('company_id', $company->id)
            ->where('metric_key', 'monthly_leads')
            ->where('period_start', $startOfMonth)
            ->value('current_value') ?? 0;

        // Pipeline stages breakdown
        $pipelineBreakdown = PipelineStage::withCount('leads')->orderBy('order_index')->get()->map(function ($stage) {
            return [
                'id' => $stage->id,
                'name' => $stage->name,
                'color' => $stage->color,
                'leads_count' => $stage->leads_count,
                'is_won' => $stage->is_won,
                'is_lost' => $stage->is_lost,
            ];
        });

        return $this->success([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'primary_color' => $company->primary_color,
                'logo_url' => $company->logo_url,
            ],
            'subscription' => [
                'package_name' => $package?->name ?? 'None',
                'tier' => $package?->tier?->value ?? 'none',
                'status' => $subscription?->status?->value ?? 'none',
                'trial_ends_at' => $subscription?->trial_ends_at,
                'ends_at' => $subscription?->ends_at,
            ],
            'quotas' => [
                'staff' => [
                    'current' => $currentStaffCount,
                    'limit' => $package?->staff_limit ?? 0,
                    'is_limit_reached' => $package && $currentStaffCount >= $package->staff_limit,
                ],
                'listings' => [
                    'current' => $currentListingsCount,
                    'limit' => $package?->listing_limit ?? 0,
                    'is_limit_reached' => $package && $currentListingsCount >= $package->listing_limit,
                ],
                'monthly_leads' => [
                    'current' => $monthlyLeadsUsage,
                    'limit' => $package?->monthly_leads_limit ?? 0,
                    'is_limit_reached' => $package && $monthlyLeadsUsage >= $package->monthly_leads_limit,
                ],
            ],
            'pipeline' => $pipelineBreakdown,
            'summary' => [
                'total_leads' => $totalLeads,
                'total_properties' => $currentListingsCount,
                'total_staff' => $currentStaffCount,
            ],
        ], 'Workspace dashboard retrieved.');
    }

    /**
     * Get Executive KPIs & Agent Leaderboards.
     */
    public function kpis(Request $request, ReportingService $reportingService): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $kpis = $reportingService->getAgencyKpis($company, $startDate, $endDate);

        return $this->success($kpis, 'Agency performance KPIs retrieved.');
    }

    /**
     * Export Leads to CSV.
     */
    public function exportLeads(Request $request, ReportingService $reportingService): Response
    {
        $company = $this->tenantContext->getTenant();
        $csv = $reportingService->exportLeadsCsv($company, $request->query('start_date'), $request->query('end_date'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"leads-{$company->slug}-" . date('Y-m-d') . ".csv\"",
        ]);
    }

    /**
     * Export Financial Transactions to CSV.
     */
    public function exportFinancials(Request $request, ReportingService $reportingService): Response
    {
        $company = $this->tenantContext->getTenant();
        $csv = $reportingService->exportFinancialsCsv($company, $request->query('start_date'), $request->query('end_date'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"transactions-{$company->slug}-" . date('Y-m-d') . ".csv\"",
        ]);
    }
}

