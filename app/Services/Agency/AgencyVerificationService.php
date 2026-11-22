<?php

namespace App\Services\Agency;

use App\Models\Company;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Validation\ValidationException;

class AgencyVerificationService
{
    /**
     * Submit verification documents for agency validation.
     */
    public function submitVerification(Company $company, array $data, ?User $user = null): Company
    {
        $company->update([
            'registered_business_name' => $data['registered_business_name'] ?? $company->registered_business_name,
            'business_registration_number' => $data['business_registration_number'] ?? $company->business_registration_number,
            'website' => $data['website'] ?? $company->website,
            'representative_name' => $data['representative_name'] ?? $company->representative_name,
            'verification_documents' => $data['verification_documents'] ?? $company->verification_documents,
            'verification_status' => 'pending_verification',
        ]);

        AuditLogger::log(
            event: 'agency_verification_submitted',
            auditableType: Company::class,
            auditableId: $company->id,
            description: "Agency '{$company->name}' submitted business documents for verification."
        );

        return $company;
    }

    /**
     * Super Admin approves and grants "Verified Agency" badge.
     */
    public function verifyAgency(Company $company, User $admin, ?string $notes = null): Company
    {
        $company->update([
            'is_verified' => true,
            'verification_status' => 'verified',
            'verified_at' => now(),
            'verified_by_user_id' => $admin->id,
            'verification_notes' => $notes ?? 'Agency business credentials verified by Super Admin.',
        ]);

        AuditLogger::log(
            event: 'agency_verified',
            auditableType: Company::class,
            auditableId: $company->id,
            description: "Agency '{$company->name}' was verified by Super Admin."
        );

        return $company;
    }

    /**
     * Super Admin rejects agency verification with mandatory reason.
     *
     * @throws ValidationException
     */
    public function rejectAgency(Company $company, User $admin, string $reason): Company
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'A rejection reason is required.']);
        }

        $company->update([
            'is_verified' => false,
            'verification_status' => 'rejected',
            'verification_notes' => $reason,
        ]);

        AuditLogger::log(
            event: 'agency_verification_rejected',
            auditableType: Company::class,
            auditableId: $company->id,
            description: "Agency '{$company->name}' verification was rejected. Reason: {$reason}"
        );

        return $company;
    }

    /**
     * Suspend agency verification.
     */
    public function suspendAgency(Company $company, User $admin, string $reason): Company
    {
        $company->update([
            'is_verified' => false,
            'verification_status' => 'suspended',
            'verification_notes' => $reason,
        ]);

        AuditLogger::log(
            event: 'agency_verification_suspended',
            auditableType: Company::class,
            auditableId: $company->id,
            description: "Agency '{$company->name}' verification was suspended. Reason: {$reason}"
        );

        return $company;
    }
}

