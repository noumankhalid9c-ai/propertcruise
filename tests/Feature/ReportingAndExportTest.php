<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\Deal;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Analytics\ReportingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportingAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_kpis_and_csv_exports_function_properly(): void
    {
        $package = Package::create([
            'name' => 'Gold Plan',
            'tier' => PackageTier::GOLD,
            'slug' => 'gold',
            'monthly_price' => 75000,
            'staff_limit' => 25,
            'monthly_leads_limit' => 100,
            'listing_limit' => 300,
            'storage_mb' => 15360,
        ]);

        $company = Company::create([
            'name' => 'DHA Elite Realtors',
            'slug' => 'dha-elite-realtors',
            'email' => 'contact@dhaelite.pk',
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

        $owner = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Sheikh Naveed',
            'email' => 'naveed@dhaelite.pk',
            'password' => bcrypt('Pass123!'),
            'user_type' => UserType::TENANT_STAFF,
            'is_active' => true,
        ]);

        // Create sample lead
        Lead::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'customer_name' => 'Taimur Khan',
            'phone' => '+923001234567',
            'budget_max' => 50000000,
            'status' => 'contacted',
            'preferred_location' => 'DHA Phase 5',
        ]);

        // Create sample financial account & transaction
        $account = FinancialAccount::create([
            'company_id' => $company->id,
            'name' => 'Meezan Bank Operations',
            'type' => 'bank',
            'current_balance' => 2500000,
        ]);

        FinancialTransaction::create([
            'company_id' => $company->id,
            'account_id' => $account->id,
            'voucher_number' => 'VCH-001',
            'type' => 'income',
            'amount' => 500000,
            'transaction_date' => now()->toDateString(),
            'reference_number' => 'TXN-001',
            'description' => 'Deal Closing Commission',
        ]);

        $reportingService = app(ReportingService::class);

        // 1. Test KPI structure
        $kpis = $reportingService->getAgencyKpis($company);
        $this->assertEquals(1, $kpis['funnel']['total_leads']);
        $this->assertEquals(500000, $kpis['financials']['total_income']);

        // 2. Test CSV Leads Export
        $leadsCsv = $reportingService->exportLeadsCsv($company);
        $this->assertStringContainsString('Taimur Khan', $leadsCsv);
        $this->assertStringContainsString('+923001234567', $leadsCsv);

        // 3. Test CSV Transactions Export
        $txCsv = $reportingService->exportFinancialsCsv($company);
        $this->assertStringContainsString('TXN-001', $txCsv);
        $this->assertStringContainsString('Deal Closing Commission', $txCsv);

        // 4. Test Authenticated Tenant Endpoints
        Sanctum::actingAs($owner);
        $headers = ['X-Tenant-ID' => $company->id];

        $response = $this->withHeaders($headers)->getJson('/api/v1/tenant/reports/kpis');
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.funnel.total_leads', 1);

        $exportResponse = $this->withHeaders($headers)->get('/api/v1/tenant/reports/export/leads');
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string)$exportResponse->headers->get('Content-Type'));
    }
}
