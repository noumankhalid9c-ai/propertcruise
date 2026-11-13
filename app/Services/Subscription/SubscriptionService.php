<?php

namespace App\Services\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\Company;
use App\Models\Package;
use App\Models\Subscription;
use App\Services\Audit\AuditLogger;

class SubscriptionService
{
    /**
     * Change or upgrade a company's package.
     */
    public function upgradePackage(Company $company, Package $newPackage, string $billingInterval = 'monthly'): Subscription
    {
        $currentSub = $company->activeSubscription;

        if ($currentSub) {
            $currentSub->update(['status' => SubscriptionStatus::CANCELLED, 'cancelled_at' => now()]);
        }

        $price = match($billingInterval) {
            'quarterly' => $newPackage->quarterly_price,
            'annual' => $newPackage->annual_price,
            default => $newPackage->monthly_price,
        };

        $durationMonths = match($billingInterval) {
            'quarterly' => 3,
            'annual' => 12,
            default => 1,
        };

        $subscription = Subscription::create([
            'company_id' => $company->id,
            'package_id' => $newPackage->id,
            'status' => SubscriptionStatus::ACTIVE,
            'billing_interval' => $billingInterval,
            'amount' => $price,
            'currency' => $newPackage->currency,
            'starts_at' => now(),
            'ends_at' => now()->addMonths($durationMonths),
        ]);

        AuditLogger::log(
            event: 'package_upgraded',
            auditableType: Subscription::class,
            auditableId: $subscription->id,
            newValues: ['package' => $newPackage->name, 'interval' => $billingInterval, 'amount' => $price],
            description: "Company {$company->name} upgraded to {$newPackage->name}."
        );

        return $subscription;
    }

    /**
     * Suspend a company workspace due to payment default or admin review.
     */
    public function suspendCompany(Company $company, string $reason = 'Payment overdue'): void
    {
        $company->update(['status' => 'suspended']);

        if ($company->activeSubscription) {
            $company->activeSubscription->update(['status' => SubscriptionStatus::SUSPENDED, 'notes' => $reason]);
        }

        AuditLogger::log(
            event: 'tenant_suspended',
            auditableType: Company::class,
            auditableId: $company->id,
            newValues: ['reason' => $reason],
            description: "Tenant workspace {$company->name} suspended. Reason: {$reason}"
        );
    }

    /**
     * Reactivate a suspended company.
     */
    public function reactivateCompany(Company $company): void
    {
        $company->update(['status' => 'active', 'is_active' => true]);

        if ($company->activeSubscription) {
            $company->activeSubscription->update(['status' => SubscriptionStatus::ACTIVE]);
        }

        AuditLogger::log(
            event: 'tenant_reactivated',
            auditableType: Company::class,
            auditableId: $company->id,
            description: "Tenant workspace {$company->name} reactivated."
        );
    }
}

