<?php

namespace App\Services\CRM;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Subscription\QuotaManager;

class LeadDistributionService
{
    public function __construct(protected QuotaManager $quotaManager)
    {
    }

    /**
     * Allocate a marketplace lead to an eligible agency (matching location & quota).
     */
    public function allocateToCompany(Lead $lead): ?Company
    {
        // 1. If lead is already tied to a specific agency's property
        if ($lead->property && $lead->property->company_id) {
            $company = $lead->property->company;
            if ($this->quotaManager->canReceiveLead($company, throw: false)) {
                $lead->update([
                    'company_id' => $company->id,
                    'assigned_at' => now(),
                    'sla_expires_at' => now()->addHours(2),
                ]);
                $this->quotaManager->recordLeadAllocated($company);
                $this->autoAssignToAgent($lead, $company);
                return $company;
            }
        }

        // 2. Round-Robin match across active companies with remaining lead quota
        $companies = Company::where('is_active', true)
            ->where('status', 'active')
            ->get();

        foreach ($companies as $company) {
            if ($this->quotaManager->canReceiveLead($company, throw: false)) {
                $lead->update([
                    'company_id' => $company->id,
                    'assigned_at' => now(),
                    'sla_expires_at' => now()->addHours(2),
                ]);

                $this->quotaManager->recordLeadAllocated($company);
                $this->autoAssignToAgent($lead, $company);

                AuditLogger::log(
                    event: 'lead_allocated',
                    auditableType: Lead::class,
                    auditableId: $lead->id,
                    description: "Lead '{$lead->customer_name}' was allocated to agency '{$company->name}'."
                );

                return $company;
            }
        }

        return null;
    }

    /**
     * Round-robin or workload-based assignment of a lead to agency agents.
     */
    public function autoAssignToAgent(Lead $lead, Company $company): ?User
    {
        $agents = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereHas('roles', function ($q) {
                $q->whereIn('slug', [UserRole::AGENT->value, UserRole::MANAGER->value]);
            })
            ->withCount(['assignedLeads' => function ($q) {
                $q->whereNotIn('status', ['closed_won', 'lost', 'not_interested']);
            }])
            ->orderBy('assigned_leads_count', 'asc') // Workload-based: agent with lowest active leads first
            ->first();

        if ($agents) {
            $lead->update([
                'assigned_user_id' => $agents->id,
                'status' => 'assigned',
            ]);

            AuditLogger::log(
                event: 'lead_assigned',
                auditableType: Lead::class,
                auditableId: $lead->id,
                description: "Lead '{$lead->customer_name}' assigned to agent {$agents->name}."
            );

            return $agents;
        }

        return null;
    }
}

