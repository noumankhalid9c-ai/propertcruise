<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterCompanyRequest;
use App\Services\Tenancy\TenantProvisioningService;
use Illuminate\Http\JsonResponse;

class TenantRegistrationController extends Controller
{
    public function __construct(protected TenantProvisioningService $provisioningService)
    {
    }

    public function register(RegisterCompanyRequest $request): JsonResponse
    {
        $result = $this->provisioningService->provision($request->validated());

        $token = $result['owner']->createToken('auth-token')->plainTextToken;

        return $this->success([
            'company' => [
                'id' => $result['company']->id,
                'name' => $result['company']->name,
                'slug' => $result['company']->slug,
                'city' => $result['company']->city,
            ],
            'owner' => [
                'id' => $result['owner']->id,
                'name' => $result['owner']->name,
                'email' => $result['owner']->email,
            ],
            'subscription' => [
                'status' => $result['subscription']->status->value,
                'trial_ends_at' => $result['subscription']->trial_ends_at,
            ],
            'workspace_url' => $result['workspace_url'],
            'token' => $token,
        ], 'Agency workspace provisioned successfully. Welcome to Property Cruise!', 201);
    }
}

