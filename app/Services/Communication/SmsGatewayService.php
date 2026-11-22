<?php

namespace App\Services\Communication;

use App\Models\AuditLog;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsGatewayService
{
    /**
     * Inspect SMS gateway readiness.
     * Never marks connected if telco aggregator credentials are missing.
     */
    public function getStatus(): array
    {
        $provider = config('services.sms.provider', 'jazz');
        $apiKey = config('services.sms.api_key');
        $senderId = config('services.sms.masking', 'PROPERTCRUISE');

        $isConfigured = !empty($apiKey);

        return [
            'active_provider' => $provider,
            'masking' => $senderId,
            'status' => $isConfigured ? 'active' : 'awaiting_credentials',
            'is_configured' => $isConfigured,
            'supported_providers' => [
                'jazz' => 'Jazz Telco SMS Gateway (Jazz Digit / Mobilink API)',
                'telenor' => 'Telenor Corporate Messaging Gateway',
                'twilio' => 'Twilio Programmable SMS API',
            ],
            'required_env' => ['SMS_PROVIDER', 'SMS_API_KEY', 'SMS_MASKING', 'SMS_API_URL'],
            'documentation' => 'Requires a PTA-approved corporate SMS masking brand (e.g. PROPERTCRUISE) registered with Jazz or Telenor.',
        ];
    }

    /**
     * Dispatch OTP code to user's mobile number.
     */
    public function sendOtp(string $phoneNumber, string $otpCode): array
    {
        $message = "Your Propert Cruise verification code is {$otpCode}. Do not share this OTP with anyone. Valid for 10 minutes.";
        return $this->send($phoneNumber, $message, 'otp');
    }

    /**
     * Dispatch general SMS alert.
     */
    public function sendNotification(string $phoneNumber, string $message): array
    {
        return $this->send($phoneNumber, $message, 'notification');
    }

    /**
     * Core SMS dispatch handler.
     */
    protected function send(string $phone, string $message, string $type = 'general'): array
    {
        $status = $this->getStatus();

        if (!$status['is_configured']) {
            Log::info("SMS Gateway: Message queued in local sandbox (Awaiting Telco Credentials): [{$phone}] {$message}");

            return [
                'success' => false,
                'status' => 'awaiting_credentials',
                'message' => 'SMS queued locally. Live delivery requires telco SMS credentials in environment.',
                'recipient' => $phone,
                'preview' => $message,
            ];
        }

        // Live Provider HTTP Call
        try {
            $provider = config('services.sms.provider');
            $url = config('services.sms.api_url');
            $key = config('services.sms.api_key');
            $mask = config('services.sms.masking', 'PROPERTCRUISE');

            $response = Http::timeout(10)->post($url, [
                'api_key' => $key,
                'mask' => $mask,
                'to' => $phone,
                'message' => $message,
            ]);

            return [
                'success' => $response->successful(),
                'status' => $response->successful() ? 'sent' : 'failed',
                'response' => $response->json() ?? $response->body(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }
}

