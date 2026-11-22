<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\Agency\AgencyVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyVerificationController extends Controller
{
    public function __construct(protected AgencyVerificationService $agencyVerificationService)
    {
    }

    /**
     * List agencies with verification status.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Company::with(['verifiedBy:id,name', 'subscriptions.package'])
            ->withCount('properties');

        if ($request->has('verification_status') && $request->query('verification_status') !== 'all') {
            $query->where('verification_status', $request->query('verification_status'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('registered_business_name', 'LIKE', "%{$search}%")
                  ->orWhere('business_registration_number', 'LIKE', "%{$search}%");
            });
        }

        $agencies = $query->latest()->paginate($request->query('per_page', 20));

        return $this->success($agencies);
    }

    /**
     * Show agency verification details and documents.
     */
    public function show(int $id): JsonResponse
    {
        $agency = Company::with(['verifiedBy', 'activeSubscription.package', 'properties' => fn($q) => $q->latest()->limit(5)])
            ->withCount(['properties', 'users'])
            ->findOrFail($id);

        return $this->success($agency);
    }

    /**
     * Super Admin approves and grants "Verified Agency" badge.
     */
    public function verify(Request $request, int $id): JsonResponse
    {
        $agency = Company::findOrFail($id);
        $notes = $request->input('notes');

        $this->agencyVerificationService->verifyAgency($agency, $request->user(), $notes);

        return $this->success($agency->fresh(), "Agency '{$agency->name}' has been verified and granted the Verified Agency badge.");
    }

    /**
     * Super Admin rejects agency verification with mandatory reason.
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|min:3|max:500',
        ]);

        $agency = Company::findOrFail($id);
        $this->agencyVerificationService->rejectAgency($agency, $request->user(), $request->input('reason'));

        return $this->success($agency->fresh(), "Agency '{$agency->name}' verification was rejected.");
    }

    /**
     * Super Admin suspends agency verification.
     */
    public function suspend(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|min:3|max:500',
        ]);

        $agency = Company::findOrFail($id);
        $this->agencyVerificationService->suspendAgency($agency, $request->user(), $request->input('reason'));

        return $this->success($agency->fresh(), "Agency '{$agency->name}' verification was suspended.");
    }
}

