<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ModerationStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Property;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        // Global Metrics across all tenants (Bypassing tenant scope)
        $totalCompanies = Company::count();
        $activeCompanies = Company::where('status', 'active')->count();
        $suspendedCompanies = Company::where('status', 'suspended')->count();
        $trialCompanies = Subscription::where('status', SubscriptionStatus::TRIAL)->count();

        $totalUsers = User::withoutGlobalScopes()->count();
        $totalStaff = User::withoutGlobalScopes()->whereNotNull('company_id')->count();

        $totalListings = Property::withoutGlobalScopes()->count();
        $pendingModeration = Property::withoutGlobalScopes()->where('moderation_status', ModerationStatus::PENDING)->count();
        $verifiedListings = Property::withoutGlobalScopes()->where('is_verified', true)->count();

        $totalLeads = Lead::withoutGlobalScopes()->count();

        // Estimated Monthly Recurring Revenue (MRR) from active subscriptions
        $mrr = Subscription::where('status', SubscriptionStatus::ACTIVE)
            ->where('billing_interval', 'monthly')
            ->sum('amount');

        // Packages distribution
        $packagesBreakdown = Package::withCount('subscriptions')->get()->map(function ($pkg) {
            return [
                'name' => $pkg->name,
                'tier' => $pkg->tier->value,
                'active_subscribers' => $pkg->subscriptions_count,
                'monthly_price' => $pkg->monthly_price,
            ];
        });

        return $this->success([
            'metrics' => [
                'companies' => [
                    'total' => $totalCompanies,
                    'active' => $activeCompanies,
                    'suspended' => $suspendedCompanies,
                    'in_trial' => $trialCompanies,
                ],
                'users' => [
                    'total' => $totalUsers,
                    'tenant_staff' => $totalStaff,
                ],
                'marketplace' => [
                    'total_listings' => $totalListings,
                    'pending_moderation' => $pendingModeration,
                    'verified_listings' => $verifiedListings,
                ],
                'leads' => [
                    'total_leads' => $totalLeads,
                ],
                'financials' => [
                    'mrr' => (float)$mrr,
                    'currency' => 'PKR',
                ],
            ],
            'packages_breakdown' => $packagesBreakdown,
        ], 'Super Admin Dashboard data retrieved successfully.');
    }
}

