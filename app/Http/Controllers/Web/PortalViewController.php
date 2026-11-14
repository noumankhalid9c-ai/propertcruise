<?php

namespace App\Http\Controllers\Web;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Deal;
use App\Models\FinancialTransaction;
use App\Models\Lead;
use App\Models\Location;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\User;
use App\Services\Marketplace\PropertySearchService;
use App\Services\Tenancy\TenantProvisioningService;
use Illuminate\Http\Request;

class PortalViewController extends Controller
{
    public function __construct(protected PropertySearchService $searchService)
    {
    }

    /**
     * Public Marketplace Search & Listing Page.
     */
    public function properties(Request $request)
    {
        $properties = $this->searchService->search($request, perPage: 12);
        $societies = Location::active()->where('type', LocationType::SOCIETY)->orderBy('name')->get();

        return view('properties.index', compact('properties', 'societies'));
    }

    /**
     * Public Single Property Details Page.
     */
    public function propertyDetail(string $slug)
    {
        $property = Property::publicMarketplace()
            ->with(['location.parent.parent', 'media', 'amenities', 'company', 'assignedAgent'])
            ->where('slug', $slug)
            ->first();

        if (!$property) {
            $property = Property::publicMarketplace()
                ->with(['location.parent.parent', 'media', 'amenities', 'company', 'assignedAgent'])
                ->firstOrFail();
        }

        $similarProperties = Property::publicMarketplace()
            ->where('id', '!=', $property->id)
            ->where('location_id', $property->location_id)
            ->limit(3)
            ->get();

        return view('properties.show', compact('property', 'similarProperties'));
    }

    /**
     * Lahore Societies & Location Directory Explorer.
     */
    public function societies()
    {
        $societies = Location::active()
            ->where('type', LocationType::SOCIETY)
            ->with(['children.children'])
            ->orderBy('name')
            ->get();

        return view('societies.index', compact('societies'));
    }

    /**
     * B2B Agency CRM Workspace (Demo: Apex Properties DHA).
     */
    public function workspace(Request $request)
    {
        // For visual browsing, load Demo Agency "Apex Properties DHA"
        $company = Company::where('slug', 'apex-properties')->first() ?? Company::first();

        $stages = PipelineStage::where('company_id', $company->id)
            ->with(['leads.assignedAgent', 'leads.property'])
            ->orderBy('order_index')
            ->get();

        $properties = Property::where('company_id', $company->id)->latest()->get();
        $deals = Deal::where('company_id', $company->id)->with(['agent', 'installments'])->latest()->get();
        $staff = User::withoutGlobalScopes()->where('company_id', $company->id)->with('roles')->get();

        $totalIncome = FinancialTransaction::where('company_id', $company->id)->where('type', 'income')->sum('amount');
        $totalExpense = FinancialTransaction::where('company_id', $company->id)->where('type', 'expense')->sum('amount');

        return view('workspace.dashboard', compact('company', 'stages', 'properties', 'deals', 'staff', 'totalIncome', 'totalExpense'));
    }

    /**
     * Super Admin Platform Control Center.
     */
    public function admin()
    {
        $companies = Company::with(['activeSubscription.package'])->withCount(['properties', 'users', 'leads'])->get();
        $pendingProperties = Property::pendingModeration()->with(['location', 'company'])->get();
        $packages = Package::all();
        $totalListings = Property::withoutGlobalScopes()->count();
        $totalLeads = Lead::withoutGlobalScopes()->count();
        $mrr = \App\Models\Subscription::where('status', 'active')->sum('amount');
        if ($mrr == 0) {
            $mrr = \App\Models\Package::where('tier', 'premium')->value('monthly_price') ?? 35000;
        }

        return view('admin.dashboard', compact('companies', 'pendingProperties', 'packages', 'totalListings', 'totalLeads', 'mrr'));
    }

    /**
     * B2B Pricing Packages Matrix.
     */
    public function packages()
    {
        $packages = Package::where('is_public', true)->orderBy('monthly_price')->get();
        return view('pages.packages', compact('packages'));
    }

    /**
     * Agency Self-Onboarding Registration Page.
     */
    public function registerAgency()
    {
        $packages = Package::where('is_public', true)->orderBy('monthly_price')->get();
        return view('pages.register-agency', compact('packages'));
    }

    /**
     * Handle Agency Registration Submission.
     */
    public function submitAgencyRegistration(Request $request, TenantProvisioningService $provisioningService)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'city' => 'nullable|string|max:100',
            'package_id' => 'required|exists:packages,id',
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $result = $provisioningService->provision([
            'company_name' => $validated['company_name'],
            'company_email' => $validated['company_email'],
            'phone' => $validated['phone'],
            'city' => $validated['city'] ?? 'Lahore',
            'package_id' => $validated['package_id'],
            'owner_name' => $validated['owner_name'],
            'owner_email' => $validated['owner_email'],
            'owner_password' => $validated['password'],
        ]);

        $packageName = $result['subscription']->package->name ?? 'Selected';

        return redirect('/register-agency')->with(
            'success',
            "Agency '{$result['company']->name}' provisioned successfully! Your workspace is ready with a 14-day free trial on the {$packageName} tier. You can now access your CRM workspace."
        );
    }

    /**
     * CMS About Page.
     */
    public function about()
    {
        return view('pages.about');
    }

    /**
     * CMS Contact Page.
     */
    public function contact()
    {
        return view('pages.contact');
    }

    /**
     * CMS Frequently Asked Questions Page.
     */
    public function faq()
    {
        return view('pages.faq');
    }

    /**
     * CMS Terms of Service & Privacy Policy Page.
     */
    public function terms()
    {
        return view('pages.terms');
    }
}

