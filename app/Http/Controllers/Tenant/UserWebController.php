<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmployeeShift;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Subscription\QuotaManager;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserWebController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected QuotaManager $quotaManager
    ) {
    }

    protected function resolveTenant(): ?Company
    {
        $user = Auth::user();
        if ($user && ($user->isSuperAdmin() || $user->isPlatformManager())) {
            $inspectId = session('super_admin_inspecting_agency_id');
            if ($inspectId) {
                return Company::find($inspectId);
            }
            return $this->tenantContext->getTenant() ?? Company::where('is_active', true)->first() ?? Company::first();
        }

        return $this->tenantContext->getTenant() ?? $user?->company;
    }

    protected function authorizeEmployee(string ...$permissions): void
    {
        $actor = Auth::user();
        abort_unless($actor, 401);

        if ($actor->isSuperAdmin() || $actor->isCompanyOwner() || $actor->isCompanyAdmin() || $actor->hasPermission('employees.manage')) {
            return;
        }

        foreach ($permissions as $perm) {
            if ($actor->hasPermission($perm)) {
                return;
            }
        }

        abort(403, 'You do not have permission to perform this employee management action.');
    }

    protected function generateEmployeeId(int $companyId): string
    {
        $count = User::withoutGlobalScopes()
            ->withTrashed()
            ->where('company_id', $companyId)
            ->count();

        return 'EMP-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Display a listing of company users with search and filters.
     */
    public function index(Request $request)
    {
        $this->authorizeEmployee('employees.view', 'users.view', 'staff.view');

        $tenant = $this->resolveTenant();
        abort_unless($tenant, 403, 'No active company workspace identified.');

        $query = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with(['roles', 'manager', 'shift'])
            ->latest();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($department = $request->query('department')) {
            $query->where('department', $department);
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
        $this->authorizeEmployee('employees.create', 'users.create', 'staff.create');

        $tenant = $this->resolveTenant();
        abort_unless($tenant, 403);

        $roles = Role::availableToTenant($tenant->id)
            ->whereNotIn('slug', array_merge(UserRole::globalRoles(), [UserRole::B2C_USER->value]))
            ->orderBy('name')
            ->get();

        $managers = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        $shifts = EmployeeShift::where('company_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $nextEmployeeId = $this->generateEmployeeId($tenant->id);

        return view('tenant.users.create', compact('roles', 'managers', 'shifts', 'nextEmployeeId', 'tenant'));
    }

    /**
     * Store a newly created company user.
     */
    public function store(Request $request)
    {
        $this->authorizeEmployee('employees.create', 'users.create', 'staff.create');

        $tenant = $this->resolveTenant();
        abort_unless($tenant, 403);

        // Quota verification
        $this->quotaManager->canAddStaff($tenant, throw: true);

        $creationMode = $request->input('creation_mode', 'password');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'avatar' => 'nullable|image|max:4096',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'branch' => 'nullable|string|max:100',
            'team' => 'nullable|string|max:100',
            'employment_type' => 'nullable|in:full_time,part_time,contract,intern,probation',
            'base_salary' => 'nullable|numeric|min:0',
            'shift_id' => ['nullable', Rule::exists('employee_shifts', 'id')->where('company_id', $tenant->id)],
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $tenant->id)],
            'joining_date' => 'nullable|date',
            'status' => 'nullable|in:active,inactive,suspended,pending_invitation',
            'creation_mode' => 'nullable|in:password,invite',
            'password' => $creationMode === 'invite' ? 'nullable|string|min:8|confirmed' : 'required|string|min:8|confirmed',
            'role' => 'nullable|string|exists:roles,slug',
            'roles' => 'required_without:role|array|min:1',
            'roles.*' => 'string|exists:roles,slug',
        ]);

        $roleSlugs = collect($validated['roles'] ?? []);
        if (! empty($validated['role'])) {
            $roleSlugs->push($validated['role']);
        }
        $roleSlugs = $roleSlugs->filter()->unique()->values();

        // Security check: Never allow company users to assign global super admin role
        if ($roleSlugs->intersect(UserRole::globalRoles())->isNotEmpty()) {
            abort(403, 'Unauthorized attempt to assign a global administrative role.');
        }

        $avatarUrl = null;
        if ($request->hasFile('avatar')) {
            $dir = public_path('uploads/avatars');
            if (! file_exists($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file = $request->file('avatar');
            $filename = 'emp_' . $tenant->id . '_' . Str::random(12) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $avatarUrl = '/uploads/avatars/' . $filename;
        }

        $isInvite = $creationMode === 'invite';
        $invitationToken = $isInvite ? Str::random(64) : null;
        $status = $isInvite ? 'pending_invitation' : ($validated['status'] ?? 'active');
        $rawPassword = $isInvite && empty($validated['password'])
            ? Str::random(32)
            : $validated['password'];

        $canSetSalary = Auth::user()->isCompanyAdmin() || Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('payroll.manage') || Auth::user()->hasPermission('employees.manage');

        $user = User::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'user_type' => UserType::TENANT_STAFF,
            'employee_id' => $this->generateEmployeeId($tenant->id),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($rawPassword),
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'avatar_url' => $avatarUrl,
            'designation' => $validated['designation'] ?? null,
            'department' => $validated['department'] ?? null,
            'branch' => $validated['branch'] ?? null,
            'team' => $validated['team'] ?? null,
            'employment_type' => $validated['employment_type'] ?? 'full_time',
            'base_salary' => $canSetSalary ? ($validated['base_salary'] ?? null) : null,
            'shift_id' => $validated['shift_id'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'joining_date' => $validated['joining_date'] ?? now()->toDateString(),
            'is_active' => $status === 'active' || $status === 'pending_invitation',
            'status' => $status,
            'invitation_token' => $invitationToken,
            'invited_at' => $isInvite ? now() : null,
            'password_set_at' => $isInvite ? null : now(),
        ]);

        $roles = Role::availableToTenant($tenant->id)
            ->whereIn('slug', $roleSlugs->all())
            ->get();

        abort_if($roles->isEmpty(), 422, 'At least one valid company role must be selected.');

        $user->roles()->sync($roles->pluck('id')->all());
        $roleNames = $roles->pluck('name')->implode(', ');

        if ($isInvite && $invitationToken) {
            $inviteUrl = url("/workspace/invitation/{$invitationToken}");
            try {
                Mail::raw(
                    "Hello {$user->name},\n\nYou have been invited to join {$tenant->name} on Property Cruise.\nSet your password here: {$inviteUrl}\n",
                    fn ($msg) => $msg->to($user->email)->subject("Invitation to {$tenant->name} — Property Cruise")
                );
            } catch (\Throwable) {
                // Mail transport optional in local/dev environments; invitation token remains stored
            }
        }

        AuditLogger::log(
            event: 'staff_created',
            auditableType: User::class,
            auditableId: $user->id,
            description: "New employee {$user->name} ({$user->employee_id}, {$user->email}) added to workspace with roles '{$roleNames}'."
        );

        return redirect('/workspace/users')->with('success', "Employee '{$user->name}' ({$user->employee_id}) added successfully.");
    }

    /**
     * Display the specified user's details.
     */
    public function show(int $id)
    {
        $tenant = $this->resolveTenant();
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
        $this->authorizeEmployee('employees.edit', 'users.edit', 'staff.edit');

        $tenant = $this->resolveTenant();
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->with('roles')
            ->findOrFail($id);

        $roles = Role::availableToTenant($tenant->id)
            ->whereNotIn('slug', array_merge(UserRole::globalRoles(), [UserRole::B2C_USER->value]))
            ->orderBy('name')
            ->get();

        $managers = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->where('id', '!=', $user->id)
            ->get();

        $shifts = EmployeeShift::where('company_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('tenant.users.edit', compact('user', 'roles', 'managers', 'shifts', 'tenant'));
    }

    /**
     * Update user details.
     */
    public function update(Request $request, int $id)
    {
        $this->authorizeEmployee('employees.edit', 'users.edit', 'staff.edit');

        $tenant = $this->resolveTenant();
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
            'team' => 'nullable|string|max:100',
            'employment_type' => 'nullable|in:full_time,part_time,contract,intern,probation',
            'base_salary' => 'nullable|numeric|min:0',
            'shift_id' => ['nullable', Rule::exists('employee_shifts', 'id')->where('company_id', $tenant->id)],
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $tenant->id)],
            'joining_date' => 'nullable|date',
            'role' => 'nullable|string|exists:roles,slug',
            'roles' => 'nullable|array',
            'roles.*' => 'string|exists:roles,slug',
        ]);

        $roleSlugs = collect($validated['roles'] ?? []);
        if (! empty($validated['role'])) {
            $roleSlugs->push($validated['role']);
        }
        $roleSlugs = $roleSlugs->filter()->unique()->values();

        if ($roleSlugs->isNotEmpty()) {
            if ($roleSlugs->intersect(UserRole::globalRoles())->isNotEmpty()) {
                abort(403, 'Unauthorized attempt to assign a global administrative role.');
            }

            $roleIds = Role::availableToTenant($tenant->id)
                ->whereIn('slug', $roleSlugs->all())
                ->pluck('id')
                ->all();

            if (! empty($roleIds)) {
                $user->roles()->sync($roleIds);
            }
        }

        $canSetSalary = Auth::user()->isCompanyAdmin() || Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('payroll.manage') || Auth::user()->hasPermission('employees.manage');

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'department' => $validated['department'] ?? null,
            'branch' => $validated['branch'] ?? null,
            'team' => $validated['team'] ?? $user->team,
            'employment_type' => $validated['employment_type'] ?? $user->employment_type,
            'shift_id' => array_key_exists('shift_id', $validated) ? $validated['shift_id'] : $user->shift_id,
            'manager_id' => $validated['manager_id'] ?? null,
            'joining_date' => $validated['joining_date'] ?? $user->joining_date,
        ];

        if ($canSetSalary && array_key_exists('base_salary', $validated)) {
            $payload['base_salary'] = $validated['base_salary'];
        }

        $user->update($payload);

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
        $tenant = $this->resolveTenant();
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
        $tenant = $this->resolveTenant();
        abort_unless($tenant, 403);

        $user = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->findOrFail($id);

        $history = LoginHistory::where('user_id', $user->id)
            ->latest('login_at')
            ->paginate(20);

        return view('tenant.users.login-history', compact('user', 'history', 'tenant'));
    }

    /**
     * Show secure invitation password setup form.
     */
    public function acceptInvitationForm(string $token)
    {
        $user = User::withoutGlobalScopes()
            ->where('invitation_token', $token)
            ->firstOrFail();

        return view('auth.accept-invitation', compact('user', 'token'));
    }

    /**
     * Complete employee invitation by setting password securely.
     */
    public function acceptInvitation(Request $request, string $token)
    {
        $user = User::withoutGlobalScopes()
            ->where('invitation_token', $token)
            ->firstOrFail();

        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
            'invitation_token' => null,
            'password_set_at' => now(),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'status' => 'active',
            'is_active' => true,
        ]);

        Auth::login($user);

        return redirect('/workspace/attendance/check-in')->with('success', 'Password set! Please mark your attendance to begin.');
    }
}

