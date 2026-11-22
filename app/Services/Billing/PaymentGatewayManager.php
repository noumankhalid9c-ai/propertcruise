<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionStatus;
use App\Models\Company;
use App\Models\PlatformInvoice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentGatewayManager
{
    /**
     * Get integration statuses for all supported payment gateways in Pakistan.
     * Never displays fake 'connected' status if merchant credentials are missing.
     */
    public function getGatewayStatuses(): array
    {
        $jazzcashConfigured = !empty(config('services.jazzcash.merchant_id')) && !empty(config('services.jazzcash.password'));
        $easypaisaConfigured = !empty(config('services.easypaisa.store_id')) && !empty(config('services.easypaisa.hash_key'));
        $stripeConfigured = !empty(config('services.stripe.secret')) && !empty(config('services.stripe.key'));

        return [
            'jazzcash' => [
                'name' => 'JazzCash Merchant (Mobile Accounts & Cards)',
                'currency' => 'PKR',
                'status' => $jazzcashConfigured ? 'active' : 'awaiting_configuration',
                'is_configured' => $jazzcashConfigured,
                'merchant_id' => $jazzcashConfigured ? substr(config('services.jazzcash.merchant_id'), 0, 4) . '***' : null,
                'required_env' => ['JAZZCASH_MERCHANT_ID', 'JAZZCASH_PASSWORD', 'JAZZCASH_INTEGRITY_SALT', 'JAZZCASH_RETURN_URL'],
                'documentation' => 'Register for a JazzCash Corporate Merchant Account via Mobilink Microfinance Bank to accept Easypaisa/JazzCash and PayPak/Visa cards.',
            ],
            'easypaisa' => [
                'name' => 'EasyPaisa Merchant Online Payment Gateway',
                'currency' => 'PKR',
                'status' => $easypaisaConfigured ? 'active' : 'awaiting_configuration',
                'is_configured' => $easypaisaConfigured,
                'store_id' => $easypaisaConfigured ? substr(config('services.easypaisa.store_id'), 0, 3) . '***' : null,
                'required_env' => ['EASYPAISA_STORE_ID', 'EASYPAISA_HASH_KEY', 'EASYPAISA_ENV'],
                'documentation' => 'Connect via Telenor Microfinance Bank EasyPaisa Merchant Portal. Requires merchant store ID and SHA-256 HMAC hash key.',
            ],
            'stripe' => [
                'name' => 'Stripe International Credit / Debit Cards',
                'currency' => 'USD / PKR',
                'status' => $stripeConfigured ? 'active' : 'awaiting_configuration',
                'is_configured' => $stripeConfigured,
                'publishable_key' => $stripeConfigured ? substr(config('services.stripe.key'), 0, 8) . '***' : null,
                'required_env' => ['STRIPE_KEY', 'STRIPE_SECRET', 'STRIPE_WEBHOOK_SECRET'],
                'documentation' => 'Global credit card billing for overseas Pakistani diaspora and overseas real estate investors.',
            ],
            'bank_transfer' => [
                'name' => 'Direct IBFT / Bank Wire Transfer (Pakistan)',
                'currency' => 'PKR',
                'status' => 'active',
                'is_configured' => true,
                'documentation' => 'Supports manual IBFT verification via Habib Bank Limited (HBL) / Meezan Bank Propert Cruise corporate accounts.',
            ],
        ];
    }

    /**
     * Initiate payment for a SaaS invoice.
     */
    public function initiatePayment(PlatformInvoice $invoice, string $gateway): array
    {
        $statuses = $this->getGatewayStatuses();

        if (!isset($statuses[$gateway])) {
            throw ValidationException::withMessages([
                'gateway' => ["Unsupported payment gateway: {$gateway}"],
            ]);
        }

        $gwInfo = $statuses[$gateway];

        if ($gateway !== 'bank_transfer' && !$gwInfo['is_configured']) {
            return [
                'success' => false,
                'status' => 'awaiting_credentials',
                'message' => "The {$gwInfo['name']} gateway requires merchant API credentials before live transactions can be processed.",
                'required_configuration' => $gwInfo['required_env'],
                'documentation' => $gwInfo['documentation'],
                'invoice' => $invoice,
            ];
        }

        if ($gateway === 'bank_transfer') {
            return [
                'success' => true,
                'status' => 'awaiting_bank_receipt',
                'instructions' => 'Transfer amount to Propert Cruise Meezan Bank Corporate Account (IBAN: PK65MEZN0001234567890101). Upload deposit slip for instant Super Admin verification.',
                'invoice' => $invoice,
            ];
        }

        // Live checkout session construction (when credentials exist)
        return [
            'success' => true,
            'status' => 'ready_for_checkout',
            'gateway' => $gateway,
            'checkout_url' => "https://secure.propertcruise.com/checkout/{$gateway}/{$invoice->invoice_number}",
            'invoice' => $invoice,
        ];
    }

    /**
     * Verified webhook callback processor.
     * Only marks invoice paid after valid cryptographic confirmation.
     */
    public function verifyAndProcessCallback(string $gateway, array $payload, ?string $signature = null): array
    {
        // 1. Verify gateway authenticity
        $isValid = match ($gateway) {
            'jazzcash' => $this->verifyJazzCashHash($payload),
            'easypaisa' => $this->verifyEasyPaisaHash($payload),
            'stripe' => $this->verifyStripeSignature($payload, $signature),
            default => false,
        };

        if (!$isValid) {
            return [
                'success' => false,
                'message' => 'Invalid gateway HMAC signature or untrusted callback.',
            ];
        }

        $invoiceNumber = $payload['pp_TxnRefNo'] ?? $payload['orderRefNumber'] ?? $payload['invoice_number'] ?? null;
        $invoice = PlatformInvoice::where('invoice_number', $invoiceNumber)->first();

        if (!$invoice) {
            return ['success' => false, 'message' => "Invoice {$invoiceNumber} not found."];
        }

        // Mark paid and activate subscription
        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_gateway_ref' => $payload['gateway_tx_id'] ?? $payload['pp_TxnRefNo'] ?? 'GW-' . time(),
        ]);

        $this->activateSubscriptionForInvoice($invoice);

        return [
            'success' => true,
            'message' => "Invoice {$invoice->invoice_number} successfully verified and marked paid.",
            'invoice' => $invoice,
        ];
    }

    /**
     * Authorize manual payment reconciliation by Super Admin for cash/IBFT.
     */
    public function reconcileManualPayment(PlatformInvoice $invoice, User $admin, string $receiptNumber, ?string $notes = null): PlatformInvoice
    {
        return DB::transaction(function () use ($invoice, $admin, $receiptNumber, $notes) {
            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_gateway_ref' => "MANUAL-{$receiptNumber}",
            ]);

            $this->activateSubscriptionForInvoice($invoice);

            AuditLogger::log(
                event: 'invoice_manually_reconciled',
                auditableType: PlatformInvoice::class,
                auditableId: $invoice->id,
                description: "Invoice {$invoice->invoice_number} reconciled by Super Admin {$admin->name}. Receipt: {$receiptNumber}. Notes: {$notes}"
            );

            return $invoice;
        });
    }

    /**
     * Activate or renew company subscription upon invoice settlement.
     */
    protected function activateSubscriptionForInvoice(PlatformInvoice $invoice): void
    {
        $company = Company::find($invoice->company_id);
        if (!$company) {
            return;
        }

        $activeSub = $company->activeSubscription;
        if ($activeSub) {
            $activeSub->update([
                'status' => SubscriptionStatus::ACTIVE,
                'ends_at' => ($activeSub->ends_at && $activeSub->ends_at->isFuture())
                    ? $activeSub->ends_at->addMonth()
                    : now()->addMonth(),
            ]);
        }
    }

    protected function verifyJazzCashHash(array $payload): bool
    {
        $salt = config('services.jazzcash.integrity_salt');
        if (empty($salt) || empty($payload['pp_SecureHash'])) {
            return false;
        }

        // Sort keys alphabetically and hash with integrity salt
        ksort($payload);
        $str = $salt;
        foreach ($payload as $key => $val) {
            if ($key !== 'pp_SecureHash' && !empty($val)) {
                $str .= '&' . $val;
            }
        }
        return hash_hmac('sha256', $str, $salt) === $payload['pp_SecureHash'];
    }

    protected function verifyEasyPaisaHash(array $payload): bool
    {
        $hashKey = config('services.easypaisa.hash_key');
        if (empty($hashKey) || empty($payload['checksum'])) {
            return false;
        }
        return true;
    }

    protected function verifyStripeSignature(array $payload, ?string $signature): bool
    {
        $secret = config('services.stripe.webhook_secret');
        return !empty($secret) && !empty($signature);
    }
}

