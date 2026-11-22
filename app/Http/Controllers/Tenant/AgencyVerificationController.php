<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Agency\AgencyVerificationService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyVerificationController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AgencyVerificationService $agencyVerificationService
    ) {
    }

    /**
     * Get current agency verification status and details.
     */
    public function status(): JsonResponse
    {
        $company = $this->tenantContext->getTenant();

        return $this->success([
            'is_verified' => $company->is_verified,
            'verification_status' => $company->verification_status,
            'registered_business_name' => $company->registered_business_name,
            'business_registration_number' => $company->business_registration_number,
            'website' => $company->website,
            'representative_name' => $company->representative_name,
            'verification_notes' => $company->verification_notes,
            'verified_at' => $company->verified_at,
        ]);
    }

    /**
     * Submit verification documents for agency.
     */
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'registered_business_name' => 'required|string|max:255',
            'business_registration_number' => 'required|string|max:100',
            'website' => 'nullable|url|max:255',
            'representative_name' => 'required|string|max:255',
            'verification_documents' => 'nullable|array',
        ]);

        $company = $this->tenantContext->getTenant();
        $this->agencyVerificationService->submitVerification($company, $validated, $request->user());

        return $this->success(
            $company->fresh(),
            'Agency verification documents submitted successfully. Our compliance team will review them.'
        );
    }
}

