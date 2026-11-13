<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateStaffRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Subscription\QuotaManager;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffManagementController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected QuotaManager $quotaManager
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $staff = User::with(['roles', 'manager'])
            ->withCount('assignedLeads')
            ->latest()
            ->paginate($request->query('per_page', 20));

        return $this->success($staff);
    }

    public function store(CreateStaffRequest $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();

        // Strict Quota enforcement!
        $this->quotaManager->canAddStaff($company, throw: true);

        $validated = $request->validated();

        $user = User::create([
            'company_id' => $company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'department' => $validated['department'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'joining_date' => $validated['joining_date'] ?? now()->toDateString(),
            'is_active' => true,
        ]);

        // Assign Role
        $role = Role::where('slug', $validated['role'])
            ->where(function ($q) use ($company) {
                $q->whereNull('company_id')->orWhere('company_id', $company->id);
            })->firstOrFail();

        $user->roles()->attach($role->id);

        AuditLogger::log(
            event: 'staff_created',
            auditableType: User::class,
            auditableId: $user->id,
            newValues: ['name' => $user->name, 'email' => $user->email, 'role' => $role->name],
            description: "Staff member {$user->name} added with role {$role->name}."
        );

        return $this->success($user->load('roles'), 'Staff member created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $user = User::with(['roles', 'manager', 'directReports'])->findOrFail($id);
        return $this->success($user);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'manager_id' => 'nullable|exists:users,id',
            'is_active' => 'sometimes|boolean',
            'role' => 'sometimes|string|exists:roles,slug',
        ]);

        $user->update($validated);

        if (!empty($validated['role'])) {
            $company = $this->tenantContext->getTenant();
            $role = Role::where('slug', $validated['role'])
                ->where(function ($q) use ($company) {
                    $q->whereNull('company_id')->orWhere('company_id', $company->id);
                })->firstOrFail();

            $user->roles()->sync([$role->id]);
        }

        return $this->success($user->fresh(['roles', 'manager']), 'Staff member updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->isCompanyOwner()) {
            return $this->error('Cannot delete the primary company owner account.', 422);
        }

        $user->delete();

        return $this->success(null, 'Staff member removed from workspace.');
    }
}

