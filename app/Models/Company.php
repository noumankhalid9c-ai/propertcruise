<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'agency_code',
        'name',
        'registered_business_name',
        'business_registration_number',
        'slug',
        'email',
        'phone',
        'whatsapp',
        'website',
        'representative_name',
        'description',
        'address',
        'city',
        'logo_url',
        'primary_color',
        'is_active',
        'is_verified',
        'verification_status',
        'verification_notes',
        'verification_documents',
        'verified_at',
        'verified_by_user_id',
        'owner_id',
        'status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'verification_documents' => 'array',
        'verified_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Company $company) {
            if (empty($company->agency_code)) {
                $lastId = (int)(static::withTrashed()->max('id') ?? 0);
                $company->agency_code = 'PC-' . str_pad((string)($lastId + 1), 3, '0', STR_PAD_LEFT);
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function isAgencyVerified(): bool
    {
        return $this->is_verified && $this->verification_status === 'verified';
    }

    public function domains(): HasMany
    {
        return $this->hasMany(CompanyDomain::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(CompanySetting::class);
    }

    public function getSetting(string $key, $default = null)
    {
        return $this->settings()->where('key', $key)->value('value') ?? $default;
    }

    public function setSetting(string $key, $value): void
    {
        $this->settings()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::TRIAL->value, SubscriptionStatus::PAST_DUE->value])
            ->latestOfMany();
    }

    public function pipelineStages(): HasMany
    {
        return $this->hasMany(PipelineStage::class)->orderBy('order_index');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    public function platformInvoices(): HasMany
    {
        return $this->hasMany(PlatformInvoice::class);
    }

    public function leadAssignmentHistories(): HasMany
    {
        return $this->hasMany(LeadAssignmentHistory::class, 'to_company_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isSuspended(): bool
    {
        if ($this->status === 'suspended') {
            return true;
        }

        $sub = $this->activeSubscription;
        return $sub ? $sub->status === SubscriptionStatus::SUSPENDED->value : false;
    }
}
