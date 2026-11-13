<?php

namespace App\Models;

use App\Enums\BillingInterval;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'company_id',
        'package_id',
        'status',
        'billing_interval',
        'amount',
        'currency',
        'starts_at',
        'ends_at',
        'trial_ends_at',
        'grace_ends_at',
        'cancelled_at',
        'payment_reference',
        'notes',
    ];

    protected $casts = [
        'status' => SubscriptionStatus::class,
        'billing_interval' => BillingInterval::class,
        'amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'grace_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(SubscriptionUsage::class);
    }

    public function isValid(): bool
    {
        if ($this->status === SubscriptionStatus::ACTIVE) {
            return $this->ends_at === null || $this->ends_at->isFuture();
        }

        if ($this->status === SubscriptionStatus::TRIAL) {
            return $this->trial_ends_at && $this->trial_ends_at->isFuture();
        }

        if ($this->status === SubscriptionStatus::PAST_DUE) {
            return $this->grace_ends_at && $this->grace_ends_at->isFuture();
        }

        return false;
    }
}

