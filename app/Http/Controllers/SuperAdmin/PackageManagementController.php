<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePackageRequest;
use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageManagementController extends Controller
{
    public function index(): JsonResponse
    {
        $packages = Package::withCount('subscriptions')->orderBy('monthly_price')->get();
        return $this->success($packages);
    }

    public function store(CreatePackageRequest $request): JsonResponse
    {
        $package = Package::create($request->validated());
        return $this->success($package, 'Package created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $package = Package::withCount('subscriptions')->findOrFail($id);
        return $this->success($package);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $package = Package::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'monthly_price' => 'sometimes|numeric|min:0',
            'quarterly_price' => 'nullable|numeric|min:0',
            'annual_price' => 'nullable|numeric|min:0',
            'staff_limit' => 'sometimes|integer|min:1',
            'monthly_leads_limit' => 'sometimes|integer|min:0',
            'listing_limit' => 'sometimes|integer|min:1',
            'storage_mb' => 'sometimes|integer|min:100',
            'branches_limit' => 'sometimes|integer|min:1',
            'has_advanced_crm' => 'sometimes|boolean',
            'has_automated_lead_assignment' => 'sometimes|boolean',
            'has_whatsapp_integration' => 'sometimes|boolean',
            'has_white_label' => 'sometimes|boolean',
            'has_custom_domain' => 'sometimes|boolean',
            'has_payroll_and_attendance' => 'sometimes|boolean',
            'has_commission_engine' => 'sometimes|boolean',
            'has_social_scheduling' => 'sometimes|boolean',
            'has_ai_assistant' => 'sometimes|boolean',
            'is_public' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);

        $package->update($validated);

        return $this->success($package, 'Package updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $package = Package::withCount('subscriptions')->findOrFail($id);

        if ($package->subscriptions_count > 0) {
            return $this->error('Cannot delete a package that has active subscriptions. Deactivate it instead.', 422);
        }

        $package->delete();

        return $this->success(null, 'Package deleted successfully.');
    }
}

