<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Analytics\ReportingService;
use App\Services\Audit\AuditLogger;
use App\Services\Lead\GlobalLeadManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedReportingAndAuditLogsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Company $agencyA;
    protected Company $agencyB;
    protected User $agentA;
    protected User $agentB;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Super Admin Role & User
        $superAdminRole = Role::firstOrCreate(
            ['slug' => UserRole::SUPER_ADMIN->value],
            ['name' => 'Super Admin', 'is_system' => true]
        );

        $this->superAdmin = User::create([
            'user_type' => UserType::PLATFORM,
            'name' => 'Platform Owner',
            'email' => 'superadmin@propertcruise.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->roles()->attach($superAdminRole);

        // 2. Package
        $package = Package::create([
            'name' => 'Enterprise Pro',
            'slug' => 'enterprise-pro',
            'tier' => PackageTier::GOLD,
            'monthly_price' => 75000,
            'annual_price' => 750000,
            'listing_limit' => 500,
            'staff_limit' => 50,
            'featured_listing_limit' => 25,
        ]);

        // 3. Agency A (Apex)
        $this->agencyA = Company::create([
            'name' => 'Apex Realty DHA',
            'slug' => 'apex-realty-dha',
            'agency_code' => 'PC-001',
            'email' => 'info@apex.pk',
            'city' => 'Lahore',
            'is_active' => true,
        ]);
        Subscription::create([
            'company_id' => $this->agencyA->id,
            'package_id' => $package->id,
            'status' => SubscriptionStatus::ACTIVE,
            'billing_interval' => 'monthly',
            'amount' => 75000,
            'currency' => 'PKR',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);
        $this->agentA = User::create([
            'company_id' => $this->agencyA->id,
            'name' => 'Hamza Consultant',
            'email' => 'hamza@apex.pk',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // 4. Agency B (Lahore Estate)
        $this->agencyB = Company::create([
            'name' => 'Lahore Estate Group',
            'slug' => 'lahore-estate-group',
            'agency_code' => 'PC-002',
            'email' => 'info@lahoreestate.pk',
            'city' => 'Lahore',
            'is_active' => true,
        ]);
        Subscription::create([
            'company_id' => $this->agencyB->id,
            'package_id' => $package->id,
            'status' => SubscriptionStatus::ACTIVE,
            'billing_interval' => 'monthly',
            'amount' => 75000,
            'currency' => 'PKR',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);
        $this->agentB = User::create([
            'company_id' => $this->agencyB->id,
            'name' => 'Tariq Agent',
            'email' => 'tariq@lahoreestate.pk',
            'password' => bcrypt('password'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_super_admin_platform_report_aggregates_agency_metrics(): void
    {
        // Create 2 leads for Agency A, 1 converted
        $lead1 = Lead::withoutGlobalScopes()->create([
            'company_id' => $this->agencyA->id,
            'lead_code' => 'PC-LD-99001',
            'customer_name' => 'Customer One',
            'phone' => '03001111111',
            'status' => LeadStatus::CLOSED_WON,
        ]);

        Lead::withoutGlobalScopes()->create([
            'company_id' => $this->agencyA->id,
            'lead_code' => 'PC-LD-99002',
            'customer_name' => 'Customer Two',
            'phone' => '03002222222',
            'status' => LeadStatus::ASSIGNED,
        ]);

        // Deal for Agency A
        Deal::create([
            'company_id' => $this->agencyA->id,
            'agent_id' => $this->agentA->id,
            'lead_id' => $lead1->id,
            'title' => 'DHA Phase 6 Plot Deal',
            'deal_code' => 'DL-99001',
            'deal_value' => 15000000.00,
            'booking_amount' => 1500000.00,
            'commission_pool' => 150000.00,
            'currency' => 'PKR',
            'buyer_name' => 'Buyer A',
            'buyer_phone' => '03001111111',
            'seller_name' => 'Seller A',
            'seller_phone' => '03211111111',
            'status' => 'completed',
            'closing_date' => now()->toDateString(),
        ]);

        $reportingService = app(ReportingService::class);
        $report = $reportingService->getSuperAdminPlatformReport('this_month');

        $this->assertArrayHasKey('summary', $report);
        $this->assertArrayHasKey('agency_leaderboard', $report);
        $this->assertGreaterThanOrEqual(2, $report['summary']['total_agencies']);
        $this->assertGreaterThanOrEqual(2, $report['summary']['total_leads']);

        // Verify agency leaderboard contains Apex Realty DHA with conversion metrics
        $apexEntry = collect($report['agency_leaderboard'])->firstWhere('id', $this->agencyA->id);
        $this->assertNotNull($apexEntry);
        $this->assertEquals(2, $apexEntry['leads_count']);
        $this->assertEquals(1, $apexEntry['deals_count']);
        $this->assertEquals(50.0, $apexEntry['conversion_rate']);
    }

    public function test_date_range_preset_resolver(): void
    {
        $reportingService = app(ReportingService::class);

        [$startToday, $endToday] = $reportingService->resolveDateRange('today');
        $this->assertEquals(now()->toDateString(), $startToday);
        $this->assertEquals(now()->toDateString(), $endToday);

        [$startMonth, $endMonth] = $reportingService->resolveDateRange('this_month');
        $this->assertEquals(now()->startOfMonth()->toDateString(), $startMonth);
        $this->assertEquals(now()->endOfMonth()->toDateString(), $endMonth);
    }

    public function test_super_admin_can_access_and_update_platform_settings(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. View settings
        $response = $this->get('/admin/settings');
        $response->assertStatus(200);
        $response->assertSee('Platform Settings');
        $response->assertSee('Payment Gateway Architecture');
        $response->assertSee('Official Meta WhatsApp Cloud API');

        // 2. Update operational settings
        $updateResponse = $this->post('/admin/settings', [
            'platform_name' => 'Propert Cruise Enterprise',
            'lead_sla_hours' => 3,
            'property_expiry_days' => 120,
            'support_email' => 'operations@propertcruise.com',
            'support_phone' => '+92-42-35789999',
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');
    }

    public function test_super_admin_can_view_and_export_audit_logs(): void
    {
        $this->actingAs($this->superAdmin);

        AuditLogger::log(
            event: 'agency_security_audit_test',
            auditableType: Company::class,
            auditableId: $this->agencyA->id,
            description: 'Security audit test event'
        );

        // 1. Web View
        $response = $this->get('/admin/audit-logs');
        $response->assertStatus(200);
        $response->assertSee('Platform Audit Logs');
        $response->assertSee('agency_security_audit_test');

        // 2. CSV Export
        $exportResponse = $this->get('/admin/audit-logs/export');
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('agency_security_audit_test', $exportResponse->getContent());
    }

    public function test_lead_journey_and_sla_violation_tracking(): void
    {
        $leadService = app(GlobalLeadManagementService::class);

        // Create an overdue lead assigned 5 hours ago without contact
        $overdueLead = Lead::withoutGlobalScopes()->create([
            'company_id' => $this->agencyA->id,
            'assigned_user_id' => $this->agentA->id,
            'lead_code' => 'PC-LD-OVERDUE',
            'customer_name' => 'Sohail Khan',
            'phone' => '03004445555',
            'assigned_at' => now()->subHours(5),
            'first_response_at' => null,
            'status' => LeadStatus::ASSIGNED,
        ]);

        // SLA Violations Detection
        $violations = $leadService->checkSlaViolations($this->agencyA, 2);
        $this->assertNotEmpty($violations);
        $target = $violations->firstWhere('lead_id', $overdueLead->id);
        $this->assertNotNull($target);
        $this->assertGreaterThanOrEqual(4.5, $target['hours_overdue']);

        // Lead Journey Timeline Retrieval
        $journey = $leadService->getLeadJourney($overdueLead);
        $this->assertEquals($overdueLead->id, $journey['lead']->id);
        $this->assertNotEmpty($journey['timeline']);
    }
}
