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
            ->firstOrFail();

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

        return view('admin.dashboard', compact('companies', 'pendingProperties', 'packages', 'totalListings', 'totalLeads'));
    }
}
