<?php

namespace App\Services\Analytics;

use App\Models\Commission;
use App\Models\Company;
use App\Models\Deal;
use App\Models\FinancialTransaction;
use App\Models\Lead;
use App\Models\PlatformInvoice;
use App\Models\Property;
use App\Models\PropertyModerationReview;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    /**
     * Resolve date range presets into start and end strings.
     */
    public function resolveDateRange(string $preset = 'this_month', ?string $customStart = null, ?string $customEnd = null): array
    {
        $now = Carbon::now();

        return match ($preset) {
            'today' => [$now->toDateString(), $now->toDateString()],
            'yesterday' => [$now->copy()->subDay()->toDateString(), $now->copy()->subDay()->toDateString()],
            'this_week' => [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString()],
            'last_week' => [$now->copy()->subWeek()->startOfWeek()->toDateString(), $now->copy()->subWeek()->endOfWeek()->toDateString()],
            'this_month' => [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()],
            'last_month' => [$now->copy()->subMonth()->startOfMonth()->toDateString(), $now->copy()->subMonth()->endOfMonth()->toDateString()],
            'this_year' => [$now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString()],
            'custom' => [$customStart ?? $now->copy()->startOfMonth()->toDateString(), $customEnd ?? $now->toDateString()],
            default => [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()],
        };
    }

    /**
     * Global Platform Super Admin Comprehensive Reports.
     */
    public function getSuperAdminPlatformReport(string $preset = 'this_month', ?string $customStart = null, ?string $customEnd = null): array
    {
        [$startDate, $endDate] = $this->resolveDateRange($preset, $customStart, $customEnd);
        $startDt = "{$startDate} 00:00:00";
        $endDt = "{$endDate} 23:59:59";

        // 1. Platform-wide KPI Summary
        $totalAgencies = Company::count();
        $activeAgencies = Company::where('is_active', true)->count();
        $totalUsers = User::withoutGlobalScopes()->count();

        $totalLeads = Lead::withoutGlobalScopes()->whereBetween('created_at', [$startDt, $endDt])->count();
        $unassignedLeads = Lead::withoutGlobalScopes()->whereNull('company_id')->whereBetween('created_at', [$startDt, $endDt])->count();
        $assignedLeads = Lead::withoutGlobalScopes()->whereNotNull('company_id')->whereBetween('created_at', [$startDt, $endDt])->count();
        $convertedLeads = Lead::withoutGlobalScopes()->where('status', 'converted')->whereBetween('created_at', [$startDt, $endDt])->count();

        $totalProperties = Property::withoutGlobalScopes()->count();
        $approvedProperties = Property::withoutGlobalScopes()->where('status', 'approved')->count();
        $pendingProperties = Property::withoutGlobalScopes()->where('status', 'pending_approval')->count();
        $rejectedProperties = Property::withoutGlobalScopes()->where('status', 'rejected')->count();

        $subscriptionRevenue = (float)PlatformInvoice::where('status', 'paid')
            ->whereBetween('paid_at', [$startDt, $endDt])
            ->sum('total');

        $dealsCount = Deal::withoutGlobalScopes()->where('status', 'completed')->whereBetween('closing_date', [$startDate, $endDate])->count();
        $dealsVolume = (float)Deal::withoutGlobalScopes()->where('status', 'completed')->whereBetween('closing_date', [$startDate, $endDate])->sum('deal_value');

        // 2. Agency Performance Leaderboard
        $agencyLeaderboard = Company::withCount([
            'leads' => function ($q) use ($startDt, $endDt) {
                $q->whereBetween('created_at', [$startDt, $endDt]);
            },
            'deals' => function ($q) use ($startDate, $endDate) {
                $q->where('status', 'completed')->whereBetween('closing_date', [$startDate, $endDate]);
            },
            'properties' => function ($q) {
                $q->where('status', 'approved');
            },
        ])->get()->map(function ($agency) use ($startDate, $endDate) {
            $sales = (float)Deal::withoutGlobalScopes()->where('company_id', $agency->id)->where('status', 'completed')
                ->whereBetween('closing_date', [$startDate, $endDate])->sum('deal_value');

            $convRate = $agency->leads_count > 0 ? round(($agency->deals_count / $agency->leads_count) * 100, 2) : 0;

            return [
                'id' => $agency->id,
                'code' => $agency->agency_code,
                'name' => $agency->name,
                'leads_count' => $agency->leads_count,
                'deals_count' => $agency->deals_count,
                'sales_volume' => $sales,
                'conversion_rate' => $convRate,
                'active_properties' => $agency->properties_count,
                'is_active' => $agency->is_active,
            ];
        });

        return [
            'period' => ['preset' => $preset, 'start' => $startDate, 'end' => $endDate],
            'summary' => [
                'total_agencies' => $totalAgencies,
                'active_agencies' => $activeAgencies,
                'total_users' => $totalUsers,
                'total_leads' => $totalLeads,
                'unassigned_leads' => $unassignedLeads,
                'assigned_leads' => $assignedLeads,
                'converted_leads' => $convertedLeads,
                'conversion_rate' => $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 2) : 0,
                'total_properties' => $totalProperties,
                'approved_properties' => $approvedProperties,
                'pending_properties' => $pendingProperties,
                'rejected_properties' => $rejectedProperties,
                'subscription_revenue' => $subscriptionRevenue,
                'deals_count' => $dealsCount,
                'deals_volume' => $dealsVolume,
            ],
            'agency_leaderboard' => $agencyLeaderboard,
        ];
    }

    /**
     * Generate Agency Executive Dashboard KPIs and Financial P&L.
     */
    public function getAgencyKpis(Company $company, ?string $startDate = null, ?string $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth()->toDateString();
        $endDate = $endDate ?? now()->endOfMonth()->toDateString();
        $startDt = "{$startDate} 00:00:00";
        $endDt = "{$endDate} 23:59:59";

        // 1. Sales Funnel
        $totalLeads = Lead::where('company_id', $company->id)
            ->whereBetween('created_at', [$startDt, $endDt])
            ->count();

        $contactedLeads = Lead::where('company_id', $company->id)
            ->whereNotNull('first_response_at')
            ->whereBetween('created_at', [$startDt, $endDt])
            ->count();

        $dealsWon = Deal::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('closing_date', [$startDate, $endDate])
            ->count();

        $totalSalesVolume = Deal::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('closing_date', [$startDate, $endDate])
            ->sum('deal_value');

        // 2. Financials (Income vs Expenses)
        $totalIncome = FinancialTransaction::where('company_id', $company->id)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('amount');

        $totalExpenses = FinancialTransaction::where('company_id', $company->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('amount');

        $netProfit = $totalIncome - $totalExpenses;

        // 3. Agent Performance Scorecards
        $agentScorecards = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->withCount(['assignedLeads' => function ($q) use ($startDt, $endDt) {
                $q->whereBetween('created_at', [$startDt, $endDt]);
            }])
            ->get()
            ->map(function ($agent) use ($startDate, $endDate, $startDt, $endDt) {
                $closedDeals = Deal::withoutGlobalScopes()
                    ->where('agent_id', $agent->id)
                    ->where('status', 'completed')
                    ->whereBetween('closing_date', [$startDate, $endDate])
                    ->count();

                $salesAmount = Deal::withoutGlobalScopes()
                    ->where('agent_id', $agent->id)
                    ->where('status', 'completed')
                    ->whereBetween('closing_date', [$startDate, $endDate])
                    ->sum('deal_value');

                $commissionsEarned = Commission::where('user_id', $agent->id)
                    ->where('status', '!=', 'cancelled')
                    ->whereBetween('created_at', [$startDt, $endDt])
                    ->sum('amount');

                return [
                    'agent_id' => $agent->id,
                    'name' => $agent->name,
                    'leads_handled' => $agent->assigned_leads_count,
                    'deals_closed' => $closedDeals,
                    'sales_amount' => (float)$salesAmount,
                    'commissions_earned' => (float)$commissionsEarned,
                    'conversion_rate' => $agent->assigned_leads_count > 0 ? round(($closedDeals / $agent->assigned_leads_count) * 100, 2) : 0,
                ];
            });

        return [
            'period' => ['start' => $startDate, 'end' => $endDate],
            'funnel' => [
                'total_leads' => $totalLeads,
                'contacted_leads' => $contactedLeads,
                'deals_closed' => $dealsWon,
                'conversion_rate' => $totalLeads > 0 ? round(($dealsWon / $totalLeads) * 100, 2) : 0,
                'total_sales_value' => (float)$totalSalesVolume,
            ],
            'financials' => [
                'total_income' => (float)$totalIncome,
                'total_expenses' => (float)$totalExpenses,
                'net_profit' => (float)$netProfit,
                'currency' => 'PKR',
            ],
            'agent_leaderboard' => $agentScorecards,
        ];
    }

    /**
     * Export Leads to CSV string.
     */
    public function exportLeadsCsv(?Company $company = null, ?string $startDate = null, ?string $endDate = null): string
    {
        $query = Lead::withoutGlobalScopes()->with(['assignedAgent', 'pipelineStage', 'company']);

        if ($company) {
            $query->where('company_id', $company->id);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
        }

        $leads = $query->latest()->get();

        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['Lead Code', 'Agency', 'Customer Name', 'Phone', 'WhatsApp', 'Email', 'Budget PKR', 'Preferred Location', 'Stage', 'Assigned Agent', 'Created At']);

        foreach ($leads as $lead) {
            fputcsv($output, [
                $lead->lead_code ?? $lead->id,
                $lead->company?->name ?? 'Unassigned (Platform Pool)',
                $lead->customer_name,
                $lead->phone,
                $lead->whatsapp ?? '',
                $lead->email ?? '',
                $lead->budget_max ? number_format($lead->budget_max) : '',
                $lead->preferred_location ?? '',
                $lead->pipelineStage?->name ?? ($lead->status?->value ?? (string)$lead->status),
                $lead->assignedAgent?->name ?? 'Unassigned',
                $lead->created_at->format('Y-m-d H:i:s'),
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Export Financial Transactions to CSV string.
     */
    public function exportFinancialsCsv(Company $company, ?string $startDate = null, ?string $endDate = null): string
    {
        $query = FinancialTransaction::where('company_id', $company->id)->with(['account', 'category']);

        if ($startDate && $endDate) {
            $query->whereBetween('transaction_date', [$startDate, $endDate]);
        }

        $txns = $query->latest('transaction_date')->get();

        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['Voucher Number', 'Date', 'Type', 'Category', 'Account', 'Amount PKR', 'Reference', 'Description']);

        foreach ($txns as $tx) {
            fputcsv($output, [
                $tx->voucher_number ?? $tx->reference_number,
                $tx->transaction_date?->format('Y-m-d') ?? (string)$tx->transaction_date,
                strtoupper($tx->type),
                $tx->category?->name ?? 'Uncategorized',
                $tx->account?->name ?? 'General',
                number_format($tx->amount, 2),
                $tx->reference_number ?? '',
                $tx->description ?? '',
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }
}
