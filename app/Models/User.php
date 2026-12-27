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
        'phone_verified_at',
        'whatsapp',
        'employee_id',
        'designation',
        'department',
        'branch',
        'team',
        'manager_id',
        'joining_date',
        'employment_type',
        'base_salary',
        'shift_id',
        'is_active',
        'status',
        'avatar_url',
        'bio',
        'two_factor_enabled',
        'two_factor_secret',
        'invitation_token',
        'invited_at',
        'password_set_at',
        'last_login_at',
        'last_activity_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected $casts = [
        'user_type' => UserType::class,
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'invited_at' => 'datetime',
        'password_set_at' => 'datetime',
        'joining_date' => 'date',
        'base_salary' => 'decimal:2',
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

    public function shift(): BelongsTo
    {
        return $this->belongsTo(EmployeeShift::class, 'shift_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(EmployeeActivityLog::class);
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

    public function isPhoneVerified(): bool
    {
        return !is_null($this->phone_verified_at);
    }

    public function markPhoneAsVerified(): bool
    {
        return $this->update(['phone_verified_at' => now()]);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->user_type === UserType::PLATFORM && ($this->hasRole(UserRole::SUPER_ADMIN) || $this->hasRole('super_admin') || $this->roles()->count() === 0);
    }

    public function isPlatformManager(): bool
    {
        return $this->user_type === UserType::PLATFORM && ($this->hasRole('platform_manager') || $this->hasRole(UserRole::SUPER_ADMIN));
    }

    public function isSupportAdmin(): bool
    {
        return $this->user_type === UserType::PLATFORM && ($this->hasRole('support_admin') || $this->hasRole(UserRole::SUPER_ADMIN));
    }

    public function isCompanyOwner(): bool
    {
        return $this->hasRole(UserRole::COMPANY_OWNER) || $this->hasRole('company_owner');
    }

    public function isCompanyAdmin(): bool
    {
        return $this->isCompanyOwner() || $this->hasRole('company_admin');
    }

    public function isActive(): bool
    {
        return ($this->status === 'active' || $this->status === null) && $this->is_active;
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended' || (!$this->is_active && $this->status !== 'inactive');
    }

    public function isInactive(): bool
    {
        return $this->status === 'inactive' || !$this->is_active;
    }

    public function isPendingVerification(): bool
    {
        return $this->status === 'pending_verification';
    }

    public function canLogIn(): bool
    {
        if ($this->isSuspended() || $this->isInactive()) {
            return false;
        }

        if ($this->company_id && $this->company) {
            return !$this->company->isSuspended() && $this->company->is_active;
        }

        return true;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isSuspended() || $this->isInactive()) {
            return false;
        }

        return $this->roles()->whereHas('permissions', function ($query) use ($permissionSlug) {
            $query->where('slug', $permissionSlug);
        })->exists();
    }
}
