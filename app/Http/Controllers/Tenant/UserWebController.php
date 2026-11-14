<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Subscription\QuotaManager;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserWebController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected QuotaManager $quotaManager
    ) {
    }

    /**
     * Display a listing of company users with search and filters.
     */
    public function index(Request $request)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403, 'No active company workspace identified.');

        $query = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with(['roles', 'manager'])
            ->latest();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($roleSlug = $request->query('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $roleSlug));
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::availableToTenant($tenant->id)->get();

        return view('tenant.users.index', compact('users', 'roles', 'tenant'));
    }

    /**
     * Show form to add a new company employee.
     */
    public function create()
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $roles = Role::availableToTenant($tenant->id)
            ->where('slug', '!=', UserRole::SUPER_ADMIN->value)
            ->where('slug', '!=', 'platform_manager')
            ->where('slug', '!=', 'support_admin')
            ->get();

        $managers = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        return view('tenant.users.create', compact('roles', 'managers', 'tenant'));
    }

    /**
     * Store a newly created company user.
     */
    public function store(Request $request)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        // Quota verification
        $this->quotaManager->canAddStaff($tenant, throw: true);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'branch' => 'nullable|string|max:100',
            'manager_id' => 'nullable|exists:users,id',
            'joining_date' => 'nullable|date',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|exists:roles,slug',
        ]);

        // Security check: Never allow company users to assign global super admin role
        if (in_array($validated['role'], UserRole::globalRoles())) {
            abort(403, 'Unauthorized attempt to assign a global administrative role.');
        }

        $user = User::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'department' => $validated['department'] ?? null,
            'branch' => $validated['branch'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'joining_date' => $validated['joining_date'] ?? now()->toDateString(),
            'is_active' => true,
            'status' => 'active',
        ]);

        $role = Role::availableToTenant($tenant->id)
            ->where('slug', $validated['role'])
            ->firstOrFail();

        $user->roles()->attach($role->id);

        AuditLogger::log(
            event: 'staff_created',
            auditableType: User::class,
            auditableId: $user->id,
            description: "New employee {$user->name} ({$user->email}) added to workspace with role '{$role->name}'."
        );

        return redirect('/workspace/users')->with('success', "Employee '{$user->name}' added successfully.");
    }

    /**
     * Display the specified user's details.
     */
    public function show(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with(['roles.permissions', 'manager', 'directReports'])
            ->findOrFail($id);

        $loginHistory = LoginHistory::where('user_id', $user->id)
            ->latest('login_at')
            ->limit(10)
            ->get();

        return view('tenant.users.show', compact('user', 'loginHistory', 'tenant'));
    }

    /**
     * Show form to edit user.
     */
    public function edit(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with('roles')
            ->findOrFail($id);

        $roles = Role::availableToTenant($tenant->id)
            ->where('slug', '!=', UserRole::SUPER_ADMIN->value)
            ->where('slug', '!=', 'platform_manager')
            ->where('slug', '!=', 'support_admin')
            ->get();

        $managers = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('id', '!=', $user->id)
            ->get();

        return view('tenant.users.edit', compact('user', 'roles', 'managers', 'tenant'));
    }

    /**
     * Update user details.
     */
    public function update(Request $request, int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'branch' => 'nullable|string|max:100',
            'manager_id' => 'nullable|exists:users,id',
            'joining_date' => 'nullable|date',
            'role' => 'nullable|string|exists:roles,slug',
        ]);

        if (! empty($validated['role'])) {
            if (in_array($validated['role'], UserRole::globalRoles())) {
                abort(403, 'Unauthorized attempt to assign a global administrative role.');
            }

            $role = Role::availableToTenant($tenant->id)
                ->where('slug', $validated['role'])
                ->firstOrFail();

            $user->roles()->sync([$role->id]);
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'department' => $validated['department'] ?? null,
            'branch' => $validated['branch'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'joining_date' => $validated['joining_date'] ?? $user->joining_date,
        ]);

        AuditLogger::log(
            event: 'staff_updated',
            auditableType: User::class,
            auditableId: $user->id,
            description: "Staff profile {$user->name} updated by " . Auth::user()->name
        );

        return redirect("/workspace/users/{$user->id}")->with('success', 'User profile updated successfully.');
    }

    /**
     * Change user account status (active, inactive, suspended).
     */
    public function updateStatus(Request $request, int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot change your own account status.');
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive,suspended',
            'reason' => 'nullable|string|max:255',
        ]);

        $oldStatus = $user->status;
        $newStatus = $validated['status'];
        $isActive = ($newStatus === 'active');

        $user->update([
            'status' => $newStatus,
            'is_active' => $isActive,
        ]);

        AuditLogger::log(
            event: 'user_status_changed',
            auditableType: User::class,
            auditableId: $user->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            description: "Account status for {$user->name} changed from '{$oldStatus}' to '{$newStatus}' by " . Auth::user()->name . ($validated['reason'] ? " (Reason: {$validated['reason']})" : "")
        );

        return back()->with('success', "Account status updated to '{$newStatus}'.");
    }

    /**
     * View employee login history.
     */
    public function loginHistory(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        $history = LoginHistory::where('user_id', $user->id)
            ->latest('login_at')
            ->paginate(20);

        return view('tenant.users.login-history', compact('user', 'history', 'tenant'));
    }
}

