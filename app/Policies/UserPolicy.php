<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\Role;
use App\Models\User;

class UserPolicy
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
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        if (! $user->hasPermission('users.view')) {
            return false;
        }

        // Company users can ONLY view users within their own tenant
        return $user->company_id !== null && $user->company_id === $model->company_id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create') || $user->isCompanyOwner();
    }

    public function update(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        if ($model->isSuperAdmin()) {
            return false;
        }

        if (! $user->hasPermission('users.edit')) {
            return false;
        }

        return $user->company_id !== null && $user->company_id === $model->company_id;
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->id === $model->id || $model->isSuperAdmin()) {
            return false;
        }

        if (! $user->hasPermission('users.delete')) {
            return false;
        }

        return $user->company_id !== null && $user->company_id === $model->company_id;
    }

    public function changeStatus(User $user, User $model): bool
    {
        if ($user->id === $model->id || $model->isSuperAdmin()) {
            return false;
        }

        if (! $user->hasPermission('users.manage') && ! $user->isCompanyOwner()) {
            return false;
        }

        return $user->company_id !== null && $user->company_id === $model->company_id;
    }

    public function assignRole(User $user, User $model, Role $role): bool
    {
        // Company users can NEVER assign global system roles
        if ($role->isGlobal() && $role->slug === 'super_admin') {
            return false;
        }

        if ($role->company_id !== null && $role->company_id !== $user->company_id) {
            return false;
        }

        if ($model->company_id !== $user->company_id) {
            return false;
        }

        return $user->hasPermission('users.assign') || $user->isCompanyOwner();
    }
}

