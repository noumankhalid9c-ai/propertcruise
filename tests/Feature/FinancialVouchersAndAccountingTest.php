<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\Company;
use App\Models\Deal;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Payroll;
use App\Models\User;
use App\Services\Operations\FinancialAccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinancialVouchersAndAccountingTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $accountant;
    protected User $agent;
    protected FinancialAccount $bankAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Prime Estate Islamabad',
            'slug' => 'prime-estate',
            'agency_code' => 'PC-077',
            'email' => 'finance@prime.pk',
            'is_active' => true,
        ]);

        $this->accountant = User::create([
            'company_id' => $this->company->id,
            'name' => 'Tahir Chief Accountant',
            'email' => 'tahir@prime.pk',
            'password' => bcrypt('password'),
            'designation' => 'Chief Accountant',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->agent = User::create([
            'company_id' => $this->company->id,
            'name' => 'Adnan Agent',
            'email' => 'adnan@prime.pk',
            'password' => bcrypt('password'),
            'designation' => 'Sales Consultant',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->bankAccount = FinancialAccount::create([
            'company_id' => $this->company->id,
            'name' => 'Meezan Bank Corporate Current',
            'type' => 'bank',
            'account_number' => 'PK65MEZN0001234567890101',
            'current_balance' => 1000000.00, // 10 Lac PKR initial balance
            'currency' => 'PKR',
            'is_active' => true,
        ]);
    }

    public function test_receipt_voucher_records_income_and_increments_balance(): void
    {
        $service = app(FinancialAccountingService::class);

        $tx = $service->recordVoucher($this->company, $this->accountant, [
            'account_id' => $this->bankAccount->id,
            'type' => 'income',
            'amount' => 500000.00, // 5 Lac PKR client booking advance
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'online',
            'reference_number' => 'REF-CLIENT-001',
            'description' => 'Token money received for Gulberg commercial plot',
        ]);

        $this->assertEquals('income', $tx->type);
        $this->assertEquals(500000.00, (float)$tx->amount);
        $this->assertStringStartsWith('RV-', $tx->voucher_number);

        // Verify balance incremented to 15 Lac PKR
        $this->bankAccount->refresh();
        $this->assertEquals(1500000.00, (float)$this->bankAccount->current_balance);
    }

    public function test_payment_voucher_records_expense_and_decrements_balance(): void
    {
        $service = app(FinancialAccountingService::class);

        $tx = $service->recordVoucher($this->company, $this->accountant, [
            'account_id' => $this->bankAccount->id,
            'type' => 'expense',
            'amount' => 150000.00, // 1.5 Lac PKR office rent
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'reference_number' => 'RENT-NOV-2026',
            'description' => 'Office rent disbursement for November',
        ]);

        $this->assertEquals('expense', $tx->type);
        $this->assertEquals(150000.00, (float)$tx->amount);
        $this->assertStringStartsWith('PV-', $tx->voucher_number);

        // Verify balance decremented to 8.5 Lac PKR
        $this->bankAccount->refresh();
        $this->assertEquals(850000.00, (float)$this->bankAccount->current_balance);
    }

    public function test_commission_payout_disbursement_workflow(): void
    {
        $service = app(FinancialAccountingService::class);

        $deal = Deal::create([
            'company_id' => $this->company->id,
            'agent_id' => $this->agent->id,
            'title' => 'DHA Phase 5 Bungalow Deal',
            'deal_code' => 'DL-COMM-TEST',
            'deal_value' => 35000000.00,
            'booking_amount' => 3500000.00,
            'commission_pool' => 350000.00,
            'currency' => 'PKR',
            'buyer_name' => 'Waqas Ahmed',
            'buyer_phone' => '03005551234',
            'seller_name' => 'Shahid Khan',
            'seller_phone' => '03215555678',
            'status' => 'approved',
            'closing_date' => now()->toDateString(),
        ]);

        $commission = Commission::create([
            'company_id' => $this->company->id,
            'deal_id' => $deal->id,
            'user_id' => $this->agent->id,
            'recipient_role' => 'closing_agent',
            'percentage' => 60.0,
            'amount' => 210000.00,
            'currency' => 'PKR',
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $tx = $service->recordCommissionPayout($commission, $this->bankAccount, $this->accountant, 'bank_transfer');

        $this->assertNotNull($tx);
        $this->assertEquals('expense', $tx->type);
        $this->assertEquals(210000.00, (float)$tx->amount);

        // Verify commission marked as paid with voucher ref
        $commission->refresh();
        $this->assertEquals('paid', $commission->status);
        $this->assertEquals($tx->voucher_number, $commission->payment_voucher_ref);
        $this->assertNotNull($commission->paid_at);
    }

    public function test_account_ledger_computes_net_cash_flow(): void
    {
        $service = app(FinancialAccountingService::class);

        // 1. Income of 200,000
        $service->recordVoucher($this->company, $this->accountant, [
            'account_id' => $this->bankAccount->id,
            'type' => 'income',
            'amount' => 200000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        // 2. Expense of 50,000
        $service->recordVoucher($this->company, $this->accountant, [
            'account_id' => $this->bankAccount->id,
            'type' => 'expense',
            'amount' => 50000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $this->bankAccount->refresh();
        $ledger = $service->getAccountLedger($this->bankAccount);

        $this->assertEquals(200000.00, $ledger['period_income']);
        $this->assertEquals(50000.00, $ledger['period_expense']);
        $this->assertEquals(150000.00, $ledger['net_flow']);
        $this->assertEquals(1150000.00, $ledger['current_balance']);
    }
}
