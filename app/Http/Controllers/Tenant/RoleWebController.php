<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleWebController extends Controller
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    /**
     * List all roles available to the tenant (system roles + custom roles).
     */
    public function index(Request $request)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403, 'No active company workspace identified.');

        $roles = Role::availableToTenant($tenant->id)
            ->withCount('users')
            ->with('permissions')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('tenant.roles.index', compact('roles', 'tenant'));
    }

    /**
     * Show form to create a new custom role.
     */
    public function create()
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $permissionsByModule = Permission::all()->groupBy('module');

        return view('tenant.roles.create', compact('permissionsByModule', 'tenant'));
    }

    /**
     * Store a newly created custom role.
     */
    public function store(Request $request)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,slug',
        ]);

        $slug = Str::slug($validated['name']);

        // Check uniqueness within this company
        $exists = Role::where('company_id', $tenant->id)
            ->where(function ($q) use ($slug, $validated) {
                $q->where('slug', $slug)->orWhere('name', $validated['name']);
            })->exists();

        if ($exists) {
            return back()->with('error', "A role with the name '{$validated['name']}' already exists in your company.")
                ->withInput();
        }

        $role = Role::create([
            'company_id' => $tenant->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        if (! empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        AuditLogger::log(
            event: 'custom_role_created',
            auditableType: Role::class,
            auditableId: $role->id,
            description: "Custom role '{$role->name}' created by " . Auth::user()->name
        );

        return redirect('/workspace/roles')->with('success', "Custom role '{$role->name}' created successfully.");
    }

    /**
     * Show form to edit an existing custom role.
     */
    public function edit(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $role = Role::where('company_id', $tenant->id)->with('permissions')->findOrFail($id);

        if ($role->is_system) {
            return redirect('/workspace/roles')->with('error', 'Predefined system roles cannot be modified.');
        }

        $permissionsByModule = Permission::all()->groupBy('module');
        $assignedPermissionSlugs = $role->permissions->pluck('slug')->toArray();

        return view('tenant.roles.edit', compact('role', 'permissionsByModule', 'assignedPermissionSlugs', 'tenant'));
    }

    /**
     * Update an existing custom role.
     */
    public function update(Request $request, int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $role = Role::where('company_id', $tenant->id)->findOrFail($id);

        if ($role->is_system) {
            abort(403, 'System roles are protected and cannot be edited.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,slug',
        ]);

        $slug = Str::slug($validated['name']);

        $exists = Role::where('company_id', $tenant->id)
            ->where('id', '!=', $role->id)
            ->where(function ($q) use ($slug, $validated) {
                $q->where('slug', $slug)->orWhere('name', $validated['name']);
            })->exists();

        if ($exists) {
            return back()->with('error', "Another role named '{$validated['name']}' already exists.")->withInput();
        }

        $role->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        if (isset($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        } else {
            $role->permissions()->detach();
        }

        AuditLogger::log(
            event: 'custom_role_updated',
            auditableType: Role::class,
            auditableId: $role->id,
            description: "Custom role '{$role->name}' updated by " . Auth::user()->name
        );

        return redirect('/workspace/roles')->with('success', "Role '{$role->name}' updated successfully.");
    }

    /**
     * Duplicate a role with all permissions copied.
     */
    public function duplicate(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $originalRole = Role::availableToTenant($tenant->id)->with('permissions')->findOrFail($id);

        $copyName = 'Copy of ' . $originalRole->name;
        $copySlug = Str::slug($copyName);

        // Ensure unique copy slug
        $counter = 1;
        while (Role::where('company_id', $tenant->id)->where('slug', $copySlug)->exists()) {
            $copyName = "Copy ({$counter}) of " . $originalRole->name;
            $copySlug = Str::slug($copyName);
            $counter++;
        }

        $newRole = Role::create([
            'company_id' => $tenant->id,
            'name' => $copyName,
            'slug' => $copySlug,
            'description' => "Duplicated from {$originalRole->name}. " . $originalRole->description,
            'is_system' => false,
        ]);

        $newRole->permissions()->sync($originalRole->permissions->pluck('id'));

        AuditLogger::log(
            event: 'role_duplicated',
            auditableType: Role::class,
            auditableId: $newRole->id,
            description: "Role '{$newRole->name}' duplicated from '{$originalRole->name}' by " . Auth::user()->name
        );

        return redirect("/workspace/roles/{$newRole->id}/edit")->with('success', "Role duplicated as '{$newRole->name}'. You can now customize its details and permissions.");
    }

    /**
     * Delete a custom role.
     * Blocked if role is system role or currently assigned to users.
     */
    public function destroy(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $role = Role::where('company_id', $tenant->id)->withCount('users')->findOrFail($id);

        if ($role->is_system) {
            return back()->with('error', 'Predefined system roles cannot be deleted.');
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Cannot delete role '{$role->name}' because {$role->users_count} user(s) are currently assigned to it. Please reassign those users first.");
        }

        $roleName = $role->name;
        $role->permissions()->detach();
        $role->delete();

        AuditLogger::log(
            event: 'role_deleted',
            auditableType: Role::class,
            auditableId: $id,
            description: "Custom role '{$roleName}' deleted by " . Auth::user()->name
        );

        return redirect('/workspace/roles')->with('success', "Role '{$roleName}' deleted successfully.");
    }

    /**
     * Structured permission matrix interface for a role.
     */
    public function permissions(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $role = Role::where('company_id', $tenant->id)->with('permissions')->findOrFail($id);

        if ($role->is_system) {
            return redirect('/workspace/roles')->with('error', 'Permissions on predefined system roles cannot be altered.');
        }

        $allPermissions = Permission::all();
        $modules = $allPermissions->pluck('module')->unique()->values();
        $assignedSlugs = $role->permissions->pluck('slug')->toArray();

        return view('tenant.roles.permissions', compact('role', 'allPermissions', 'modules', 'assignedSlugs', 'tenant'));
    }

    /**
     * Save permission matrix updates.
     */
    public function updatePermissions(Request $request, int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $role = Role::where('company_id', $tenant->id)->findOrFail($id);

        if ($role->is_system) {
            abort(403, 'System role permissions are immutable.');
        }

        $validated = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,slug',
        ]);

        $permissions = $validated['permissions'] ?? [];
        $role->syncPermissions($permissions);

        AuditLogger::log(
            event: 'role_permissions_updated',
            auditableType: Role::class,
            auditableId: $role->id,
            description: "Permissions updated for role '{$role->name}' by " . Auth::user()->name
        );

        return redirect('/workspace/roles')->with('success', "Permissions updated for role '{$role->name}'.");
    }

    /**
     * View users assigned to a specific role.
     */
    public function users(int $id)
    {
        $tenant = $this->tenantContext->getTenant() ?? Auth::user()->company;
        abort_unless($tenant, 403);

        $role = Role::availableToTenant($tenant->id)->findOrFail($id);

        $users = User::withoutGlobalScopes()
            ->where('company_id', $tenant->id)
            ->whereHas('roles', fn ($q) => $q->where('roles.id', $role->id))
            ->paginate(15);

        return view('tenant.roles.users', compact('role', 'users', 'tenant'));
    }
}

