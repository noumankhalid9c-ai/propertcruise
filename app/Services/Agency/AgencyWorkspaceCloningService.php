<?php

namespace App\Services\Agency;

use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\CommissionRule;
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
use Illuminate\Validation\ValidationException;

class AgencyWorkspaceCloningService
{
    /**
     * Clone an existing agency's workspace configuration into a brand-new independent tenant.
     *
     * @param Company $sourceAgency The template agency to copy configuration from
     * @param array $newAgencyData New agency metadata (name, email, owner_name, owner_email, etc.)
     * @param array $copyOptions Checkboxes for elements to copy
     * @param User $admin Super Admin performing the clone
     * @return array{company: Company, owner: User, subscription: Subscription, cloned_elements: array}
     * @throws ValidationException
     */
    public function cloneAgency(Company $sourceAgency, array $newAgencyData, array $copyOptions, User $admin): array
    {
        return DB::transaction(function () use ($sourceAgency, $newAgencyData, $copyOptions, $admin) {
            // 1. Generate unique slug
            $slug = Str::slug($newAgencyData['name']);
            if (Company::where('slug', $slug)->exists()) {
                $slug .= '-' . mt_rand(100, 999);
            }

            // 2. Generate unique Agency ID (e.g. PC-002)
            $lastId = (int)(Company::withTrashed()->max('id') ?? 0);
            $agencyCode = 'PC-' . str_pad((string)($lastId + 1), 3, '0', STR_PAD_LEFT);

            // 3. Create New Independent Company Record
            $newCompany = Company::create([
                'agency_code' => $agencyCode,
                'name' => $newAgencyData['name'],
                'legal_business_name' => $newAgencyData['legal_business_name'] ?? $newAgencyData['registered_business_name'] ?? null,
                'registered_business_name' => $newAgencyData['registered_business_name'] ?? $newAgencyData['legal_business_name'] ?? null,
                'business_registration_number' => $newAgencyData['business_registration_number'] ?? null,
                'slug' => $slug,
                'email' => $newAgencyData['email'],
                'phone' => $newAgencyData['phone'] ?? null,
                'whatsapp' => $newAgencyData['whatsapp'] ?? null,
                'website' => $newAgencyData['website'] ?? null,
                'representative_name' => $newAgencyData['representative_name'] ?? $newAgencyData['contact_person'] ?? null,
                'description' => $newAgencyData['description'] ?? "Workspace cloned from {$sourceAgency->name}.",
                'address' => $newAgencyData['address'] ?? null,
                'city' => $newAgencyData['city'] ?? $sourceAgency->city ?? 'Lahore',
                'primary_color' => $newAgencyData['primary_color'] ?? $sourceAgency->primary_color ?? '#0d6efd',
                'is_active' => true,
                'is_verified' => false,
                'status' => $newAgencyData['status'] ?? 'active',
            ]);

            // 4. Create Canonical Domain
            $baseDomain = config('app.base_domain', 'propertycruise.com');
            CompanyDomain::create([
                'company_id' => $newCompany->id,
                'domain' => "{$slug}.{$baseDomain}",
                'is_primary' => true,
                'is_verified' => true,
            ]);

            // 5. Assign Subscription Package
            $packageId = $newAgencyData['package_id'] ?? null;
            $package = $packageId ? Package::find($packageId) : $sourceAgency->activeSubscription?->package;
            if (!$package) {
                $package = Package::where('tier', PackageTier::BASIC)->first() ?? Package::first();
            }

            $trialDays = config('tenancy.trial_days', 14);
            $subscription = Subscription::create([
                'company_id' => $newCompany->id,
                'package_id' => $package ? $package->id : 1,
                'status' => SubscriptionStatus::TRIAL,
                'billing_interval' => 'monthly',
                'amount' => $package ? $package->monthly_price : 0,
                'currency' => 'PKR',
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays($trialDays),
                'ends_at' => now()->addDays($trialDays),
            ]);

            // 6. Create or Assign Agency Owner
            $ownerEmail = $newAgencyData['owner_email'];
            $owner = User::withoutGlobalScopes()->where('email', $ownerEmail)->first();

            if (!$owner) {
                $owner = User::withoutGlobalScopes()->create([
                    'company_id' => $newCompany->id,
                    'user_type' => UserType::TENANT_STAFF,
                    'name' => $newAgencyData['owner_name'],
                    'email' => $ownerEmail,
                    'password' => Hash::make($newAgencyData['owner_password'] ?? 'password'),
                    'phone' => $newAgencyData['owner_phone'] ?? $newAgencyData['phone'] ?? null,
                    'designation' => 'Principal / Agency Owner',
                    'department' => 'Executive',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
            } else {
                $owner->update([
                    'company_id' => $newCompany->id,
                    'user_type' => UserType::TENANT_STAFF,
                ]);
            }

            $newCompany->update(['owner_id' => $owner->id]);

            // Assign Company Owner Role
            $ownerRole = Role::firstOrCreate(
                ['slug' => UserRole::COMPANY_OWNER->value, 'company_id' => null],
                [
                    'name' => 'Company Owner',
                    'is_system' => true,
                    'description' => 'Full administrative control over agency workspace.',
                ]
            );
            $owner->roles()->syncWithoutDetaching([$ownerRole->id]);

            $clonedElements = [];

            // 7. CLONING OPTION: CRM Pipeline Stages & SLA Settings
            if (!empty($copyOptions['pipeline_stages'])) {
                $sourceStages = PipelineStage::where('company_id', $sourceAgency->id)->orderBy('order_index')->get();
                if ($sourceStages->isNotEmpty()) {
                    foreach ($sourceStages as $srcStage) {
                        PipelineStage::create([
                            'company_id' => $newCompany->id,
                            'name' => $srcStage->name,
                            'slug' => $srcStage->slug,
                            'color' => $srcStage->color,
                            'order_index' => $srcStage->order_index,
                            'is_won' => $srcStage->is_won,
                            'is_lost' => $srcStage->is_lost,
                            'is_default' => $srcStage->is_default,
                            'sla_hours' => $srcStage->sla_hours,
                        ]);
                    }
                    $clonedElements[] = "CRM Pipeline Stages ({$sourceStages->count()} stages with SLAs)";
                } else {
                    $this->seedDefaultStages($newCompany);
                    $clonedElements[] = "Standard CRM Pipeline Stages (13 stages)";
                }
            } else {
                $this->seedDefaultStages($newCompany);
                $clonedElements[] = "Standard CRM Pipeline Stages (13 stages)";
            }

            // 8. CLONING OPTION: Custom Roles and Permission Templates
            if (!empty($copyOptions['custom_roles'])) {
                $customRoles = Role::where('company_id', $sourceAgency->id)->with('permissions')->get();
                foreach ($customRoles as $srcRole) {
                    $clonedRole = Role::create([
                        'company_id' => $newCompany->id,
                        'name' => $srcRole->name,
                        'slug' => Str::slug($srcRole->name) . '-' . strtolower(Str::random(4)),
                        'description' => $srcRole->description,
                        'is_system' => false,
                    ]);
                    $clonedRole->permissions()->sync($srcRole->permissions->pluck('id'));
                }
                if ($customRoles->isNotEmpty()) {
                    $clonedElements[] = "Custom Roles ({$customRoles->count()} roles)";
                }
            }

            // 9. CLONING OPTION: Configurable Commission Rules
            if (!empty($copyOptions['commission_rules'])) {
                $sourceRules = CommissionRule::where('company_id', $sourceAgency->id)->get();
                foreach ($sourceRules as $srcRule) {
                    CommissionRule::create([
                        'company_id' => $newCompany->id,
                        'name' => $srcRule->name,
                        'rule_type' => $srcRule->rule_type,
                        'recipient_role' => $srcRule->recipient_role,
                        'percentage' => $srcRule->percentage,
                        'fixed_amount' => $srcRule->fixed_amount,
                        'property_type' => $srcRule->property_type,
                        'min_deal_value' => $srcRule->min_deal_value,
                        'max_deal_value' => $srcRule->max_deal_value,
                        'is_active' => $srcRule->is_active,
                        'priority' => $srcRule->priority,
                        'notes' => $srcRule->notes,
                    ]);
                }
                if ($sourceRules->isNotEmpty()) {
                    $clonedElements[] = "Commission Rules ({$sourceRules->count()} rules)";
                }
            }

            // 10. CLONING OPTION: Workspace Settings, Currency & Measurement Units
            if (!empty($copyOptions['workspace_settings'])) {
                $sourceSettings = $sourceAgency->settings()->get();
                foreach ($sourceSettings as $setting) {
                    $newCompany->setSetting($setting->key, $setting->value);
                }
                if ($sourceSettings->isNotEmpty()) {
                    $clonedElements[] = "Workspace Settings ({$sourceSettings->count()} configuration keys)";
                }
            } else {
                // Default settings
                $newCompany->setSetting('default_currency', $newAgencyData['currency'] ?? 'PKR');
                $newCompany->setSetting('default_area_unit', $newAgencyData['measurement_unit'] ?? 'marla');
                $newCompany->setSetting('timezone', 'Asia/Karachi');
                $newCompany->setSetting('lead_response_sla_hours', '2');
                $newCompany->setSetting('departments', json_encode(['Sales', 'Operations', 'Accounts', 'Marketing']));
                $newCompany->setSetting('branches', json_encode(['Head Office (Lahore)']));
            }

            // 11. Audit Logging
            AuditLogger::log(
                event: 'agency_workspace_cloned',
                auditableType: Company::class,
                auditableId: $newCompany->id,
                newValues: [
                    'source_agency_id' => $sourceAgency->id,
                    'source_agency_name' => $sourceAgency->name,
                    'cloned_agency_id' => $newCompany->id,
                    'cloned_agency_code' => $newCompany->agency_code,
                    'cloned_elements' => $clonedElements,
                ],
                description: "Agency '{$newCompany->name}' ({$newCompany->agency_code}) cloned from '{$sourceAgency->name}' by {$admin->name}."
            );

            return [
                'company' => $newCompany,
                'owner' => $owner,
                'subscription' => $subscription,
                'cloned_elements' => $clonedElements,
            ];
        });
    }

    protected function seedDefaultStages(Company $company): void
    {
        $stages = [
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

        foreach ($stages as $stage) {
            PipelineStage::create(array_merge($stage, ['company_id' => $company->id]));
        }
    }
}
