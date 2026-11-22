<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\PackageTier;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyDomain;
use App\Models\Lead;
use App\Models\Package;
use App\Models\PipelineStage;
use App\Models\Property;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Agency\AgencyWorkspaceCloningService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgencyManagementWebController extends Controller
{
    /**
     * Display a paginated, filterable list of all registered agencies.
     */
    public function index(Request $request): View
    {
        $query = Company::with(['owner', 'activeSubscription.package'])
            ->withCount(['properties', 'users'])
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('agency_code', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true)->where('status', 'active');
            } elseif ($status === 'suspended') {
                $query->where(function ($q) {
                    $q->where('status', 'suspended')->orWhere('is_active', false);
                });
            } elseif ($status === 'verified') {
                $query->where('is_verified', true);
            }
        }

        if ($city = $request->input('city')) {
            $query->where('city', $city);
        }

        $agencies = $query->paginate(15)->withQueryString();

        // Attach lead counts per company
        $leadCounts = Lead::withoutGlobalScopes()
            ->whereNotNull('company_id')
            ->select('company_id', DB::raw('count(*) as total_leads'))
            ->groupBy('company_id')
            ->pluck('total_leads', 'company_id');

        $packages = Package::all();
        $totalAgencies = Company::count();
        $activeAgencies = Company::where('is_active', true)->where('status', 'active')->count();
        $suspendedAgencies = Company::where('status', 'suspended')->orWhere('is_active', false)->count();

        return view('admin.agencies.index', compact(
            'agencies',
            'leadCounts',
            'packages',
            'totalAgencies',
            'activeAgencies',
            'suspendedAgencies'
        ));
    }

    /**
     * Show agency creation and cloning form.
     */
    public function create(): View
    {
        $packages = Package::all();
        $existingAgencies = Company::where('is_active', true)->orderBy('name')->get();

        return view('admin.agencies.create', compact('packages', 'existingAgencies'));
    }

    /**
     * Store new agency (manual creation or cloned workspace).
     */
    public function store(Request $request, AgencyWorkspaceCloningService $cloningService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_business_name' => 'nullable|string|max:255',
            'business_registration_number' => 'nullable|string|max:100',
            'city' => 'required|string|max:100',
            'address' => 'nullable|string|max:500',
            'phone' => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'required|email|max:255',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:1000',
            'package_id' => 'required|exists:packages,id',
            'primary_color' => 'nullable|string|max:10',

            // Owner Details
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|max:255',
            'owner_phone' => 'nullable|string|max:50',
            'owner_password' => 'nullable|string|min:6',

            // Cloning Parameters
            'clone_from_agency_id' => 'nullable|exists:companies,id',
            'copy_pipeline_stages' => 'nullable|boolean',
            'copy_custom_roles' => 'nullable|boolean',
            'copy_commission_rules' => 'nullable|boolean',
            'copy_workspace_settings' => 'nullable|boolean',
        ]);

        /** @var User $admin */
        $admin = Auth::user();

        if (!empty($validated['clone_from_agency_id'])) {
            // WORKSPACE CLONING WORKFLOW
            $sourceAgency = Company::findOrFail($validated['clone_from_agency_id']);
            $copyOptions = [
                'pipeline_stages' => !empty($validated['copy_pipeline_stages']),
                'custom_roles' => !empty($validated['copy_custom_roles']),
                'commission_rules' => !empty($validated['copy_commission_rules']),
                'workspace_settings' => !empty($validated['copy_workspace_settings']),
            ];

            $result = $cloningService->cloneAgency($sourceAgency, $validated, $copyOptions, $admin);

            $passwordUsed = !empty($validated['owner_password']) ? $validated['owner_password'] : 'password';
            session()->flash('agency_created_credentials', [
                'agency_name' => $result['company']->name,
                'agency_code' => $result['company']->agency_code,
                'username' => $result['company']->owner?->email ?? $validated['owner_email'],
                'password' => $passwordUsed,
            ]);

            return redirect()->route('admin.agencies.show', $result['company']->id)
                ->with('success', "Workspace successfully cloned from '{$sourceAgency->name}'! New Agency ID: {$result['company']->agency_code}. Owner Username: {$validated['owner_email']}");
        }

        // STANDARD MANUAL CREATION WORKFLOW
        $company = DB::transaction(function () use ($validated, $admin) {
            $slug = Str::slug($validated['name']);
            if (Company::where('slug', $slug)->exists()) {
                $slug .= '-' . mt_rand(100, 999);
            }

            $lastId = (int)(Company::withTrashed()->max('id') ?? 0);
            $agencyCode = 'PC-' . str_pad((string)($lastId + 1), 3, '0', STR_PAD_LEFT);

            $company = Company::create([
                'agency_code' => $agencyCode,
                'name' => $validated['name'],
                'legal_business_name' => $validated['legal_business_name'] ?? null,
                'registered_business_name' => $validated['legal_business_name'] ?? null,
                'business_registration_number' => $validated['business_registration_number'] ?? null,
                'slug' => $slug,
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'whatsapp' => $validated['whatsapp'] ?? $validated['phone'],
                'website' => $validated['website'] ?? null,
                'description' => $validated['description'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'],
                'primary_color' => $validated['primary_color'] ?? '#0d6efd',
                'is_active' => true,
                'is_verified' => false,
                'status' => 'active',
            ]);

            // Domain
            $baseDomain = config('app.base_domain', 'propertcruise.test');
            CompanyDomain::create([
                'company_id' => $company->id,
                'domain' => "{$slug}.{$baseDomain}",
                'is_primary' => true,
                'is_verified' => true,
            ]);

            // Subscription
            $package = Package::findOrFail($validated['package_id']);
            Subscription::create([
                'company_id' => $company->id,
                'package_id' => $package->id,
                'status' => SubscriptionStatus::TRIAL,
                'billing_interval' => 'monthly',
                'amount' => $package->monthly_price,
                'currency' => 'PKR',
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays(14),
                'ends_at' => now()->addDays(14),
            ]);

            // Owner User
            $ownerEmail = $validated['owner_email'];
            $owner = User::withoutGlobalScopes()->where('email', $ownerEmail)->first();
            if (!$owner) {
                $owner = User::withoutGlobalScopes()->create([
                    'company_id' => $company->id,
                    'user_type' => UserType::TENANT_STAFF,
                    'name' => $validated['owner_name'],
                    'email' => $ownerEmail,
                    'password' => Hash::make($validated['owner_password'] ?? 'password'),
                    'phone' => $validated['owner_phone'] ?? $validated['phone'],
                    'designation' => 'Principal / Agency Owner',
                    'department' => 'Executive',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
            } else {
                $owner->update([
                    'company_id' => $company->id,
                    'user_type' => UserType::TENANT_STAFF,
                ]);
            }

            $company->update(['owner_id' => $owner->id]);

            $ownerRole = Role::firstOrCreate(
                ['slug' => UserRole::COMPANY_OWNER->value, 'company_id' => null],
                [
                    'name' => 'Company Owner',
                    'is_system' => true,
                    'description' => 'Full administrative control over agency workspace.',
                ]
            );
            $owner->roles()->syncWithoutDetaching([$ownerRole->id]);

            // Seed Standard 13-stage CRM Pipeline
            $stages = [
                ['name' => 'New Lead', 'slug' => 'new', 'color' => '#0d6efd', 'order_index' => 1, 'is_default' => true, 'sla_hours' => 2],
                ['name' => 'Assigned', 'slug' => 'assigned', 'color' => '#6f42c1', 'order_index' => 2, 'sla_hours' => 4],
                ['name' => 'Contact Attempted', 'slug' => 'contact-attempted', 'color' => '#fd7e14', 'order_index' => 3, 'sla_hours' => 6],
                ['name' => 'Contacted', 'slug' => 'contacted', 'color' => '#20c997', 'order_index' => 4, 'sla_hours' => 12],
                ['name' => 'Interested', 'slug' => 'interested', 'color' => '#198754', 'order_index' => 5],
                ['name' => 'Follow-up Required', 'slug' => 'follow-up-required', 'color' => '#ffc107', 'order_index' => 6, 'sla_hours' => 24],
                ['name' => 'Meeting Scheduled', 'slug' => 'meeting-scheduled', 'color' => '#0dcaf0', 'order_index' => 7],
                ['name' => 'Site Visit', 'slug' => 'site-visit', 'color' => '#6610f2', 'order_index' => 8],
                ['name' => 'Negotiation', 'slug' => 'negotiation', 'color' => '#d63384', 'order_index' => 9],
                ['name' => 'Booking', 'slug' => 'booking', 'color' => '#055160', 'order_index' => 10],
                ['name' => 'Closed Won', 'slug' => 'closed-won', 'color' => '#198754', 'order_index' => 11, 'is_won' => true],
                ['name' => 'Lost', 'slug' => 'lost', 'color' => '#dc3545', 'order_index' => 12, 'is_lost' => true],
                ['name' => 'Not Interested', 'slug' => 'not-interested', 'color' => '#6c757d', 'order_index' => 13, 'is_lost' => true],
            ];

            foreach ($stages as $stage) {
                PipelineStage::create(array_merge($stage, ['company_id' => $company->id]));
            }

            // Defaults
            $company->setSetting('default_currency', 'PKR');
            $company->setSetting('default_area_unit', 'marla');
            $company->setSetting('timezone', 'Asia/Karachi');
            $company->setSetting('lead_response_sla_hours', '2');

            AuditLogger::log(
                event: 'agency_created_by_super_admin',
                auditableType: Company::class,
                auditableId: $company->id,
                newValues: ['name' => $company->name, 'agency_code' => $company->agency_code],
                description: "Super Admin {$admin->name} created agency {$company->name} ({$company->agency_code})."
            );

            return $company;
        });

        $passwordUsed = !empty($validated['owner_password']) ? $validated['owner_password'] : 'password';
        session()->flash('agency_created_credentials', [
            'agency_name' => $company->name,
            'agency_code' => $company->agency_code,
            'username' => $company->owner?->email ?? $validated['owner_email'],
            'password' => $passwordUsed,
        ]);

        return redirect()->route('admin.agencies.show', $company->id)
            ->with('success', "New agency '{$company->name}' created successfully with Agency ID {$company->agency_code}! Owner Username: {$validated['owner_email']}");
    }

    /**
     * Show detailed agency profile, owner credentials, and workspace status.
     */
    public function show(int $id): View
    {
        $agency = Company::with([
            'owner',
            'domains',
            'activeSubscription.package',
            'users.roles',
            'pipelineStages',
        ])->findOrFail($id);

        $propertiesCount = Property::withoutGlobalScopes()->where('company_id', $agency->id)->count();
        $leadsCount = Lead::withoutGlobalScopes()->where('company_id', $agency->id)->count();

        $leadsSummary = [
            'total' => $leadsCount,
            'new' => Lead::withoutGlobalScopes()->where('company_id', $agency->id)->where('status', 'new')->count(),
            'site_visit' => Lead::withoutGlobalScopes()->where('company_id', $agency->id)->where('status', 'site_visit')->count(),
            'closed_won' => Lead::withoutGlobalScopes()->where('company_id', $agency->id)->where('status', 'closed_won')->count(),
            'lost' => Lead::withoutGlobalScopes()->where('company_id', $agency->id)->where('status', 'lost')->count(),
        ];

        return view('admin.agencies.show', compact('agency', 'propertiesCount', 'leadsCount', 'leadsSummary'));
    }

    /**
     * Show agency edit form.
     */
    public function edit(int $id): View
    {
        $agency = Company::with(['owner', 'activeSubscription.package'])->findOrFail($id);
        $packages = Package::all();

        return view('admin.agencies.edit', compact('agency', 'packages'));
    }

    /**
     * Update agency details.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $agency = Company::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_business_name' => 'nullable|string|max:255',
            'business_registration_number' => 'nullable|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'website' => 'nullable|url|max:255',
            'city' => 'required|string|max:100',
            'address' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:1000',
            'primary_color' => 'nullable|string|max:10',
            'status' => 'required|in:active,suspended,deactivated',
        ]);

        $isActive = ($validated['status'] === 'active');

        $agency->update(array_merge($validated, ['is_active' => $isActive]));

        AuditLogger::log(
            event: 'agency_updated',
            auditableType: Company::class,
            auditableId: $agency->id,
            newValues: $validated,
            description: "Agency '{$agency->name}' details updated by " . Auth::user()->name . "."
        );

        return redirect()->route('admin.agencies.show', $agency->id)
            ->with('success', "Agency '{$agency->name}' updated successfully.");
    }

    /**
     * Update agency operational status (Activate, Suspend, Deactivate).
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $agency = Company::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:active,suspended,deactivated',
            'reason' => 'nullable|string|max:500',
        ]);

        $status = $validated['status'];
        $isActive = ($status === 'active');

        $agency->update([
            'status' => $status,
            'is_active' => $isActive,
        ]);

        AuditLogger::log(
            event: "agency_status_{$status}",
            auditableType: Company::class,
            auditableId: $agency->id,
            newValues: ['status' => $status, 'is_active' => $isActive, 'reason' => $validated['reason'] ?? null],
            description: "Agency '{$agency->name}' ({$agency->agency_code}) marked as {$status} by " . Auth::user()->name . "."
        );

        $message = match ($status) {
            'active' => "Agency '{$agency->name}' is now ACTIVE and workspace access restored.",
            'suspended' => "Agency '{$agency->name}' has been SUSPENDED. Staff cannot access workspace.",
            'deactivated' => "Agency '{$agency->name}' has been DEACTIVATED.",
        };

        return back()->with('success', $message);
    }

    /**
     * Soft delete an agency.
     */
    public function destroy(int $id): RedirectResponse
    {
        $agency = Company::findOrFail($id);
        $name = $agency->name;
        $agency->delete();

        AuditLogger::log(
            event: 'agency_deleted',
            auditableType: Company::class,
            auditableId: $id,
            description: "Agency '{$name}' was deleted by " . Auth::user()->name . "."
        );

        return redirect()->route('admin.agencies.index')
            ->with('success', "Agency '{$name}' has been archived/deleted.");
    }

    /**
     * Super Admin workspace impersonation/inspection.
     */
    public function accessWorkspace(int $id): RedirectResponse
    {
        $agency = Company::findOrFail($id);
        $admin = Auth::user();

        // Store inspection state in session
        session([
            'super_admin_inspecting_agency_id' => $agency->id,
            'super_admin_inspecting_agency_name' => $agency->name,
            'super_admin_inspecting_agency_code' => $agency->agency_code,
        ]);

        AuditLogger::log(
            event: 'super_admin_workspace_inspection_started',
            auditableType: Company::class,
            auditableId: $agency->id,
            description: "Super Admin {$admin->name} initiated workspace inspection for {$agency->name} ({$agency->agency_code})."
        );

        return redirect()->route('workspace', ['tenant_id' => $agency->id])
            ->with('info', "Inspection Mode: Currently viewing {$agency->name}'s workspace as Super Admin.");
    }

    /**
     * Exit inspection mode and return to Super Admin console.
     */
    public function exitWorkspaceInspection(Request $request): RedirectResponse
    {
        $agencyId = session('super_admin_inspecting_agency_id');
        $agencyName = session('super_admin_inspecting_agency_name');

        session()->forget([
            'super_admin_inspecting_agency_id',
            'super_admin_inspecting_agency_name',
            'super_admin_inspecting_agency_code',
        ]);

        if (Auth::check()) {
            AuditLogger::log(
                event: 'super_admin_workspace_inspection_ended',
                auditableType: Company::class,
                auditableId: $agencyId,
                description: "Super Admin " . Auth::user()->name . " exited workspace inspection for {$agencyName}."
            );
        }

        return redirect()->route('admin.agencies.show', $agencyId ?? 1)
            ->with('success', "Exited workspace inspection for {$agencyName}. Returned to Super Admin console.");
    }

    /**
     * Reset or update agency owner/administrator login password.
     */
    public function resetOwnerPassword(Request $request, int $id): RedirectResponse
    {
        $agency = Company::findOrFail($id);

        $validated = $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $owner = $agency->owner;
        if (! $owner) {
            $owner = User::withoutGlobalScopes()->where('company_id', $agency->id)->first();
        }

        if (! $owner) {
            $owner = User::withoutGlobalScopes()->create([
                'company_id' => $agency->id,
                'user_type' => UserType::TENANT_STAFF,
                'name' => $agency->name . ' Admin',
                'email' => $agency->email,
                'password' => Hash::make($validated['password']),
                'phone' => $agency->phone,
                'designation' => 'Principal / Agency Owner',
                'department' => 'Executive',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $agency->update(['owner_id' => $owner->id]);

            $ownerRole = Role::firstOrCreate(
                ['slug' => UserRole::COMPANY_OWNER->value, 'company_id' => null],
                [
                    'name' => 'Company Owner',
                    'is_system' => true,
                    'description' => 'Full administrative control over agency workspace.',
                ]
            );
            $owner->roles()->syncWithoutDetaching([$ownerRole->id]);
        } else {
            $owner->update([
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);
        }

        /** @var User $admin */
        $admin = Auth::user();
        AuditLogger::log(
            event: 'agency_password_reset_by_super_admin',
            auditableType: User::class,
            auditableId: $owner->id,
            description: "Super Admin {$admin->name} reset login password for agency {$agency->name} ({$owner->email})."
        );

        return back()->with('success', "Login password for {$agency->name} (Username: {$owner->email}) has been updated successfully! The agency can now log in at /login with this password.");
    }
}

