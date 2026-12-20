<?php

namespace App\Services\Tenancy;

use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\CompanyDomain;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    /**
     * Atomically provision a new B2B tenant workspace.
     */
    public function provision(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // 1. Create Company
            $slug = Str::slug($data['company_name']);
            // Ensure unique slug
            $existing = Company::where('slug', $slug)->exists();
            if ($existing) {
                $slug .= '-' . mt_rand(100, 999);
            }

            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => $slug,
                'email' => $data['company_email'] ?? $data['owner_email'],
                'phone' => $data['phone'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? null,
                'city' => $data['city'] ?? 'Lahore',
                'is_active' => true,
                'is_verified' => false,
                'status' => 'active',
            ]);

            // 2. Setup Subdomain / Domain
            $baseDomain = config('app.base_domain', 'propertycruise.com');
            CompanyDomain::create([
                'company_id' => $company->id,
                'domain' => "{$slug}.{$baseDomain}",
                'is_primary' => true,
                'is_verified' => true,
            ]);

            // 3. Setup Subscription & Package
            $package = null;
            if (!empty($data['package_id'])) {
                $package = Package::find($data['package_id']);
            }
            if (!$package) {
                $package = Package::where('tier', PackageTier::BASIC)->first()
                    ?? Package::first();
            }

            $trialDays = config('tenancy.trial_days', 14);
            $subscription = Subscription::create([
                'company_id' => $company->id,
                'package_id' => $package ? $package->id : 1,
                'status' => SubscriptionStatus::TRIAL,
                'billing_interval' => 'monthly',
                'amount' => $package ? $package->monthly_price : 0,
                'currency' => 'PKR',
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays($trialDays),
                'ends_at' => now()->addDays($trialDays),
            ]);

            // 4. Create Company Owner User
            $owner = User::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make($data['owner_password']),
                'phone' => $data['phone'] ?? null,
                'designation' => 'Principal / Agency Owner',
                'department' => 'Executive',
                'is_active' => true,
            ]);

            // 5. Assign Company Owner Role
            $ownerRole = Role::firstOrCreate(
                ['slug' => UserRole::COMPANY_OWNER->value, 'company_id' => null],
                [
                    'name' => 'Company Owner',
                    'is_system' => true,
                    'description' => 'Full administrative control over agency workspace.',
                ]
            );
            $owner->roles()->attach($ownerRole->id);

            // 6. Provision Standard CRM Pipeline Stages (Section 6 of requirements)
            $this->seedDefaultPipelineStages($company);

            // 7. Initialize Agency Settings
            $company->setSetting('default_currency', 'PKR');
            $company->setSetting('default_area_unit', 'marla');
            $company->setSetting('timezone', 'Asia/Karachi');
            $company->setSetting('lead_response_sla_hours', '2');

            // 8. Log Audit
            AuditLogger::log(
                event: 'tenant_provisioned',
                auditableType: Company::class,
                auditableId: $company->id,
                newValues: ['company' => $company->toArray(), 'owner_id' => $owner->id],
                description: "Tenant workspace '{$company->name}' was provisioned successfully."
            );

            return [
                'company' => $company,
                'owner' => $owner,
                'subscription' => $subscription,
                'workspace_url' => "http://{$slug}.{$baseDomain}",
            ];
        });
    }

    /**
     * Seeds the standard real-estate pipeline stages defined in the Propert Cruise blueprint.
     */
    protected function seedDefaultPipelineStages(Company $company): void
    {
        $defaultStages = [
            ['name' => 'New Lead', 'slug' => 'new', 'color' => '#0d6efd', 'order_index' => 1, 'is_default' => true, 'sla_hours' => 2],
            ['name' => 'Assigned', 'slug' => 'assigned', 'color' => '#6f42c1', 'order_index' => 2, 'sla_hours' => 4],
            ['name' => 'Contact Attempted', 'slug' => 'contact-attempted', 'color' => '#fd7e14', 'order_index' => 3, 'sla_hours' => 6],
            ['name' => 'Contacted', 'slug' => 'contacted', 'color' => '#20c997', 'order_index' => 4, 'sla_hours' => 12],
            ['name' => 'Interested', 'slug' => 'interested', 'color' => '#198754', 'order_index' => 5],
            ['name' => 'Follow-up Required', 'slug' => 'follow-up-required', 'color' => '#ffc107', 'order_index' => 6, 'sla_hours' => 24],
            ['name' => 'Meeting Scheduled', 'slug' => 'meeting-scheduled', 'color' => '#0dcaf0', 'order_index' => 7],
            ['name' => 'Site Visit', 'slug' => 'site-visit', 'color' => '#6610f2', 'order_index' => 8],
            ['name' => 'Negotiation', 'slug' => 'negotiation', 'color' => '#d63384', 'order_index' => 9],
            ['name' => 'Booking', 'slug' => 'booking', 'color' => '#055160', 'order_index' => 10],
            ['name' => 'Closed Won', 'slug' => 'closed-won', 'color' => '#198754', 'order_index' => 11, 'is_won' => true],
            ['name' => 'Lost', 'slug' => 'lost', 'color' => '#dc3545', 'order_index' => 12, 'is_lost' => true],
            ['name' => 'Not Interested', 'slug' => 'not-interested', 'color' => '#6c757d', 'order_index' => 13, 'is_lost' => true],
        ];

        foreach ($defaultStages as $stage) {
            PipelineStage::create(array_merge($stage, ['company_id' => $company->id]));
        }
    }
}

