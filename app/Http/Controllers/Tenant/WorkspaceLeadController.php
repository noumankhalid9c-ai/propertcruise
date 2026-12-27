<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmployeeActivityLog;
use App\Models\Lead;
use App\Models\LeadAssignmentHistory;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceLeadController extends Controller
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    protected function resolveTenant(): Company
    {
        $user = Auth::user();
        if ($user && ($user->isSuperAdmin() || $user->isPlatformManager())) {
            $inspectId = session('super_admin_inspecting_agency_id');
            $tenant = $inspectId
                ? Company::find($inspectId)
                : ($this->tenantContext->getTenant() ?? Company::where('is_active', true)->first() ?? Company::first());
            abort_unless($tenant, 403, 'No active agency workspace.');
            return $tenant;
        }

        $tenant = $this->tenantContext->getTenant() ?? $user?->company;
        abort_unless($tenant, 403, 'No active agency workspace.');
        return $tenant;
    }

    public function index(Request $request): View
    {
        $tenant = $this->resolveTenant();

        $query = Lead::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with(['assignedAgent:id,name', 'creator:id,name'])
            ->latest();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('lead_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('preferred_society', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($agentId = $request->input('assigned_user_id')) {
            if ($agentId === 'unassigned') {
                $query->whereNull('assigned_user_id');
            } else {
                $query->where('assigned_user_id', (int) $agentId);
            }
        }

        $leads = $query->paginate(20)->withQueryString();

        $agents = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'designation']);

        $stats = [
            'total' => Lead::withoutGlobalScopes()->where('company_id', $tenant->id)->count(),
            'unassigned' => Lead::withoutGlobalScopes()->where('company_id', $tenant->id)->whereNull('assigned_user_id')->count(),
            'assigned' => Lead::withoutGlobalScopes()->where('company_id', $tenant->id)->whereNotNull('assigned_user_id')->count(),
        ];

        return view('tenant.leads.index', compact('tenant', 'leads', 'agents', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant();

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:60',
            'whatsapp' => 'nullable|string|max:60',
            'email' => 'nullable|email|max:255',
            'purpose' => 'nullable|in:buy,rent,sell,invest',
            'preferred_society' => 'nullable|string|max:255',
            'preferred_size' => 'nullable|string|max:80',
            'budget' => 'nullable|numeric|min:0',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'assigned_user_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $tenant->id)],
            'notes' => 'nullable|string|max:2000',
        ]);

        $assignedId = $validated['assigned_user_id'] ?? null;

        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'creator_user_id' => Auth::id(),
            'assigned_user_id' => $assignedId,
            'assigned_by_user_id' => $assignedId ? Auth::id() : null,
            'assigned_at' => $assignedId ? now() : null,
            'customer_name' => $validated['customer_name'],
            'phone' => $validated['phone'],
            'whatsapp' => $validated['whatsapp'] ?? $validated['phone'],
            'email' => $validated['email'] ?? null,
            'purpose' => $validated['purpose'] ?? 'buy',
            'preferred_society' => $validated['preferred_society'] ?? null,
            'preferred_size' => $validated['preferred_size'] ?? null,
            'budget' => $validated['budget'] ?? null,
            'priority' => $validated['priority'] ?? 'medium',
            'source' => 'agency_manual',
            'status' => LeadStatus::NEW,
            'assignment_status' => $assignedId ? 'assigned' : 'unassigned',
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($assignedId) {
            LeadAssignmentHistory::create([
                'lead_id' => $lead->id,
                'company_id' => $tenant->id,
                'assigned_to_user_id' => $assignedId,
                'assigned_by_user_id' => Auth::id(),
                'action' => 'assigned',
                'notes' => 'Assigned on creation inside agency workspace.',
            ]);
        }

        EmployeeActivityLog::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'user_id' => Auth::id(),
            'activity_type' => 'lead_created',
            'related_type' => Lead::class,
            'related_id' => $lead->id,
            'description' => "Created agency lead {$lead->lead_code} ({$lead->customer_name})",
            'source' => 'crm',
            'occurred_at' => now(),
        ]);

        return back()->with('success', "Lead {$lead->lead_code} created in {$tenant->name}.");
    }

    public function distribution(): View
    {
        $tenant = $this->resolveTenant();

        $leads = Lead::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with('assignedAgent:id,name')
            ->latest()
            ->paginate(25);

        $agents = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'designation', 'department']);

        return view('tenant.leads.distribution', compact('tenant', 'leads', 'agents'));
    }

    public function assign(Request $request, int $id): RedirectResponse
    {
        $tenant = $this->resolveTenant();

        $lead = Lead::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'assigned_user_id' => ['required', Rule::exists('users', 'id')->where('company_id', $tenant->id)],
            'notes' => 'nullable|string|max:500',
        ]);

        $lead->update([
            'assigned_user_id' => $validated['assigned_user_id'],
            'assigned_by_user_id' => Auth::id(),
            'assigned_at' => now(),
            'assignment_status' => 'assigned',
        ]);

        LeadAssignmentHistory::create([
            'lead_id' => $lead->id,
            'company_id' => $tenant->id,
            'assigned_to_user_id' => $validated['assigned_user_id'],
            'assigned_by_user_id' => Auth::id(),
            'action' => 'assigned',
            'notes' => $validated['notes'] ?? 'Assigned in agency distribution.',
        ]);

        return back()->with('success', "Lead {$lead->lead_code} assigned.");
    }

    public function history(): View
    {
        $tenant = $this->resolveTenant();

        $logs = LeadAssignmentHistory::query()
            ->where('company_id', $tenant->id)
            ->with(['lead:id,lead_code,customer_name', 'assignedToUser:id,name', 'assignedByUser:id,name'])
            ->latest()
            ->paginate(30);

        return view('tenant.leads.history', compact('tenant', 'logs'));
    }
}
