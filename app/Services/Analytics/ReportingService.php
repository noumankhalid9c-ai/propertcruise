<?php

namespace App\Services\Analytics;

use App\Models\Company;
use App\Models\Deal;
use App\Models\FinancialTransaction;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    /**
     * Generate Agency Executive Dashboard KPIs and Financial P&L.
     */
    public function getAgencyKpis(Company $company, ?string $startDate = null, ?string $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth()->toDateString();
        $endDate = $endDate ?? now()->endOfMonth()->toDateString();

        // 1. Sales Funnel
        $totalLeads = Lead::where('company_id', $company->id)
            ->whereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->count();

        $contactedLeads = Lead::where('company_id', $company->id)
            ->whereNotNull('first_response_at')
            ->whereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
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
            ->withCount(['assignedLeads' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
            }])
            ->get()
            ->map(function ($agent) use ($startDate, $endDate) {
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

                return [
                    'agent_id' => $agent->id,
                    'name' => $agent->name,
                    'leads_handled' => $agent->assigned_leads_count,
                    'deals_closed' => $closedDeals,
                    'sales_amount' => (float)$salesAmount,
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
}

