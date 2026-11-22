<?php

namespace App\Services\Operations;

use App\Models\Commission;
use App\Models\CommissionRule;
use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CommissionCalculationService
{
    /**
     * Calculate and generate commissions for a closed/approved deal.
     * Evaluates custom company rules if configured; otherwise applies the standard split.
     */
    public function generateForDeal(Deal $deal, array $splitRules = []): array
    {
        return DB::transaction(function () use ($deal, $splitRules) {
            $commissions = [];
            $totalPool = (float)$deal->commission_pool;

            if ($totalPool <= 0) {
                // Default 1% standard real estate agency commission on sale value in Lahore
                $totalPool = (float)$deal->deal_value * 0.01;
                $deal->update(['commission_pool' => $totalPool]);
            }

            $currency = $deal->currency ?: 'PKR';
            $company = $deal->company ?? Company::find($deal->company_id);

            // Check if company has custom active commission rules
            $customRules = CommissionRule::where('company_id', $deal->company_id)
                ->forDeal($deal)
                ->get();

            if ($customRules->isNotEmpty()) {
                foreach ($customRules as $rule) {
                    $amount = 0.0;
                    $percentage = $rule->percentage;

                    switch ($rule->rule_type) {
                        case 'fixed':
                            $amount = (float)$rule->fixed_amount;
                            break;
                        case 'percentage_sale':
                            $amount = ((float)$deal->deal_value * (float)$rule->percentage) / 100;
                            break;
                        case 'percentage_pool':
                        case 'agent_split':
                        case 'manager_override':
                        case 'team_split':
                        case 'referral':
                        case 'agency_retained':
                        case 'custom':
                        default:
                            $amount = ($totalPool * (float)$rule->percentage) / 100;
                            break;
                    }

                    // Determine recipient user ID based on rule recipient role
                    $recipientUserId = match ($rule->recipient_role) {
                        'sales_manager', 'manager' => $deal->agent?->manager_id ?? $deal->agent_id,
                        'team_lead' => $deal->agent?->team_lead_id ?? $deal->agent?->manager_id ?? $deal->agent_id,
                        'agency', 'company' => null, // Retained by brokerage
                        default => $deal->agent_id,
                    };

                    if ($rule->recipient_role === 'agency' || $rule->recipient_role === 'agency_retained') {
                        // Brokerage retained share can be logged or attributed to company owner
                        $owner = User::withoutGlobalScopes()->where('company_id', $deal->company_id)->where('is_active', true)->first();
                        $recipientUserId = $owner?->id ?? $deal->agent_id;
                    }

                    if ($amount > 0 && $recipientUserId) {
                        $commission = Commission::create([
                            'company_id' => $deal->company_id,
                            'deal_id' => $deal->id,
                            'user_id' => $recipientUserId,
                            'recipient_role' => $rule->recipient_role,
                            'percentage' => $percentage,
                            'amount' => $amount,
                            'currency' => $currency,
                            'status' => 'approved',
                            'approved_at' => now(),
                            'notes' => "Rule: {$rule->name} ({$rule->rule_type})",
                        ]);
                        $commissions[] = $commission;
                    }
                }
            }

            // Fallback to Standard Default Split if no custom rules generated commissions
            if (empty($commissions)) {
                $agentShare = $splitRules['agent_percentage'] ?? 60.0;
                $agentAmount = ($totalPool * $agentShare) / 100;

                $agentCommission = Commission::create([
                    'company_id' => $deal->company_id,
                    'deal_id' => $deal->id,
                    'user_id' => $deal->agent_id,
                    'recipient_role' => 'closing_agent',
                    'percentage' => $agentShare,
                    'amount' => $agentAmount,
                    'currency' => $currency,
                    'status' => 'approved',
                    'approved_at' => now(),
                ]);
                $commissions[] = $agentCommission;

                // Manager Split (if agent reports to a manager)
                if ($deal->agent && $deal->agent->manager_id) {
                    $managerShare = $splitRules['manager_percentage'] ?? 15.0;
                    $managerAmount = ($totalPool * $managerShare) / 100;

                    $managerCommission = Commission::create([
                        'company_id' => $deal->company_id,
                        'deal_id' => $deal->id,
                        'user_id' => $deal->agent->manager_id,
                        'recipient_role' => 'sales_manager',
                        'percentage' => $managerShare,
                        'amount' => $managerAmount,
                        'currency' => $currency,
                        'status' => 'approved',
                        'approved_at' => now(),
                    ]);
                    $commissions[] = $managerCommission;
                }
            }

            AuditLogger::log(
                event: 'commissions_calculated',
                auditableType: Deal::class,
                auditableId: $deal->id,
                description: "Commissions calculated for Deal '{$deal->deal_code}'."
            );

            return $commissions;
        });
    }

    /**
     * Mark a commission as paid.
     */
    public function markAsPaid(Commission $commission, User $payer, string $voucherRef): Commission
    {
        $commission->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_voucher_ref' => $voucherRef,
        ]);

        return $commission;
    }

    /**
     * Get commission statement for an individual agent or manager.
     */
    public function getCommissionStatement(User $user, ?string $month = null): array
    {
        $query = Commission::where('user_id', $user->id)->with('deal.property');

        if ($month) {
            $start = "{$month}-01 00:00:00";
            $end = date('Y-m-t 23:59:59', strtotime($start));
            $query->whereBetween('created_at', [$start, $end]);
        }

        $commissions = $query->latest()->get();
        $totalEarned = (float)$commissions->where('status', '!=', 'cancelled')->sum('amount');
        $totalPaid = (float)$commissions->where('status', 'paid')->sum('amount');
        $pendingPayout = $totalEarned - $totalPaid;

        return [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'month' => $month,
            'total_earned' => $totalEarned,
            'total_paid' => $totalPaid,
            'pending_payout' => $pendingPayout,
            'currency' => 'PKR',
            'records' => $commissions,
        ];
    }

    /**
     * Monthly commission report for agency management or platform super admin overview.
     */
    public function getMonthlyCommissionReport(?Company $company = null, string $month = ''): array
    {
        $month = $month ?: now()->format('Y-m');
        $start = "{$month}-01 00:00:00";
        $end = date('Y-m-t 23:59:59', strtotime($start));

        $query = Commission::withoutGlobalScopes()
            ->with(['user:id,name,email,designation', 'deal:id,deal_code,deal_value,property_id', 'company:id,name,agency_code'])
            ->whereBetween('created_at', [$start, $end]);

        if ($company) {
            $query->where('company_id', $company->id);
        }

        $records = $query->latest()->get();
        $totalCommissions = (float)$records->where('status', '!=', 'cancelled')->sum('amount');
        $totalPaid = (float)$records->where('status', 'paid')->sum('amount');

        return [
            'month' => $month,
            'company_id' => $company?->id,
            'company_name' => $company?->name ?? 'All Agencies (Platform Overview)',
            'total_commissions' => $totalCommissions,
            'total_paid' => $totalPaid,
            'total_pending' => $totalCommissions - $totalPaid,
            'count' => $records->count(),
            'records' => $records,
        ];
    }
}
