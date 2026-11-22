<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\Marketplace\PhoneVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhoneVerificationController extends Controller
{
    public function __construct(protected PhoneVerificationService $phoneService)
    {
    }

    /**
     * Dispatch OTP to phone number.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
        ]);

        $verification = $this->phoneService->sendOtp(
            phone: $request->input('phone'),
            user: $request->user()
        );

        return $this->success([
            'phone' => $verification->phone,
            'expires_at' => $verification->expires_at->toIso8601String(),
        ], 'Verification OTP has been sent successfully.');
    }

    /**
     * Verify submitted OTP.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
            'code' => 'required|string|size:6',
            'property_id' => 'nullable|integer|exists:properties,id',
        ]);

        $property = $request->filled('property_id')
            ? Property::withoutGlobalScopes()->find($request->input('property_id'))
            : null;

        $this->phoneService->verifyOtp(
            phone: $request->input('phone'),
            code: $request->input('code'),
            user: $request->user(),
            property: $property
        );

        return $this->success([
            'phone' => $request->input('phone'),
            'verified' => true,
        ], 'Phone number verified successfully.');
    }
}

