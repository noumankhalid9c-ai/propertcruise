<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;

class Role extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'slug',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::deleting(function (Role $role) {
            if ($role->is_system) {
                throw ValidationException::withMessages([
                    'role' => ['Predefined system roles cannot be deleted.'],
                ]);
            }

            if ($role->users()->exists()) {
                throw ValidationException::withMessages([
                    'role' => ['Cannot delete role because it is currently assigned to one or more users. Reassign users first.'],
                ]);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user')->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role')->withTimestamps();
    }

    public function givePermission(Permission|string $permission): void
    {
        if (is_string($permission)) {
            $permission = Permission::where('slug', $permission)->firstOrFail();
        }

        $this->permissions()->syncWithoutDetaching([$permission->id]);
    }

    public function syncPermissions(array $permissionSlugsOrIds): void
    {
        $ids = [];
        foreach ($permissionSlugsOrIds as $item) {
            if (is_numeric($item)) {
                $ids[] = (int) $item;
            } elseif (is_string($item)) {
                $perm = Permission::where('slug', $item)->first();
                if ($perm) {
                    $ids[] = $perm->id;
                }
            }
        }
        $this->permissions()->sync($ids);
    }

    public function isGlobal(): bool
    {
        return $this->company_id === null;
    }

    public function isCustom(): bool
    {
        return $this->company_id !== null;
    }

    /**
     * Scope to roles available to a tenant: global system roles + custom tenant roles.
     */
    public function scopeAvailableToTenant(Builder $query, ?int $companyId): Builder
    {
        if (! $companyId) {
            return $query->whereNull('company_id');
        }

        return $query->where(function ($q) use ($companyId) {
            $q->whereNull('company_id')
              ->orWhere('company_id', $companyId);
        });
    }

    /**
     * Scope to strictly tenant-owned custom roles.
     */
    public function scopeTenantOnly(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }
}
