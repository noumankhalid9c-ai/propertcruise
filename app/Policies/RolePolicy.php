<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    /**
     * Intercept checks for Super Admin.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('roles.view') || $user->isCompanyOwner();
    }

    public function view(User $user, Role $role): bool
    {
        if ($role->company_id === null) {
            return true; // Predefined global roles are readable
        }

        return $user->company_id !== null && $user->company_id === $role->company_id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('roles.create') || $user->isCompanyOwner();
    }

    public function update(User $user, Role $role): bool
    {
        if ($role->is_system || $role->company_id === null) {
            return false; // Predefined system roles cannot be modified by tenant
        }

        if (! $user->hasPermission('roles.edit') && ! $user->isCompanyOwner()) {
            return false;
        }

        return $user->company_id !== null && $user->company_id === $role->company_id;
    }

    public function delete(User $user, Role $role): bool
    {
        if ($role->is_system || $role->company_id === null) {
            return false; // System roles cannot be deleted
        }

        if ($role->users()->exists()) {
            return false; // Block deletion when users are assigned
        }

        if (! $user->hasPermission('roles.delete') && ! $user->isCompanyOwner()) {
            return false;
        }

        return $user->company_id !== null && $user->company_id === $role->company_id;
    }

    public function managePermissions(User $user, Role $role): bool
    {
        if ($role->is_system || $role->company_id === null) {
            return false;
        }

        if (! $user->hasPermission('roles.manage') && ! $user->isCompanyOwner()) {
            return false;
        }

        return $user->company_id !== null && $user->company_id === $role->company_id;
    }
}

