<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Scopes\TenantScope;
use App\Services\Tenancy\TenantContext;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, Auditable;

    protected $fillable = [
        'company_id',
        'user_type',
        'name',
        'email',
        'password',
        'phone',
        'whatsapp',
        'employee_id',
        'designation',
        'department',
        'manager_id',
        'joining_date',
        'is_active',
        'avatar_url',
        'bio',
        'two_factor_enabled',
        'two_factor_secret',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected $casts = [
        'user_type' => UserType::class,
        'email_verified_at' => 'datetime',
        'joining_date' => 'date',
        'is_active' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'password' => 'hashed',
    ];

    protected static function boot(): void
    {
        parent::boot();

        // Apply tenant scoping for tenant-specific user queries
        static::addGlobalScope(new TenantScope);

        static::creating(function ($user) {
            $context = app(TenantContext::class);
            if ($context->check() && empty($user->company_id) && $user->user_type === UserType::TENANT_STAFF) {
                $user->company_id = $context->getId();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')->withTimestamps();
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_user_id');
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(UserFavourite::class);
    }

    public function favouriteProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'user_favourites')->withTimestamps();
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    public function hasRole(string|UserRole $role): bool
    {
        $roleSlug = $role instanceof UserRole ? $role->value : $role;
        return $this->roles->contains('slug', $roleSlug);
    }

    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }
        return false;
    }

    public function assignRole(string|UserRole|Role $role): void
    {
        if (is_string($role) || $role instanceof UserRole) {
            $slug = $role instanceof UserRole ? $role->value : $role;
            $role = Role::where('slug', $slug)->firstOrFail();
        }

        $this->roles()->syncWithoutDetaching([$role->id]);
    }

    public function isSuperAdmin(): bool
    {
        return $this->user_type === UserType::PLATFORM && $this->hasRole(UserRole::SUPER_ADMIN);
    }

    public function isCompanyOwner(): bool
    {
        return $this->hasRole(UserRole::COMPANY_OWNER);
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()->whereHas('permissions', function ($query) use ($permissionSlug) {
            $query->where('slug', $permissionSlug);
        })->exists();
    }
}
