<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Services\Lead\GlobalLeadManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GlobalLeadWebController extends Controller
{
    /**
     * Display a paginated, filterable list of all leads across the platform.
     */
    public function index(Request $request, GlobalLeadManagementService $leadService): View
    {
        $query = Lead::withoutGlobalScopes()
            ->with(['company', 'assignedAgent', 'assignedBy', 'pipelineStage'])
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('lead_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('preferred_society', 'like', "%{$search}%");
            });
        }

        if ($assignmentStatus = $request->input('assignment_status')) {
            $query->where('assignment_status', $assignmentStatus);
        }

        if ($companyId = $request->input('company_id')) {
            if ($companyId === 'unassigned') {
                $query->whereNull('company_id');
            } else {
                $query->where('company_id', $companyId);
            }
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        if ($purpose = $request->input('purpose')) {
            $query->where('purpose', $purpose);
        }

        if ($source = $request->input('source')) {
            $query->where('source', $source);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $leads = $query->paginate(20)->withQueryString();
        $metrics = $leadService->getDistributionMetrics();
        $companies = Company::where('is_active', true)->orderBy('name')->get();

        return view('admin.leads.index', compact('leads', 'metrics', 'companies'));
    }

    /**
     * Show manual lead creation form.
     */
    public function create(): View
    {
        $companies = Company::where('is_active', true)
            ->with(['users' => function ($q) {
                $q->where('is_active', true)->select('id', 'company_id', 'name', 'designation');
            }])
            ->orderBy('name')
            ->get();

        return view('admin.leads.create', compact('companies'));
    }

    /**
     * Store new lead directly from Super Admin.
     */
    public function store(Request $request, GlobalLeadManagementService $leadService): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'purpose' => 'required|string|in:for_sale,for_rent,investment,wanted',
            'preferred_city' => 'required|string|max:100',
            'preferred_society' => 'nullable|string|max:100',
            'preferred_property_type' => 'nullable|string|max:50',
            'preferred_size' => 'nullable|string|max:50',
            'budget' => 'nullable|numeric|min:0',
            'source' => 'required|string|max:50',
            'priority' => 'required|in:low,medium,high,urgent',
            'notes' => 'nullable|string|max:2000',
            'additional_requirements' => 'nullable|string|max:2000',

            // Assignment
            'company_id' => 'nullable|exists:companies,id',
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        /** @var User $admin */
        $admin = Auth::user();

        $lead = $leadService->createGlobalLead(
            data: $validated,
            admin: $admin,
            companyId: $validated['company_id'] ?? null,
            userId: $validated['assigned_user_id'] ?? null,
            notes: $validated['notes'] ?? null
        );

        $msg = "Global Lead {$lead->lead_code} created successfully!";
        if ($lead->company) {
            $msg .= " Assigned to {$lead->company->name}.";
        }

        return redirect()->route('admin.leads.show', $lead->id)->with('success', $msg);
    }

    /**
     * AJAX endpoint to check duplicates.
     */
    public function checkDuplicates(Request $request, GlobalLeadManagementService $leadService): JsonResponse
    {
        $duplicates = $leadService->checkDuplicates($request->all());
        return response()->json([
            'has_duplicates' => count($duplicates) > 0,
            'count' => count($duplicates),
            'duplicates' => $duplicates,
        ]);
    }

    /**
     * Show detailed lead profile, assignment timeline, and activities.
     */
    public function show(int $id): View
    {
        $lead = Lead::withoutGlobalScopes()
            ->with([
                'company',
                'assignedAgent',
                'assignedBy',
                'pipelineStage',
                'assignmentHistories.fromCompany',
                'assignmentHistories.toCompany',
                'assignmentHistories.fromUser',
                'assignmentHistories.toUser',
                'assignmentHistories.assignedBy',
                'activities.user',
            ])
            ->findOrFail($id);

        $companies = Company::where('is_active', true)
            ->with(['users' => function ($q) {
                $q->where('is_active', true)->select('id', 'company_id', 'name', 'designation');
            }])
            ->orderBy('name')
            ->get();

        return view('admin.leads.show', compact('lead', 'companies'));
    }

    /**
     * Assign lead to an agency (Level 1 Assignment).
     */
    public function assign(Request $request, int $id, GlobalLeadManagementService $leadService): RedirectResponse
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'assigned_user_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $lead = Lead::withoutGlobalScopes()->findOrFail($id);
        $company = Company::findOrFail($validated['company_id']);
        $employee = !empty($validated['assigned_user_id']) ? User::withoutGlobalScopes()->findOrFail($validated['assigned_user_id']) : null;

        /** @var User $admin */
        $admin = Auth::user();

        $leadService->assignToAgency($lead, $company, $employee, $validated['notes'] ?? null, $admin);

        return back()->with('success', "Lead {$lead->lead_code} assigned to {$company->name} successfully.");
    }

    /**
     * Bulk assign selected leads to an agency.
     */
    public function bulkAssign(Request $request, GlobalLeadManagementService $leadService): RedirectResponse
    {
        $validated = $request->validate([
            'lead_ids' => 'required|array|min:1',
            'lead_ids.*' => 'integer',
            'company_id' => 'required|exists:companies,id',
            'assigned_user_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $company = Company::findOrFail($validated['company_id']);
        $employee = !empty($validated['assigned_user_id']) ? User::withoutGlobalScopes()->findOrFail($validated['assigned_user_id']) : null;

        /** @var User $admin */
        $admin = Auth::user();

        $count = $leadService->bulkAssignToAgency(
            $validated['lead_ids'],
            $company,
            $employee,
            $validated['notes'] ?? null,
            $admin
        );

        return back()->with('success', "Successfully assigned {$count} leads to {$company->name}.");
    }

    /**
     * Reassign / Transfer lead between agencies.
     */
    public function transfer(Request $request, int $id, GlobalLeadManagementService $leadService): RedirectResponse
    {
        $validated = $request->validate([
            'new_company_id' => 'required|exists:companies,id',
            'new_user_id' => 'nullable|exists:users,id',
            'reason' => 'required|string|max:500',
        ]);

        $lead = Lead::withoutGlobalScopes()->findOrFail($id);
        $newCompany = Company::findOrFail($validated['new_company_id']);
        $newEmployee = !empty($validated['new_user_id']) ? User::withoutGlobalScopes()->findOrFail($validated['new_user_id']) : null;

        /** @var User $admin */
        $admin = Auth::user();

        $leadService->reassignLead($lead, $newCompany, $newEmployee, $validated['reason'], $admin);

        return back()->with('success', "Lead {$lead->lead_code} transferred to {$newCompany->name}.");
    }

    /**
     * Unassign a lead from its agency back to the global pool.
     */
    public function unassign(Request $request, int $id, GlobalLeadManagementService $leadService): RedirectResponse
    {
        $lead = Lead::withoutGlobalScopes()->findOrFail($id);
        /** @var User $admin */
        $admin = Auth::user();

        $leadService->unassignLead($lead, $admin, $request->input('notes'));

        return back()->with('success', "Lead {$lead->lead_code} has been returned to the unassigned global pool.");
    }

    /**
     * Lead Distribution Analytics and Workload Dashboard.
     */
    public function distribution(GlobalLeadManagementService $leadService): View
    {
        $metrics = $leadService->getDistributionMetrics();
        $agencyPerformance = $leadService->getAgencyPerformanceReport();

        $unassignedLeads = Lead::withoutGlobalScopes()->whereNull('company_id')->latest()->take(10)->get();
        $recentAssignments = \App\Models\LeadAssignmentHistory::with(['lead', 'fromCompany', 'toCompany', 'assignedBy'])
            ->latest()
            ->take(15)
            ->get();

        return view('admin.leads.distribution', compact('metrics', 'agencyPerformance', 'unassignedLeads', 'recentAssignments'));
    }

    /**
     * Global Lead Assignment Audit Trail History.
     */
    public function history(Request $request): View
    {
        $query = \App\Models\LeadAssignmentHistory::with([
            'lead',
            'fromCompany',
            'toCompany',
            'fromUser',
            'toUser',
            'assignedBy',
        ])->latest();

        if ($leadCode = $request->input('lead_code')) {
            $query->whereHas('lead', function ($q) use ($leadCode) {
                $q->where('lead_code', 'like', "%{$leadCode}%");
            });
        }

        if ($companyId = $request->input('company_id')) {
            $query->where(function ($q) use ($companyId) {
                $q->where('to_company_id', $companyId)->orWhere('from_company_id', $companyId);
            });
        }

        $histories = $query->paginate(25)->withQueryString();
        $companies = Company::orderBy('name')->get();

        return view('admin.leads.history', compact('histories', 'companies'));
    }

    /**
     * Global Performance Reports.
     */
    public function reports(GlobalLeadManagementService $leadService): View
    {
        $metrics = $leadService->getDistributionMetrics();
        $agencyPerformance = $leadService->getAgencyPerformanceReport();

        return view('admin.reports.index', compact('metrics', 'agencyPerformance'));
    }

    /**
     * Export all Leads to CSV.
     */
    public function exportLeadsCsv(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="propertcruise-leads-' . date('Y-m-d') . '.csv"',
        ];

        return new StreamedResponse(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Lead Code',
                'Customer Name',
                'Phone',
                'WhatsApp',
                'Email',
                'Purpose',
                'Preferred City',
                'Preferred Society',
                'Property Type',
                'Budget (PKR)',
                'Assigned Agency',
                'Assigned Agent',
                'Status',
                'Priority',
                'Source',
                'Created Date',
            ]);

            Lead::withoutGlobalScopes()
                ->with(['company', 'assignedAgent'])
                ->chunk(100, function ($leads) use ($handle) {
                    foreach ($leads as $lead) {
                        fputcsv($handle, [
                            $lead->lead_code,
                            $lead->customer_name,
                            $lead->phone,
                            $lead->whatsapp,
                            $lead->email,
                            $lead->purpose,
                            $lead->preferred_city,
                            $lead->preferred_society,
                            $lead->preferred_property_type,
                            $lead->budget,
                            $lead->company?->name ?? 'Unassigned',
                            $lead->assignedAgent?->name ?? 'None',
                            $lead->status?->value ?? (string)$lead->status,
                            $lead->priority,
                            $lead->source,
                            $lead->created_at?->format('Y-m-d H:i'),
                        ]);
                    }
                });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export Agency Performance to CSV.
     */
    public function exportPerformanceCsv(GlobalLeadManagementService $leadService): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="propertcruise-agency-performance-' . date('Y-m-d') . '.csv"',
        ];

        return new StreamedResponse(function () use ($leadService) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Agency Code',
                'Agency Name',
                'City',
                'Status',
                'Staff Count',
                'Leads Received',
                'Leads Contacted',
                'Site Visits',
                'Deals Won',
                'Leads Lost',
                'Conversion Rate (%)',
            ]);

            $report = $leadService->getAgencyPerformanceReport();
            foreach ($report as $row) {
                fputcsv($handle, [
                    $row['agency_code'],
                    $row['name'],
                    $row['city'],
                    $row['status'],
                    $row['total_users'],
                    $row['leads_received'],
                    $row['leads_contacted'],
                    $row['site_visits'],
                    $row['deals_won'],
                    $row['leads_lost'],
                    $row['conversion_rate'],
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}

