<?php

namespace App\Services\Operations;

use App\Models\Commission;
use App\Models\Deal;
use App\Models\User;
use App\Services\Audit\AuditLogger;

class CommissionCalculationService
{
    /**
     * Calculate and generate commissions for a closed/approved deal.
     */
    public function generateForDeal(Deal $deal, array $splitRules = []): array
    {
        $commissions = [];
        $totalPool = (float)$deal->commission_pool;

        if ($totalPool <= 0) {
            // Default 1% standard real estate agency commission on sale value in Lahore
            $totalPool = (float)$deal->deal_value * 0.01;
            $deal->update(['commission_pool' => $totalPool]);
        }

        // Standard Default Split:
        // 60% of commission pool to closing agent
        // 20% to sales manager
        // 20% retained by agency company
        $agentShare = $splitRules['agent_percentage'] ?? 60.0;
        $agentAmount = ($totalPool * $agentShare) / 100;

        $currency = $deal->currency ?: 'PKR';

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

        AuditLogger::log(
            event: 'commissions_calculated',
            auditableType: Deal::class,
            auditableId: $deal->id,
            description: "Commissions calculated for Deal '{$deal->deal_code}'."
        );

        return $commissions;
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
}
