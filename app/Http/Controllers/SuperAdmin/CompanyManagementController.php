<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Package;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyManagementController extends Controller
{
    public function __construct(protected SubscriptionService $subscriptionService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Company::with(['activeSubscription.package', 'domains'])
            ->withCount(['users', 'properties', 'leads']);

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%")
                  ->orWhere('slug', 'ILIKE', "%{$search}%");
            });
        }

        $companies = $query->latest()->paginate($request->query('per_page', 15));

        return $this->success($companies);
    }

    public function show(int $id): JsonResponse
    {
        $company = Company::with([
            'domains',
            'settings',
            'subscriptions.package',
            'activeSubscription.package',
            'users' => function ($q) {
                $q->withoutGlobalScopes()->with('roles');
            },
        ])->withCount(['properties', 'leads'])->findOrFail($id);

        return $this->success($company);
    }

    public function suspend(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'nullable|string|max:255']);
        $company = Company::findOrFail($id);

        $this->subscriptionService->suspendCompany($company, $request->input('reason', 'Suspended by Super Admin.'));

        return $this->success($company->fresh(), 'Company workspace suspended successfully.');
    }

    public function reactivate(int $id): JsonResponse
    {
        $company = Company::findOrFail($id);
        $this->subscriptionService->reactivateCompany($company);

        return $this->success($company->fresh(), 'Company workspace reactivated successfully.');
    }

    public function upgradePackage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
            'billing_interval' => 'nullable|in:monthly,quarterly,annual',
        ]);

        $company = Company::findOrFail($id);
        $package = Package::findOrFail($request->input('package_id'));

        $sub = $this->subscriptionService->upgradePackage(
            $company,
            $package,
            $request->input('billing_interval', 'monthly')
        );

        return $this->success($sub, "Company package updated to {$package->name}.");
    }
}

