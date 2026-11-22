<?php

namespace App\Services\Marketplace;

use App\Models\PhoneVerification;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PhoneVerificationService
{
    /**
     * Send OTP verification code to a phone number.
     *
     * @throws ValidationException
     */
    public function sendOtp(string $phone, ?User $user = null): PhoneVerification
    {
        $normalizedPhone = preg_replace('/[^0-9+]/', '', $phone);

        if (empty($normalizedPhone)) {
            throw ValidationException::withMessages(['phone' => 'A valid phone number is required.']);
        }

        // Rate limiting check: Max 5 OTP requests in the last 15 minutes
        $recentCount = PhoneVerification::where('phone', $normalizedPhone)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        if ($recentCount >= 5) {
            throw ValidationException::withMessages([
                'phone' => 'Too many verification attempts. Please wait 15 minutes before requesting a new code.',
            ]);
        }

        // Generate 6-digit OTP
        $otp = (string)random_int(100000, 999999);

        $verification = PhoneVerification::create([
            'user_id' => $user?->id,
            'phone' => $normalizedPhone,
            'otp_code' => Hash::make($otp),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
            'method' => 'sms',
        ]);

        // Dispatch SMS via provider or simulate in development
        Log::info("SMS OTP dispatched to {$normalizedPhone}: {$otp} (Verification ID: {$verification->id})");

        return $verification;
    }

    /**
     * Verify OTP code for a phone number.
     *
     * @throws ValidationException
     */
    public function verifyOtp(string $phone, string $code, ?User $user = null, ?Property $property = null): bool
    {
        $normalizedPhone = preg_replace('/[^0-9+]/', '', $phone);

        $record = PhoneVerification::where('phone', $normalizedPhone)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (!$record) {
            throw ValidationException::withMessages([
                'otp' => 'No active verification code found for this phone number. Please request a new code.',
            ]);
        }

        if ($record->isExpired()) {
            throw ValidationException::withMessages([
                'otp' => 'The verification code has expired. Please request a new code.',
            ]);
        }

        if ($record->attempts >= 5) {
            throw ValidationException::withMessages([
                'otp' => 'Too many failed attempts. This code is invalidated. Please request a new code.',
            ]);
        }

        $record->increment('attempts');

        if (!Hash::check($code, $record->otp_code)) {
            throw ValidationException::withMessages([
                'otp' => 'Invalid verification code. Please check and try again.',
            ]);
        }

        $record->update(['verified_at' => now()]);

        if ($user) {
            $user->update(['phone_verified_at' => now()]);
        }

        if ($property) {
            $property->update(['phone_verified_at' => now()]);
        }

        return true;
    }

    /**
     * Check if a phone number has been verified.
     */
    public function isVerified(string $phone): bool
    {
        $normalizedPhone = preg_replace('/[^0-9+]/', '', $phone);

        return PhoneVerification::where('phone', $normalizedPhone)
            ->whereNotNull('verified_at')
            ->exists();
    }
}

