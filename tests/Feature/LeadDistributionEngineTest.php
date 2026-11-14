<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CRM\LeadDistributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadDistributionEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_level_1_and_level_2_lead_distribution(): void
    {
        $package = Package::create([
            'name' => 'Premium Plan',
            'tier' => PackageTier::PREMIUM,
            'slug' => 'premium',
            'monthly_price' => 35000,
            'staff_limit' => 10,
            'monthly_leads_limit' => 50,
            'listing_limit' => 100,
            'storage_mb' => 5120,
        ]);

        $company = Company::create([
            'name' => 'Bahria Premier Realtors',
            'slug' => 'bahria-premier',
            'email' => 'info@bahriapremier.pk',
            'city' => 'Lahore',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $company->id,
            'package_id' => $package->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $agentRole = Role::create([
            'slug' => UserRole::AGENT->value,
            'name' => 'Sales Agent',
            'is_system' => true,
        ]);

        // Create Agent A (already has 3 active leads)
        $agentA = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Agent A',
            'email' => 'agentA@bahriapremier.pk',
            'password' => bcrypt('Secret123'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);
        $agentA->roles()->attach($agentRole->id);

        for ($i = 0; $i < 3; $i++) {
            Lead::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'assigned_user_id' => $agentA->id,
                'customer_name' => "Client A{$i}",
                'phone' => "+9230011122{$i}",
                'status' => 'contacted',
            ]);
        }

        // Create Agent B (has 0 active leads)
        $agentB = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Agent B',
            'email' => 'agentB@bahriapremier.pk',
            'password' => bcrypt('Secret123'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);
        $agentB->roles()->attach($agentRole->id);

        // Inbound marketplace lead
        $newLead = Lead::withoutGlobalScopes()->create([
            'customer_name' => 'Dr. Kamran',
            'phone' => '+923009998877',
            'email' => 'kamran@example.com',
            'preferred_location' => 'Bahria Town Sector C',
            'budget_max' => 25000000,
            'status' => 'new',
        ]);

        $distributionService = app(LeadDistributionService::class);

        // Execute Level 1 & Level 2 Allocation
        $allocatedCompany = $distributionService->allocateToCompany($newLead);

        $this->assertNotNull($allocatedCompany);
        $this->assertEquals($company->id, $allocatedCompany->id);

        $newLead->refresh();

        // Level 1 assertion
        $this->assertEquals($company->id, $newLead->company_id);
        $this->assertNotNull($newLead->sla_expires_at);

        // Level 2 assertion: workload-based distribution should assign to Agent B (lowest leads)
        $this->assertEquals($agentB->id, $newLead->assigned_user_id);
        $this->assertEquals(\App\Enums\LeadStatus::ASSIGNED, $newLead->status);
    }
}
