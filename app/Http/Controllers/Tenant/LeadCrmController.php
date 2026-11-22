<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadDispute;
use App\Models\PipelineStage;
use App\Services\Audit\AuditLogger;
use App\Services\CRM\LeadDistributionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadCrmController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected LeadDistributionService $distributionService
    ) {
    }

    /**
     * Get Kanban board view (Leads grouped by pipeline stages).
     */
    public function kanban(): JsonResponse
    {
        $stages = PipelineStage::with(['leads' => function ($q) {
            $q->with(['assignedAgent:id,name,phone,whatsapp', 'property:id,title,price,size,size_unit'])
              ->latest();
        }])->orderBy('order_index')->get();

        return $this->success($stages);
    }

    /**
     * Update lead pipeline stage (e.g. dragged in Kanban from 'new' to 'site_visit').
     */
    public function updateStage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'pipeline_stage_id' => 'required|exists:pipeline_stages,id',
            'notes' => 'nullable|string',
        ]);

        $lead = Lead::findOrFail($id);
        $stage = PipelineStage::findOrFail($request->input('pipeline_stage_id'));

        $oldStageId = $lead->pipeline_stage_id;
        $lead->update([
            'pipeline_stage_id' => $stage->id,
            'status' => $stage->slug,
            'first_response_at' => $lead->first_response_at ?? now(),
        ]);

        // Record Stage Change Activity
        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'type' => 'stage_change',
            'notes' => $request->input('notes') ?? "Moved lead to stage: {$stage->name}",
            'completed_at' => now(),
            'outcome' => 'completed',
        ]);

        return $this->success($lead->fresh(['pipelineStage', 'assignedAgent']), 'Lead stage updated successfully.');
    }

    /**
     * Log an activity on a lead (call log, site visit, meeting, note).
     */
    public function logActivity(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:call_log,meeting,site_visit,note,reminder',
            'notes' => 'required|string',
            'scheduled_at' => 'nullable|date',
            'outcome' => 'nullable|string',
        ]);

        $activity = LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'notes' => $validated['notes'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'completed_at' => empty($validated['scheduled_at']) ? now() : null,
            'outcome' => $validated['outcome'] ?? 'completed',
        ]);

        // If this was the first interaction, update first response timestamp
        if (empty($lead->first_response_at)) {
            $lead->update(['first_response_at' => now()]);
        }

        return $this->success($activity, 'Activity recorded.', 201);
    }

    /**
     * Dispute an invalid or duplicate lead (submitted to Super Admin for credit refund).
     */
    public function dispute(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $company = $this->tenantContext->getTenant();

        $validated = $request->validate([
            'reason' => 'required|in:duplicate,fake_number,wrong_city,unresponsive,out_of_budget',
            'evidence' => 'required|string|max:1000',
        ]);

        $dispute = LeadDispute::create([
            'company_id' => $company->id,
            'lead_id' => $lead->id,
            'claimant_user_id' => $request->user()->id,
            'reason' => $validated['reason'],
            'evidence' => $validated['evidence'],
            'status' => 'pending',
        ]);

        $lead->update(['is_disputed' => true, 'dispute_reason' => $validated['reason']]);

        return $this->success($dispute, 'Lead dispute submitted for Super Admin review.', 201);
    }

    /**
     * Level 2 Assignment: Agency Manager assigns lead to an agency agent.
     */
    public function assignAgent(Request $request, int $id, \App\Services\Lead\GlobalLeadManagementService $leadService): JsonResponse
    {
        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'assigned_user_id' => 'required|exists:users,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $employee = \App\Models\User::where('company_id', $lead->company_id)->findOrFail($validated['assigned_user_id']);

        $updatedLead = $leadService->assignToEmployee(
            lead: $lead,
            employee: $employee,
            assigner: $request->user(),
            notes: $validated['notes'] ?? null
        );

        return $this->success($updatedLead->fresh(['assignedAgent']), 'Lead successfully assigned to agent.');
    }
}


