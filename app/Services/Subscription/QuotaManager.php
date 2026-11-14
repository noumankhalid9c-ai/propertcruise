<?php

namespace App\Services\Subscription;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\Property;
use App\Models\SubscriptionUsage;
use App\Models\User;

class QuotaManager
{
    /**
     * Verify if the company can add another staff member according to their package limit.
     */
    public function canAddStaff(Company $company, bool $throw = true): bool
    {
        $package = $company->activeSubscription?->package;
        if (!$package) {
            return false;
        }

        $currentStaffCount = User::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->count();

        if ($package->staff_limit > 0 && $currentStaffCount >= $package->staff_limit) {
            if ($throw) {
                throw new QuotaExceededException('staff members', $package->staff_limit);
            }
            return false;
        }

        return true;
    }

    /**
     * Verify if the company can create another listing.
     */
    public function canCreateListing(Company $company, bool $throw = true): bool
    {
        $package = $company->activeSubscription?->package;
        if (!$package) {
            return false;
        }

        $currentListings = Property::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->count();

        if ($package->listing_limit > 0 && $currentListings >= $package->listing_limit) {
            if ($throw) {
                throw new QuotaExceededException('active listings', $package->listing_limit);
            }
            return false;
        }

        return true;
    }

    /**
     * Verify if company has monthly lead quota remaining.
     */
    public function canReceiveLead(Company $company, bool $throw = true): bool
    {
        $subscription = $company->activeSubscription;
        $package = $subscription?->package;
        if (!$package) {
            return false;
        }

        $startOfMonth = now()->startOfMonth()->toDateString();
        $usage = SubscriptionUsage::where('company_id', $company->id)
            ->where('subscription_id', $subscription->id)
            ->where('metric_key', 'monthly_leads')
            ->whereDate('period_start', $startOfMonth)
            ->first();

        $currentValue = $usage ? $usage->current_value : 0;

        if ($package->monthly_leads_limit > 0 && $currentValue >= $package->monthly_leads_limit) {
            if ($throw) {
                throw new QuotaExceededException('monthly allocated leads', $package->monthly_leads_limit);
            }
            return false;
        }

        return true;
    }

    /**
     * Increment usage metric.
     */
    public function recordLeadAllocated(Company $company): void
    {
        $subscription = $company->activeSubscription;
        if (!$subscription) return;

        $startOfMonth = now()->startOfMonth()->toDateString();
        $usage = SubscriptionUsage::where('company_id', $company->id)
            ->where('subscription_id', $subscription->id)
            ->where('metric_key', 'monthly_leads')
            ->whereDate('period_start', $startOfMonth)
            ->first();

        if ($usage) {
            $usage->increment('current_value');
        } else {
            SubscriptionUsage::create([
                'company_id' => $company->id,
                'subscription_id' => $subscription->id,
                'metric_key' => 'monthly_leads',
                'period_start' => $startOfMonth,
                'period_end' => now()->endOfMonth()->toDateString(),
                'current_value' => 1,
            ]);
        }
    }

    /**
     * Check if a feature is enabled on the company's subscription plan.
     */
    public function hasFeature(Company $company, string $featureKey): bool
    {
        $package = $company->activeSubscription?->package;
        if (!$package) {
            return false;
        }

        return match($featureKey) {
            'advanced_crm' => $package->has_advanced_crm,
            'automated_leads' => $package->has_automated_lead_assignment,
            'whatsapp' => $package->has_whatsapp_integration,
            'white_label' => $package->has_white_label,
            'custom_domain' => $package->has_custom_domain,
            'payroll' => $package->has_payroll_and_attendance,
            'commissions' => $package->has_commission_engine,
            'social_scheduling' => $package->has_social_scheduling,
            'ai_assistant' => $package->has_ai_assistant,
            default => false,
        };
    }
}

