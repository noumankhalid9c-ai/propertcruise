<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use App\Services\Operations\CommissionCalculationService;
use App\Services\Operations\PayrollService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deal_approval_triggers_commission_calculation(): void
    {
        $company = Company::create(['name' => 'Apex Agency', 'slug' => 'apex', 'email' => 'apex@test.com']);
        $manager = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Manager Tariq',
            'email' => 'tariq@test.com',
            'password' => bcrypt('password'),
        ]);

        $agent = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Agent Usman',
            'email' => 'usman@test.com',
            'manager_id' => $manager->id,
            'password' => bcrypt('password'),
        ]);

        $deal = Deal::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'agent_id' => $agent->id,
            'deal_code' => 'DEAL-TEST-001',
            'title' => '1 Kanal DHA 6 Villa Sale',
            'deal_value' => 100000000, // 10 Crore PKR
            'commission_pool' => 1000000, // 10 Lac PKR commission
            'buyer_name' => 'Buyer Ahmed',
            'buyer_phone' => '03001234567',
            'seller_name' => 'Seller Malik',
            'seller_phone' => '03007654321',
            'status' => 'submitted',
        ]);

        $service = app(CommissionCalculationService::class);
        $commissions = $service->generateForDeal($deal);

        // 60% of 1,000,000 = 600,000 for Agent Usman
        // 15% of 1,000,000 = 150,000 for Manager Tariq
        $this->assertCount(2, $commissions);
        $this->assertEquals(600000, $commissions[0]->amount);
        $this->assertEquals(150000, $commissions[1]->amount);

        $this->assertDatabaseHas('commissions', [
            'deal_id' => $deal->id,
            'user_id' => $agent->id,
            'amount' => 600000,
            'status' => 'approved',
        ]);
    }

    public function test_payroll_payslip_generation_itemizes_salary_and_commissions(): void
    {
        $company = Company::create(['name' => 'Apex Agency', 'slug' => 'apex', 'email' => 'apex@test.com']);
        $agent = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Agent Usman',
            'email' => 'usman@test.com',
            'password' => bcrypt('password'),
        ]);

        $service = app(PayrollService::class);
        $payslip = $service->generateMonthlyPayslip($agent, '2026-11', [
            'basic_salary' => 60000,
            'allowances' => 10000,
            'deductions' => 5000,
        ]);

        // Net salary = 60,000 + 10,000 - 5,000 = 65,000
        $this->assertEquals(65000, $payslip->net_salary);
        $this->assertDatabaseHas('payrolls', [
            'user_id' => $agent->id,
            'month' => '2026-11',
            'net_salary' => 65000,
        ]);
    }
}

