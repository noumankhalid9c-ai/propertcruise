<?php

namespace App\Models;

use App\Enums\PackageTier;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'tier',
        'slug',
        'description',
        'monthly_price',
        'quarterly_price',
        'annual_price',
        'currency',
        'staff_limit',
        'monthly_leads_limit',
        'listing_limit',
        'storage_mb',
        'branches_limit',
        'has_advanced_crm',
        'has_automated_lead_assignment',
        'has_whatsapp_integration',
        'has_white_label',
        'has_custom_domain',
        'has_payroll_and_attendance',
        'has_commission_engine',
        'has_social_scheduling',
        'has_ai_assistant',
        'is_public',
        'is_active',
        'custom_metadata',
    ];

    protected $casts = [
        'tier' => PackageTier::class,
        'monthly_price' => 'decimal:2',
        'quarterly_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
        'staff_limit' => 'integer',
        'monthly_leads_limit' => 'integer',
        'listing_limit' => 'integer',
        'storage_mb' => 'integer',
        'branches_limit' => 'integer',
        'has_advanced_crm' => 'boolean',
        'has_automated_lead_assignment' => 'boolean',
        'has_whatsapp_integration' => 'boolean',
        'has_white_label' => 'boolean',
        'has_custom_domain' => 'boolean',
        'has_payroll_and_attendance' => 'boolean',
        'has_commission_engine' => 'boolean',
        'has_social_scheduling' => 'boolean',
        'has_ai_assistant' => 'boolean',
        'is_public' => 'boolean',
        'is_active' => 'boolean',
        'custom_metadata' => 'array',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}

