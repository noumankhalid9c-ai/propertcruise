<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Commission;
use App\Models\CommissionRule;
use App\Models\Company;
use App\Models\Deal;
use App\Models\Package;
use App\Models\Property;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Operations\CommissionCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommissionRulesAndCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $owner;
    protected User $manager;
    protected User $agent;
    protected Deal $deal;

    protected function setUp(): void
    {
        parent::setUp();

        $package = Package::create([
            'name' => 'Growth',
            'slug' => 'growth',
            'tier' => PackageTier::PREMIUM,
            'monthly_price' => 25000,
            'annual_price' => 250000,
            'listing_limit' => 50,
            'staff_limit' => 10,
            'featured_listing_limit' => 5,
        ]);

        $this->company = Company::create([
            'name' => 'Al-Haram Real Estate',
            'slug' => 'al-haram',
            'agency_code' => 'PC-099',
            'email' => 'info@alharam.pk',
            'is_active' => true,
        ]);

        Subscription::create([
            'company_id' => $this->company->id,
            'package_id' => $package->id,
            'status' => SubscriptionStatus::ACTIVE,
            'billing_interval' => 'monthly',
            'amount' => 25000,
            'currency' => 'PKR',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->owner = User::create([
            'company_id' => $this->company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Sheikh Haroon',
            'email' => 'haroon@alharam.pk',
            'password' => bcrypt('password'),
            'designation' => 'Principal Broker',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->manager = User::create([
            'company_id' => $this->company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Kamran Sales Manager',
            'email' => 'kamran@alharam.pk',
            'password' => bcrypt('password'),
            'designation' => 'Sales Manager',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->agent = User::create([
            'company_id' => $this->company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => 'Zubair Agent',
            'email' => 'zubair@alharam.pk',
            'password' => bcrypt('password'),
            'manager_id' => $this->manager->id,
            'designation' => 'Senior Property Consultant',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->deal = Deal::create([
            'company_id' => $this->company->id,
            'agent_id' => $this->agent->id,
            'title' => 'Sale of 1 Kanal Luxury House DHA Phase 6',
            'deal_code' => 'DL-2026-TEST',
            'deal_value' => 20000000.00, // 2 Crore PKR deal
            'booking_amount' => 2000000.00,
            'commission_pool' => 200000.00, // 1% pool = 2 Lac PKR
            'currency' => 'PKR',
            'buyer_name' => 'Chaudhry Nisar',
            'buyer_phone' => '03001234567',
            'seller_name' => 'Malik Riaz',
            'seller_phone' => '03219876543',
            'status' => 'approved',
            'closing_date' => now()->toDateString(),
        ]);
    }

    public function test_custom_commission_rules_are_evaluated_dynamically(): void
    {
        // 1. Create custom company commission rules:
        // 70% to closing agent, 10% to sales manager, 20% to agency
        CommissionRule::create([
            'company_id' => $this->company->id,
            'name' => 'Senior Agent 70% Split',
            'rule_type' => 'percentage_pool',
            'recipient_role' => 'agent',
            'percentage' => 70.0,
            'priority' => 10,
        ]);

        CommissionRule::create([
            'company_id' => $this->company->id,
            'name' => 'Manager Override 10%',
            'rule_type' => 'percentage_pool',
            'recipient_role' => 'sales_manager',
            'percentage' => 10.0,
            'priority' => 5,
        ]);

        CommissionRule::create([
            'company_id' => $this->company->id,
            'name' => 'Agency Retained 20%',
            'rule_type' => 'percentage_pool',
            'recipient_role' => 'agency',
            'percentage' => 20.0,
            'priority' => 1,
        ]);

        $service = app(CommissionCalculationService::class);
        $commissions = $service->generateForDeal($this->deal);

        $this->assertCount(3, $commissions);

        $agentComm = collect($commissions)->firstWhere('recipient_role', 'agent');
        $this->assertNotNull($agentComm);
        $this->assertEquals(140000.00, (float)$agentComm->amount); // 70% of 200,000

        $managerComm = collect($commissions)->firstWhere('recipient_role', 'sales_manager');
        $this->assertNotNull($managerComm);
        $this->assertEquals(20000.00, (float)$managerComm->amount); // 10% of 200,000
    }

    public function test_fallback_standard_split_applied_when_no_rules_configured(): void
    {
        $service = app(CommissionCalculationService::class);
        $commissions = $service->generateForDeal($this->deal);

        // Standard 60% agent / 15% manager
        $this->assertCount(2, $commissions);

        $agentComm = collect($commissions)->firstWhere('recipient_role', 'closing_agent');
        $this->assertNotNull($agentComm);
        $this->assertEquals(120000.00, (float)$agentComm->amount); // 60% of 200,000

        $mgrComm = collect($commissions)->firstWhere('recipient_role', 'sales_manager');
        $this->assertNotNull($mgrComm);
        $this->assertEquals(30000.00, (float)$mgrComm->amount); // 15% of 200,000
    }

    public function test_individual_agent_commission_statement_generation(): void
    {
        $service = app(CommissionCalculationService::class);
        $service->generateForDeal($this->deal);

        $statement = $service->getCommissionStatement($this->agent);

        $this->assertEquals($this->agent->id, $statement['user_id']);
        $this->assertGreaterThan(0, $statement['total_earned']);
        $this->assertEquals(0, $statement['total_paid']);
        $this->assertEquals($statement['total_earned'], $statement['pending_payout']);
    }

    public function test_monthly_commission_report_aggregates_agency_records(): void
    {
        $service = app(CommissionCalculationService::class);
        $service->generateForDeal($this->deal);

        $report = $service->getMonthlyCommissionReport($this->company, now()->format('Y-m'));

        $this->assertEquals($this->company->id, $report['company_id']);
        $this->assertGreaterThan(0, $report['total_commissions']);
        $this->assertGreaterThanOrEqual(1, $report['count']);
    }
}
