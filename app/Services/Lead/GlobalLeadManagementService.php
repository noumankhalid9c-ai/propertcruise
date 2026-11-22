<?php

namespace App\Services\Lead;

use App\Enums\LeadStatus;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAssignmentHistory;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GlobalLeadManagementService
{
    /**
     * Create a global lead manually directly from Super Admin.
     * Optionally assign immediately to an agency and/or internal agent.
     */
    public function createGlobalLead(
        array $data,
        User $admin,
        ?int $companyId = null,
        ?int $userId = null,
        ?string $notes = null
    ): Lead {
        return DB::transaction(function () use ($data, $admin, $companyId, $userId, $notes) {
            $company = $companyId ? Company::findOrFail($companyId) : null;
            $agent = $userId ? User::withoutGlobalScopes()->findOrFail($userId) : null;

            if ($agent && $company && $agent->company_id !== $company->id) {
                throw ValidationException::withMessages([
                    'assigned_user_id' => ['The selected agent does not belong to the selected agency.'],
                ]);
            }

            // Assign default pipeline stage if company is designated
            $pipelineStageId = null;
            if ($company) {
                $defaultStage = PipelineStage::where('company_id', $company->id)->where('is_default', true)->first()
                    ?? PipelineStage::where('company_id', $company->id)->orderBy('order_index')->first();
                $pipelineStageId = $defaultStage?->id;
            }

            // Format lead code
            $leadCode = $data['lead_code'] ?? ('PC-LD-' . mt_rand(10000, 99999));
            while (Lead::withoutGlobalScopes()->where('lead_code', $leadCode)->exists()) {
                $leadCode = 'PC-LD-' . mt_rand(10000, 99999);
            }

            $lead = Lead::withoutGlobalScopes()->create([
                'lead_code' => $leadCode,
                'company_id' => $company?->id,
                'pipeline_stage_id' => $pipelineStageId,
                'assigned_user_id' => $agent?->id,
                'assigned_by_user_id' => $company ? $admin->id : null,
                'creator_user_id' => $admin->id,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'whatsapp' => $data['whatsapp'] ?? $data['phone'],
                'email' => $data['email'] ?? null,
                'budget' => $data['budget'] ?? null,
                'budget_min' => $data['budget_min'] ?? null,
                'budget_max' => $data['budget_max'] ?? ($data['budget'] ?? null),
                'purpose' => $data['purpose'] ?? 'for_sale',
                'preferred_city' => $data['preferred_city'] ?? 'Lahore',
                'preferred_society' => $data['preferred_society'] ?? null,
                'preferred_property_type' => $data['preferred_property_type'] ?? null,
                'preferred_size' => $data['preferred_size'] ?? null,
                'source' => $data['source'] ?? 'super_admin_manual',
                'status' => $data['status'] ?? LeadStatus::NEW,
                'assignment_status' => $company ? 'assigned_to_agency' : 'unassigned',
                'priority' => $data['priority'] ?? 'medium',
                'assigned_at' => $company ? now() : null,
                'notes' => $data['notes'] ?? $notes,
                'additional_requirements' => $data['additional_requirements'] ?? null,
            ]);

            // Create assignment history if assigned
            if ($company) {
                LeadAssignmentHistory::create([
                    'lead_id' => $lead->id,
                    'from_company_id' => null,
                    'to_company_id' => $company->id,
                    'from_user_id' => null,
                    'to_user_id' => $agent?->id,
                    'assigned_by_user_id' => $admin->id,
                    'assignment_type' => 'manual',
                    'notes' => $notes ?? "Direct lead creation and assignment to {$company->name} by Super Admin.",
                ]);

                // Create initial activity log
                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'user_id' => $admin->id,
                    'type' => 'lead_assigned',
                    'notes' => "Lead {$lead->lead_code} assigned to {$company->name} (" . ($agent ? $agent->name : 'Unassigned Agent') . ").",
                    'completed_at' => now(),
                    'outcome' => 'assigned',
                ]);
            }

            AuditLogger::log(
                event: 'global_lead_created',
                auditableType: Lead::class,
                auditableId: $lead->id,
                newValues: [
                    'lead_code' => $lead->lead_code,
                    'customer_name' => $lead->customer_name,
                    'company_id' => $company?->id,
                    'assigned_user_id' => $agent?->id,
                ],
                description: "Super Admin created global lead {$lead->lead_code} for {$lead->customer_name}."
            );

            return $lead;
        });
    }

    /**
     * Level 1 Assignment: Super Admin assigns a lead to an agency.
     */
    public function assignToAgency(
        Lead $lead,
        Company $company,
        ?User $employee = null,
        ?string $notes = null,
        User $admin
    ): Lead {
        return DB::transaction(function () use ($lead, $company, $employee, $notes, $admin) {
            $fromCompanyId = $lead->company_id;
            $fromUserId = $lead->assigned_user_id;

            if ($employee && $employee->company_id !== $company->id) {
                throw ValidationException::withMessages([
                    'assigned_user_id' => ['The selected employee does not belong to the target agency.'],
                ]);
            }

            // Target company pipeline stage
            $targetStage = PipelineStage::where('company_id', $company->id)->where('is_default', true)->first()
                ?? PipelineStage::where('company_id', $company->id)->orderBy('order_index')->first();

            $assignmentType = $fromCompanyId ? 'transfer' : 'manual';

            $lead->update([
                'company_id' => $company->id,
                'assigned_user_id' => $employee?->id,
                'assigned_by_user_id' => $admin->id,
                'pipeline_stage_id' => $targetStage?->id,
                'assignment_status' => 'assigned_to_agency',
                'assigned_at' => now(),
                'status' => LeadStatus::ASSIGNED,
            ]);

            LeadAssignmentHistory::create([
                'lead_id' => $lead->id,
                'from_company_id' => $fromCompanyId,
                'to_company_id' => $company->id,
                'from_user_id' => $fromUserId,
                'to_user_id' => $employee?->id,
                'assigned_by_user_id' => $admin->id,
                'assignment_type' => $assignmentType,
                'notes' => $notes ?? ($fromCompanyId
                    ? "Transferred from Agency #{$fromCompanyId} to {$company->name}."
                    : "Assigned to {$company->name} by Super Admin."),
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $admin->id,
                'type' => 'lead_assigned',
                'notes' => "Lead assigned to agency {$company->name}." . ($employee ? " Agent: {$employee->name}" : ''),
                'completed_at' => now(),
                'outcome' => 'assigned',
            ]);

            AuditLogger::log(
                event: 'lead_assigned_to_agency',
                auditableType: Lead::class,
                auditableId: $lead->id,
                newValues: [
                    'from_company_id' => $fromCompanyId,
                    'to_company_id' => $company->id,
                    'assigned_user_id' => $employee?->id,
                ],
                description: "Lead {$lead->lead_code} assigned to {$company->name} by {$admin->name}."
            );

            return $lead->fresh();
        });
    }

    /**
     * Bulk assign multiple leads to a selected agency.
     */
    public function bulkAssignToAgency(
        array $leadIds,
        Company $company,
        ?User $employee = null,
        ?string $notes = null,
        User $admin
    ): int {
        $count = 0;
        foreach ($leadIds as $id) {
            $lead = Lead::withoutGlobalScopes()->find($id);
            if ($lead) {
                $this->assignToAgency($lead, $company, $employee, $notes, $admin);
                $count++;
            }
        }
        return $count;
    }

    /**
     * Reassign / Transfer lead between agencies.
     */
    public function reassignLead(
        Lead $lead,
        Company $newCompany,
        ?User $newEmployee = null,
        string $reason = '',
        User $admin
    ): Lead {
        return $this->assignToAgency(
            $lead,
            $newCompany,
            $newEmployee,
            "Transfer Reason: {$reason}",
            $admin
        );
    }

    /**
     * Unassign a lead from its current agency back to the unassigned global pool.
     */
    public function unassignLead(Lead $lead, User $admin, ?string $notes = null): Lead
    {
        return DB::transaction(function () use ($lead, $admin, $notes) {
            $fromCompanyId = $lead->company_id;
            $fromUserId = $lead->assigned_user_id;

            $lead->update([
                'company_id' => null,
                'assigned_user_id' => null,
                'assigned_by_user_id' => null,
                'pipeline_stage_id' => null,
                'assignment_status' => 'unassigned',
                'assigned_at' => null,
                'status' => LeadStatus::NEW,
            ]);

            LeadAssignmentHistory::create([
                'lead_id' => $lead->id,
                'from_company_id' => $fromCompanyId,
                'to_company_id' => null,
                'from_user_id' => $fromUserId,
                'to_user_id' => null,
                'assigned_by_user_id' => $admin->id,
                'assignment_type' => 'unassign',
                'notes' => $notes ?? 'Lead unassigned back to global pool.',
            ]);

            AuditLogger::log(
                event: 'lead_unassigned',
                auditableType: Lead::class,
                auditableId: $lead->id,
                newValues: ['from_company_id' => $fromCompanyId],
                description: "Lead {$lead->lead_code} unassigned from agency #{$fromCompanyId} by {$admin->name}."
            );

            return $lead->fresh();
        });
    }

    /**
     * Level 2 Assignment: Agency Manager or Owner assigns lead to an agency agent.
     */
    public function assignToEmployee(
        Lead $lead,
        User $employee,
        User $assigner,
        ?string $notes = null
    ): Lead {
        return DB::transaction(function () use ($lead, $employee, $assigner, $notes) {
            if ($lead->company_id !== $employee->company_id) {
                throw ValidationException::withMessages([
                    'employee' => ['Cannot assign lead to an employee of a different agency.'],
                ]);
            }

            $fromUserId = $lead->assigned_user_id;

            $lead->update([
                'assigned_user_id' => $employee->id,
                'status' => LeadStatus::ASSIGNED,
            ]);

            LeadAssignmentHistory::create([
                'lead_id' => $lead->id,
                'from_company_id' => $lead->company_id,
                'to_company_id' => $lead->company_id,
                'from_user_id' => $fromUserId,
                'to_user_id' => $employee->id,
                'assigned_by_user_id' => $assigner->id,
                'assignment_type' => 'level2',
                'notes' => $notes ?? "Lead assigned to agent {$employee->name}.",
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $assigner->id,
                'type' => 'agent_reassigned',
                'notes' => "Assigned to {$employee->name} by {$assigner->name}.",
                'completed_at' => now(),
                'outcome' => 'assigned',
            ]);

            return $lead->fresh();
        });
    }

    /**
     * Check for potential duplicate leads in database.
     */
    public function checkDuplicates(array $data): array
    {
        $duplicates = [];
        $phone = $data['phone'] ?? null;
        $whatsapp = $data['whatsapp'] ?? null;
        $email = $data['email'] ?? null;
        $name = $data['customer_name'] ?? null;

        $query = Lead::withoutGlobalScopes();

        if ($phone) {
            $cleaned = preg_replace('/[^0-9]/', '', $phone);
            $phoneMatches = (clone $query)->where(function ($q) use ($phone, $cleaned) {
                $q->where('phone', $phone)
                  ->orWhere('phone', 'like', "%{$phone}%");
                if (!empty($cleaned) && strlen($cleaned) >= 7) {
                    $q->orWhere('phone', 'like', "%" . substr($cleaned, -7) . "%");
                }
            })->with('company')->get();

            foreach ($phoneMatches as $match) {
                $duplicates[] = [
                    'id' => $match->id,
                    'lead_code' => $match->lead_code,
                    'customer_name' => $match->customer_name,
                    'phone' => $match->phone,
                    'matched_field' => 'phone',
                    'agency' => $match->company?->name ?? 'Unassigned (Global Pool)',
                    'status' => $match->status?->value ?? (string)$match->status,
                    'created_at' => $match->created_at?->format('Y-m-d H:i'),
                ];
            }
        }

        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailMatches = (clone $query)->where('email', $email)->with('company')->get();
            foreach ($emailMatches as $match) {
                if (!collect($duplicates)->pluck('id')->contains($match->id)) {
                    $duplicates[] = [
                        'id' => $match->id,
                        'lead_code' => $match->lead_code,
                        'customer_name' => $match->customer_name,
                        'phone' => $match->phone,
                        'matched_field' => 'email',
                        'agency' => $match->company?->name ?? 'Unassigned (Global Pool)',
                        'status' => $match->status?->value ?? (string)$match->status,
                        'created_at' => $match->created_at?->format('Y-m-d H:i'),
                    ];
                }
            }
        }

        return $duplicates;
    }

    /**
     * Get Central Distribution Summary Metrics for Super Admin.
     */
    public function getDistributionMetrics(): array
    {
        $allLeads = Lead::withoutGlobalScopes()->get();

        return [
            'total_leads' => $allLeads->count(),
            'unassigned_leads' => $allLeads->whereNull('company_id')->count(),
            'assigned_leads' => $allLeads->whereNotNull('company_id')->count(),
            'in_progress_leads' => $allLeads->whereIn('status', [
                LeadStatus::ASSIGNED,
                LeadStatus::CONTACT_ATTEMPTED,
                LeadStatus::CONTACTED,
                LeadStatus::INTERESTED,
                LeadStatus::FOLLOW_UP_REQUIRED,
                LeadStatus::MEETING_SCHEDULED,
                LeadStatus::SITE_VISIT,
                LeadStatus::NEGOTIATION,
                LeadStatus::BOOKING,
            ])->count(),
            'converted_leads' => $allLeads->where('status', LeadStatus::CLOSED_WON)->count(),
            'lost_leads' => $allLeads->whereIn('status', [LeadStatus::LOST, LeadStatus::NOT_INTERESTED])->count(),
        ];
    }

    /**
     * Get Agency Performance Summary Table for Global Reports.
     */
    public function getAgencyPerformanceReport(): Collection
    {
        $agencies = Company::withCount(['users'])->get();

        return $agencies->map(function (Company $agency) {
            $agencyLeads = Lead::withoutGlobalScopes()->where('company_id', $agency->id)->get();

            $received = $agencyLeads->count();
            $contacted = $agencyLeads->whereIn('status', [
                LeadStatus::CONTACTED,
                LeadStatus::INTERESTED,
                LeadStatus::FOLLOW_UP_REQUIRED,
                LeadStatus::MEETING_SCHEDULED,
                LeadStatus::SITE_VISIT,
                LeadStatus::NEGOTIATION,
                LeadStatus::BOOKING,
                LeadStatus::CLOSED_WON,
            ])->count();
            $siteVisits = $agencyLeads->where('status', LeadStatus::SITE_VISIT)->count();
            $won = $agencyLeads->where('status', LeadStatus::CLOSED_WON)->count();
            $lost = $agencyLeads->whereIn('status', [LeadStatus::LOST, LeadStatus::NOT_INTERESTED])->count();
            $conversionRate = $received > 0 ? round(($won / $received) * 100, 1) : 0;

            return [
                'agency_id' => $agency->id,
                'agency_code' => $agency->agency_code,
                'name' => $agency->name,
                'city' => $agency->city,
                'status' => $agency->status ?? ($agency->is_active ? 'active' : 'suspended'),
                'is_active' => $agency->is_active,
                'total_users' => $agency->users_count,
                'leads_received' => $received,
                'leads_contacted' => $contacted,
                'site_visits' => $siteVisits,
                'deals_won' => $won,
                'leads_lost' => $lost,
                'conversion_rate' => $conversionRate,
            ];
        });
    }

    /**
     * Get complete end-to-end journey for a lead from entry to conversion.
     */
    public function getLeadJourney(Lead $lead): array
    {
        $lead->load(['company', 'assignedAgent', 'pipelineStage', 'assignmentHistory.assignedBy', 'assignmentHistory.fromCompany', 'assignmentHistory.toCompany', 'activities.user', 'deals']);

        $timeline = [];

        // 1. Intake Event
        $timeline[] = [
            'timestamp' => $lead->created_at,
            'event' => 'Lead Created / Ingested',
            'actor' => 'System / Platform Intake',
            'description' => "Lead {$lead->lead_code} registered for {$lead->customer_name} ({$lead->phone}).",
        ];

        // 2. Assignment Histories
        foreach ($lead->assignmentHistory as $hist) {
            $timeline[] = [
                'timestamp' => $hist->created_at,
                'event' => 'Assignment / Transfer',
                'actor' => $hist->assignedBy?->name ?? 'Super Admin',
                'description' => $hist->notes ?? "Lead routing updated ({$hist->assignment_type}).",
            ];
        }

        // 3. CRM Activities (Calls, Site Visits, WhatsApp, Meetings)
        foreach ($lead->activities as $act) {
            $timeline[] = [
                'timestamp' => $act->created_at,
                'event' => ucfirst(str_replace('_', ' ', $act->type ?? $act->activity_type ?? 'Activity')),
                'actor' => $act->user?->name ?? 'Agent',
                'description' => $act->notes ?? 'Activity logged.',
            ];
        }

        // 4. Closed Deals
        foreach ($lead->deals as $deal) {
            $timeline[] = [
                'timestamp' => $deal->created_at,
                'event' => 'Deal Created: ' . $deal->deal_code,
                'actor' => $deal->agent?->name ?? 'Agent',
                'description' => "Deal closed for PKR " . number_format($deal->deal_value) . " (Status: {$deal->status}).",
            ];
        }

        // Sort chronological
        usort($timeline, fn($a, $b) => $a['timestamp'] <=> $b['timestamp']);

        return [
            'lead' => $lead,
            'agency' => $lead->company?->name ?? 'Unassigned (Platform Pool)',
            'agent' => $lead->assignedAgent?->name ?? 'Unassigned',
            'first_response_time_minutes' => $lead->first_response_at ? $lead->created_at->diffInMinutes($lead->first_response_at) : null,
            'timeline' => $timeline,
        ];
    }

    /**
     * Check for SLA violations across assigned leads (uncontacted leads exceeding SLA hours).
     */
    public function checkSlaViolations(?Company $company = null, int $slaHours = 2): Collection
    {
        $threshold = now()->subHours($slaHours);

        $query = Lead::withoutGlobalScopes()
            ->with(['company', 'assignedAgent'])
            ->whereNotNull('company_id')
            ->whereNull('first_response_at')
            ->where('assigned_at', '<', $threshold)
            ->whereNotIn('status', [LeadStatus::CLOSED_WON, LeadStatus::LOST, LeadStatus::NOT_INTERESTED]);

        if ($company) {
            $query->where('company_id', $company->id);
        }

        return $query->get()->map(function ($lead) {
            $overdueHours = round(abs(now()->diffInMinutes($lead->assigned_at)) / 60, 1);
            return [
                'lead_id' => $lead->id,
                'lead_code' => $lead->lead_code,
                'customer_name' => $lead->customer_name,
                'phone' => $lead->phone,
                'agency' => $lead->company?->name ?? 'N/A',
                'assigned_agent' => $lead->assignedAgent?->name ?? 'Unassigned',
                'assigned_at' => $lead->assigned_at?->format('Y-m-d H:i'),
                'hours_overdue' => $overdueHours,
                'sla_alert' => "First response overdue by {$overdueHours} hours!",
            ];
        });
    }
}


