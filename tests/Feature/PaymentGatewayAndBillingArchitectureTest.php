<?php

namespace Tests\Feature;

use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Models\Company;
use App\Models\Package;
use App\Models\PlatformInvoice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewayAndBillingArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $superAdmin;
    protected PlatformInvoice $invoice;
    protected Subscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        $package = Package::create([
            'name' => 'Gold SaaS',
            'slug' => 'gold-saas',
            'tier' => PackageTier::GOLD,
            'monthly_price' => 50000,
            'annual_price' => 500000,
            'listing_limit' => 200,
            'staff_limit' => 25,
            'featured_listing_limit' => 15,
        ]);

        $this->company = Company::create([
            'name' => 'Royal Estate Lahore',
            'slug' => 'royal-estate',
            'agency_code' => 'PC-066',
            'email' => 'admin@royal.pk',
            'is_active' => true,
        ]);

        $this->subscription = Subscription::create([
            'company_id' => $this->company->id,
            'package_id' => $package->id,
            'status' => SubscriptionStatus::TRIAL,
            'billing_interval' => 'monthly',
            'amount' => 50000,
            'currency' => 'PKR',
            'starts_at' => now(),
            'ends_at' => now()->addDays(14),
        ]);

        $this->superAdmin = User::create([
            'name' => 'Platform Super Admin',
            'email' => 'admin@propertcruise.com',
            'password' => bcrypt('Admin@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->invoice = PlatformInvoice::create([
            'company_id' => $this->company->id,
            'invoice_number' => 'INV-2026-0001',
            'type' => 'subscription',
            'subtotal' => 50000.00,
            'tax' => 0.00,
            'total' => 50000.00,
            'currency' => 'PKR',
            'status' => 'unpaid',
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function test_gateway_statuses_show_real_configuration_readiness(): void
    {
        $manager = app(PaymentGatewayManager::class);
        $statuses = $manager->getGatewayStatuses();

        $this->assertArrayHasKey('jazzcash', $statuses);
        $this->assertArrayHasKey('easypaisa', $statuses);
        $this->assertArrayHasKey('stripe', $statuses);
        $this->assertArrayHasKey('bank_transfer', $statuses);

        // When credentials unset, never simulate fake active
        $this->assertEquals('awaiting_configuration', $statuses['jazzcash']['status']);
        $this->assertFalse($statuses['jazzcash']['is_configured']);
        $this->assertNotEmpty($statuses['jazzcash']['required_env']);

        // Bank transfer is active for manual reconciliation
        $this->assertEquals('active', $statuses['bank_transfer']['status']);
    }

    public function test_initiate_payment_with_unconfigured_gateway_returns_clear_instructions(): void
    {
        $manager = app(PaymentGatewayManager::class);
        $result = $manager->initiatePayment($this->invoice, 'jazzcash');

        $this->assertFalse($result['success']);
        $this->assertEquals('awaiting_credentials', $result['status']);
        $this->assertStringContainsString('requires merchant API credentials', $result['message']);
        $this->assertContains('JAZZCASH_MERCHANT_ID', $result['required_configuration']);
    }

    public function test_initiate_bank_transfer_returns_corporate_account_instructions(): void
    {
        $manager = app(PaymentGatewayManager::class);
        $result = $manager->initiatePayment($this->invoice, 'bank_transfer');

        $this->assertTrue($result['success']);
        $this->assertEquals('awaiting_bank_receipt', $result['status']);
        $this->assertStringContainsString('Meezan Bank', $result['instructions']);
    }

    public function test_super_admin_manual_payment_reconciliation_activates_subscription(): void
    {
        $manager = app(PaymentGatewayManager::class);

        $reconciled = $manager->reconcileManualPayment(
            $this->invoice,
            $this->superAdmin,
            'HBL-IBFT-998877',
            'Verified via Habib Bank corporate statement'
        );

        $this->assertEquals('paid', $reconciled->status);
        $this->assertNotNull($reconciled->paid_at);
        $this->assertStringContainsString('MANUAL-HBL-IBFT-998877', $reconciled->payment_gateway_ref);

        // Verify company subscription activated
        $this->subscription->refresh();
        $this->assertEquals(SubscriptionStatus::ACTIVE, $this->subscription->status);
        $this->assertTrue($this->subscription->ends_at->isFuture());
    }
}

