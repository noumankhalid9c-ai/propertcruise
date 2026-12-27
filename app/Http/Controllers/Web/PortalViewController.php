<?php

namespace App\Http\Controllers\Web;

use App\Enums\LocationType;
use App\Enums\ModerationStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Deal;
use App\Models\FinancialTransaction;
use App\Models\Lead;
use App\Models\Location;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\PropertyMedia;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\Attendance\EmployeeWorkReportService;
use App\Services\Marketplace\PropertySearchService;
use App\Services\Marketplace\PropertySubmissionService;
use App\Services\Tenancy\TenantProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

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
     * Show Public Property Listing Form (+ Add Property).
     */
    public function createProperty(Request $request)
    {
        $societies = Location::active()->where('type', LocationType::SOCIETY)->orderBy('name')->get();
        return view('properties.create', compact('societies'));
    }

    /**
     * Handle Public Property Listing Submission (Owners, Agents & Agencies).
     */
    public function storeProperty(Request $request, PropertySubmissionService $submissionService)
    {
        $validated = $request->validate([
            'title' => 'required|string|min:8|max:255',
            'description' => 'required|string|min:15|max:5000',
            'purpose' => 'required|in:for_sale,for_rent,lease',
            'property_type' => 'required|string|max:100',
            'location_id' => 'required|exists:locations,id',
            'city' => 'nullable|string|max:100',
            'address_details' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'price' => 'required|numeric|min:1',
            'currency' => 'nullable|string|max:10',
            'size' => 'required|numeric|min:0.1',
            'size_unit' => 'required|in:marla,kanal,sqft,sqyd',
            'bedrooms' => 'nullable|integer|min:0|max:50',
            'bathrooms' => 'nullable|integer|min:0|max:50',
            'kitchens' => 'nullable|integer|min:0|max:10',
            'floors' => 'nullable|string|max:50',
            'parking_spaces' => 'nullable|integer|min:0|max:20',
            'furnishing' => 'nullable|in:unfurnished,semi_furnished,furnished',
            'construction_status' => 'nullable|in:brand_new,under_construction,used,grey_structure',
            'features' => 'nullable|array',
            'features.*' => 'string|max:100',
            'video_url' => 'nullable|url|max:500',
            'photos' => 'nullable|array|max:15',
            'photos.*' => 'nullable|file|image|max:10240',
            'photo_urls' => 'nullable|array',
            'photo_urls.*' => 'nullable|url',
            'contact_name' => 'required|string|max:255',
            'contact_phone' => 'required|string|max:50',
            'contact_whatsapp' => 'nullable|string|max:50',
            'listed_by' => 'nullable|in:owner,agent,builder',
            'is_draft' => 'nullable|boolean',
        ]);

        $mediaList = [];

        // 1. Process uploaded files
        if ($request->hasFile('photos')) {
            $uploadDir = public_path('uploads/properties');
            if (! file_exists($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            foreach ($request->file('photos') as $photo) {
                if ($photo && $photo->isValid()) {
                    $fileName = 'prop_' . time() . '_' . Str::random(8) . '.' . $photo->getClientOriginalExtension();
                    $photo->move($uploadDir, $fileName);
                    $mediaList[] = [
                        'path' => 'uploads/properties/' . $fileName,
                        'url' => asset('uploads/properties/' . $fileName),
                        'type' => 'image',
                        'is_primary' => count($mediaList) === 0,
                    ];
                }
            }
        }

        // 2. Process external photo URLs if provided
        if (!empty($validated['photo_urls'])) {
            foreach ($validated['photo_urls'] as $url) {
                if (!empty($url)) {
                    $mediaList[] = [
                        'path' => $url,
                        'url' => $url,
                        'type' => 'image',
                        'is_primary' => count($mediaList) === 0,
                    ];
                }
            }
        }

        // 3. Fallback placeholder if no images provided
        if (empty($mediaList)) {
            $mediaList[] = [
                'path' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80',
                'url' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80',
                'type' => 'image',
                'is_primary' => true,
            ];
        }

        // 4. Video media
        if (!empty($validated['video_url'])) {
            $mediaList[] = [
                'path' => $validated['video_url'],
                'url' => $validated['video_url'],
                'type' => 'video',
                'is_primary' => false,
            ];
        }

        // Specifications
        $specifications = [
            'kitchens' => $validated['kitchens'] ?? 1,
            'floors' => $validated['floors'] ?? 'Double Storey',
            'parking_spaces' => $validated['parking_spaces'] ?? 2,
            'video_url' => $validated['video_url'] ?? null,
            'contact_name' => $validated['contact_name'],
            'contact_phone' => $validated['contact_phone'],
            'contact_whatsapp' => $validated['contact_whatsapp'] ?? $validated['contact_phone'],
            'listed_by' => $validated['listed_by'] ?? 'owner',
            'city' => $validated['city'] ?? 'Lahore',
        ];

        $submissionData = array_merge($validated, [
            'features' => $validated['features'] ?? [],
            'specifications' => $specifications,
            'media' => $mediaList,
        ]);

        $user = Auth::user();
        $company = $user?->company_id ? $user->company : null;

        if ($request->boolean('is_draft')) {
            $property = $submissionService->saveDraft($submissionData, user: $user, company: $company);
            session(['just_submitted_property_id' => $property->id]);

            return redirect('/properties/' . $property->slug)
                ->with('success', "Listing saved as Draft (Code: {$property->unique_code}). You can review and publish it whenever you are ready.");
        }

        $property = $submissionService->submit($submissionData, user: $user, company: $company);
        session(['just_submitted_property_id' => $property->id]);

        return redirect('/properties/' . $property->slug)
            ->with('success', "🎉 Your property '{$property->title}' (Code: {$property->unique_code}) was submitted successfully! It is now pending verification by our moderation team before appearing publicly.");
    }

    /**
     * Public Single Property Details Page.
     */
    public function propertyDetail(string $slug)
    {
        $query = Property::withoutGlobalScope(TenantScope::class)
            ->with(['location.parent.parent', 'media', 'amenities', 'company', 'assignedAgent']);

        if (Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isPlatformManager())) {
            $property = $query->where('slug', $slug)->first();
        } elseif (Auth::check()) {
            $property = $query->where('slug', $slug)
                ->where(function ($q) {
                    $q->whereIn('moderation_status', [ModerationStatus::APPROVED->value, ModerationStatus::PUBLISHED->value])
                      ->orWhere('creator_user_id', Auth::id())
                      ->orWhere('assigned_agent_id', Auth::id());
                })
                ->first();
        } else {
            $submittedId = session('just_submitted_property_id');
            $property = $query->where('slug', $slug)
                ->where(function ($q) use ($submittedId) {
                    $q->whereIn('moderation_status', [ModerationStatus::APPROVED->value, ModerationStatus::PUBLISHED->value]);
                    if ($submittedId) {
                        $q->orWhere('id', $submittedId);
                    }
                })
                ->first();
        }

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
     * Handle Public Property Report Submission.
     */
    public function submitPropertyReport(Request $request, int $id)
    {
        $property = Property::publicMarketplace()->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|in:fake_listing,sold_already,wrong_location,wrong_price,suspicious_fraud,duplicate,other',
            'details' => 'nullable|string|max:1000',
            'reporter_name' => 'nullable|string|max:255',
            'reporter_email' => 'nullable|email|max:255',
            'reporter_phone' => 'nullable|string|max:50',
        ]);

        \App\Models\PropertyReport::create([
            'property_id' => $property->id,
            'reporter_user_id' => Auth::id(),
            'reporter_name' => $validated['reporter_name'] ?? Auth::user()?->name,
            'reporter_email' => $validated['reporter_email'] ?? Auth::user()?->email,
            'reporter_phone' => $validated['reporter_phone'] ?? Auth::user()?->phone,
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Thank you for reporting this listing. Our moderation team will investigate.');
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
     * B2B Agency CRM Workspace (Demo or Specific Tenant).
     */
    public function workspace(Request $request, EmployeeWorkReportService $reportService)
    {
        $user = Auth::user();
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPlatformManager() || $user->roles()->where('slug', 'super_admin')->exists());

        if ($isSuperAdmin) {
            // Super Admin can inspect ANY agency workspace
            $inspectId = session('super_admin_inspecting_agency_id') ?? $request->input('tenant_id');
            if ($inspectId) {
                $company = Company::findOrFail($inspectId);
                session([
                    'super_admin_inspecting_agency_id' => $company->id,
                    'super_admin_inspecting_agency_name' => $company->name,
                    'super_admin_inspecting_agency_code' => $company->agency_code,
                ]);
            } else {
                $savedId = session('super_admin_inspecting_agency_id');
                $company = ($savedId ? Company::find($savedId) : null)
                    ?? Company::where('slug', 'apex-properties')->first()
                    ?? Company::first();
            }
            $allAgencies = Company::where('is_active', true)->orderBy('name')->get();
        } elseif ($user && $user->company_id) {
            // Agency user / owner - strictly restricted to their own agency workspace
            $company = $user->company ?? Company::findOrFail($user->company_id);

            if ($request->has('tenant_id') && (int)$request->input('tenant_id') !== (int)$user->company_id) {
                abort(403, 'Unauthorized access: You cannot view or access another agency workspace.');
            }
            $allAgencies = collect();
        } elseif ($request->has('tenant_id')) {
            $company = Company::findOrFail($request->input('tenant_id'));
            $allAgencies = collect();
        } else {
            $company = Company::where('slug', 'apex-properties')->first() ?? Company::first();
            $allAgencies = collect();
        }

        // If agency is suspended and not inspected by Super Admin, restrict access
        if ($company && (! $company->is_active || $company->status === 'suspended') && ! session('super_admin_inspecting_agency_id')) {
            abort(403, 'This agency workspace is currently suspended. Please contact platform administration.');
        }

        $stages = PipelineStage::where('company_id', $company->id)
            ->with(['leads.assignedAgent', 'leads.property'])
            ->orderBy('order_index')
            ->get();

        $properties = Property::where('company_id', $company->id)->latest()->get();
        $deals = Deal::where('company_id', $company->id)->with(['agent', 'installments'])->latest()->get();
        $staff = User::withoutGlobalScopes()->where('company_id', $company->id)->with('roles')->get();

        $totalIncome = FinancialTransaction::where('company_id', $company->id)->where('type', 'income')->sum('amount');
        $totalExpense = FinancialTransaction::where('company_id', $company->id)->where('type', 'expense')->sum('amount');

        $startDate = $request->input('start_date', now()->subDays(13)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $selectedEmployeeId = $request->input('employee_id') ? (int) $request->input('employee_id') : null;
        $analytics = $reportService->agencyAnalytics($company, $startDate, $endDate, $selectedEmployeeId);

        return view('workspace.dashboard', compact(
            'company',
            'stages',
            'properties',
            'deals',
            'staff',
            'totalIncome',
            'totalExpense',
            'isSuperAdmin',
            'allAgencies',
            'startDate',
            'endDate',
            'analytics'
        ));
    }

    /**
     * Super Admin Platform Control Center.
     */
    public function admin()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (! $user->isSuperAdmin() && ! $user->isPlatformManager() && ! $user->isSupportAdmin()) {
                abort(403, 'Forbidden. Super Admin privileges required.');
            }
        }

        $companies = Company::with(['owner', 'activeSubscription.package'])->withCount(['properties', 'users'])->latest()->take(8)->get();
        $pendingProperties = Property::pendingModeration()->with(['location', 'company'])->latest()->take(6)->get();
        $packages = Package::all();

        // 12 Required Platform KPI Summary Cards
        $stats = [
            'total_agencies' => Company::count(),
            'active_agencies' => Company::where('is_active', true)->where('status', 'active')->count(),
            'suspended_agencies' => Company::where('status', 'suspended')->orWhere('is_active', false)->count(),
            'total_agency_users' => User::withoutGlobalScopes()->whereNotNull('company_id')->count(),
            'total_leads' => Lead::withoutGlobalScopes()->count(),
            'unassigned_leads' => Lead::withoutGlobalScopes()->whereNull('company_id')->count(),
            'assigned_leads' => Lead::withoutGlobalScopes()->whereNotNull('company_id')->count(),
            'in_progress_leads' => Lead::withoutGlobalScopes()->whereIn('status', [
                \App\Enums\LeadStatus::ASSIGNED,
                \App\Enums\LeadStatus::CONTACT_ATTEMPTED,
                \App\Enums\LeadStatus::CONTACTED,
                \App\Enums\LeadStatus::INTERESTED,
                \App\Enums\LeadStatus::FOLLOW_UP_REQUIRED,
                \App\Enums\LeadStatus::MEETING_SCHEDULED,
                \App\Enums\LeadStatus::SITE_VISIT,
                \App\Enums\LeadStatus::NEGOTIATION,
                \App\Enums\LeadStatus::BOOKING,
            ])->count(),
            'converted_leads' => Lead::withoutGlobalScopes()->where('status', \App\Enums\LeadStatus::CLOSED_WON)->count(),
            'lost_leads' => Lead::withoutGlobalScopes()->whereIn('status', [
                \App\Enums\LeadStatus::LOST,
                \App\Enums\LeadStatus::NOT_INTERESTED,
            ])->count(),
            'total_properties' => Property::withoutGlobalScopes()->count(),
            'total_transactions' => Deal::withoutGlobalScopes()->count(),
        ];

        $mrr = \App\Models\Subscription::where('status', 'active')->sum('amount');
        if ($mrr == 0) {
            $mrr = \App\Models\Package::where('tier', 'premium')->value('monthly_price') ?? 35000;
        }

        $recentLeads = Lead::withoutGlobalScopes()->with(['company', 'assignedAgent'])->latest()->take(6)->get();

        return view('admin.dashboard', compact('companies', 'pendingProperties', 'packages', 'stats', 'mrr', 'recentLeads'));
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

    /**
     * Show Super Admin & Agency Web Login Screen.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->user_type === UserType::PLATFORM || $user->roles()->where('slug', 'super_admin')->exists()) {
                return redirect('/admin');
            }
            return redirect('/workspace');
        }

        return view('auth.login');
    }

    /**
     * Handle Web Login Authentication.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->user_type === UserType::PLATFORM || $user->roles()->where('slug', 'super_admin')->exists()) {
                return redirect()->intended('/admin');
            }

            if ($user->user_type === UserType::TENANT_STAFF) {
                return redirect()->intended('/workspace');
            }

            return redirect()->intended('/');
        }

        return back()->with('error', 'Invalid email or password. Please verify your credentials.')->withInput($request->only('email'));
    }

    /**
     * Handle Web Logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'You have been logged out successfully.');
    }

    /**
     * User Profile View.
     */
    public function profile()
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        return view('auth.profile');
    }

    /**
     * Update User Profile.
     */
    public function updateProfile(Request $request)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        /** @var User $user */
        $user = Auth::user();

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar_url'] = '/storage/' . $path;
        }

        $user->update($validated);

        \App\Services\Audit\AuditLogger::log(
            event: 'profile_updated',
            auditableType: User::class,
            auditableId: $user->id,
            description: "Profile information updated for {$user->email}."
        );

        return back()->with('success', 'Profile details updated successfully.');
    }

    /**
     * User Account Settings View.
     */
    public function settings()
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        return view('auth.settings');
    }

    /**
     * Update User Password.
     */
    public function updatePassword(Request $request)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($request->password),
        ]);

        \App\Services\Audit\AuditLogger::log(
            event: 'password_changed',
            auditableType: User::class,
            auditableId: $user->id,
            description: "Password changed by user {$user->email}."
        );

        return back()->with('success', 'Password updated successfully.');
    }
}

