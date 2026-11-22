<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModeratePropertyRequest;
use App\Models\Company;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Services\Agency\AgencyVerificationService;
use App\Services\Marketplace\PropertyModerationService;
use Illuminate\Http\Request;

class ModerationWebController extends Controller
{
    public function __construct(
        protected PropertyModerationService $moderationService,
        protected AgencyVerificationService $agencyVerificationService
    ) {
    }

    /**
     * Admin Moderation Dashboard with Summary Metric Cards and Queue.
     */
    public function index(Request $request)
    {
        $base = Property::withoutGlobalScopes();

        $stats = [
            'total_submitted' => (clone $base)->where('moderation_status', '!=', ModerationStatus::DRAFT->value)->count(),
            'pending_approval' => (clone $base)->whereIn('moderation_status', [ModerationStatus::PENDING->value, ModerationStatus::PENDING_APPROVAL->value])->count(),
            'approved' => (clone $base)->where('moderation_status', ModerationStatus::APPROVED->value)->count(),
            'published' => (clone $base)->where('moderation_status', ModerationStatus::PUBLISHED->value)->count(),
            'rejected' => (clone $base)->where('moderation_status', ModerationStatus::REJECTED->value)->count(),
            'expired' => (clone $base)->where(function ($q) {
                $q->where('moderation_status', ModerationStatus::EXPIRED->value)
                  ->orWhere(fn($sub) => $sub->whereNotNull('expires_at')->where('expires_at', '<=', now()));
            })->count(),
            'reported' => PropertyReport::where('status', 'pending')->count(),
            'potential_duplicates' => (clone $base)->whereNotNull('duplicate_of_property_id')
                ->where('is_duplicate_dismissed', false)
                ->count(),
        ];

        $query = Property::withoutGlobalScopes()
            ->with([
                'location',
                'primaryImage',
                'company:id,name,slug,is_verified,verification_status',
                'creator:id,name,email,phone,phone_verified_at,email_verified_at',
                'duplicateOf:id,unique_code,title,price,size,size_unit',
                'moderationReviews' => fn($q) => $q->latest()->limit(2),
            ])
            ->withCount(['reports' => fn($q) => $q->where('status', 'pending')]);

        // Status Filter
        if ($request->has('status') && $request->query('status') !== 'all') {
            $status = $request->query('status');
            if ($status === 'pending') {
                $query->whereIn('moderation_status', [ModerationStatus::PENDING->value, ModerationStatus::PENDING_APPROVAL->value]);
            } else {
                $query->where('moderation_status', $status);
            }
        }

        // Location Filter
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->query('location_id'));
        }

        // Company Filter
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->query('company_id'));
        }

        // Property Type Filter
        if ($request->filled('property_type')) {
            $query->where('property_type', $request->query('property_type'));
        }

        // Duplicate Filter
        if ($request->boolean('duplicates_only')) {
            $query->whereNotNull('duplicate_of_property_id')
                  ->where('is_duplicate_dismissed', false);
        }

        // Reported Filter
        if ($request->boolean('reported_only')) {
            $query->has('reports');
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('unique_code', 'LIKE', "%{$search}%")
                  ->orWhereHas('creator', function ($u) use ($search) {
                      $u->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('company', function ($c) use ($search) {
                      $c->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        $properties = $query->latest('submitted_at')->latest('id')->paginate(15)->withQueryString();
        $societies = Location::active()->where('type', 'society')->orderBy('name')->get();
        $companies = Company::orderBy('name')->get();

        return view('admin.moderation.index', compact('stats', 'properties', 'societies', 'companies'));
    }

    /**
     * Show Property Review Page with Full Media, Duplicate Inspection, and Action Controls.
     */
    public function show(int $id)
    {
        $property = Property::withoutGlobalScopes()
            ->with([
                'location.parent.parent',
                'media',
                'amenities',
                'company',
                'creator',
                'assignedAgent',
                'duplicateOf.location',
                'duplicateOf.primaryImage',
                'duplicateOf.creator',
                'moderationReviews.reviewer',
                'reports.reporter',
            ])
            ->findOrFail($id);

        return view('admin.moderation.review', compact('property'));
    }

    /**
     * Execute Moderation Action from Web View.
     */
    public function moderate(ModeratePropertyRequest $request, int $id)
    {
        $property = Property::withoutGlobalScopes()->findOrFail($id);
        $user = $request->user();
        $action = $request->input('action');

        match ($action) {
            'approve' => $this->moderationService->approve($property, $user, $request->input('notes')),
            'publish' => $this->moderationService->publish($property, $user, (int)$request->input('duration_days', 60)),
            'reject' => $this->moderationService->reject(
                $property,
                $user,
                $request->input('rejection_reason'),
                $request->input('notes', 'Listing does not meet quality standards.')
            ),
            'request_changes' => $this->moderationService->requestChanges(
                $property,
                $user,
                $request->input('notes', 'Please revise details.')
            ),
            'archive' => $this->moderationService->archive($property, $user, $request->input('notes')),
            'verify' => $this->moderationService->toggleVerifiedBadge($property, $user, true, $request->input('notes')),
            'unverify' => $this->moderationService->toggleVerifiedBadge($property, $user, false, $request->input('notes')),
            'mark_duplicate' => $this->moderationService->markAsDuplicate(
                $property,
                Property::withoutGlobalScopes()->findOrFail((int)$request->input('original_property_id')),
                $user,
                $request->input('notes')
            ),
            'dismiss_duplicate' => $this->moderationService->dismissDuplicate($property, $user, $request->input('notes')),
            'extend_expiry' => $this->moderationService->extendExpiry($property, $user, (int)$request->input('additional_days', 30)),
        };

        return back()->with('success', "Action '{$action}' performed successfully on property {$property->unique_code}.");
    }

    /**
     * Agency Verification Review Queue.
     */
    public function agencies(Request $request)
    {
        $query = Company::with(['verifiedBy', 'activeSubscription.package'])->withCount('properties');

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

        $agencies = $query->latest()->paginate(15)->withQueryString();

        return view('admin.moderation.agencies', compact('agencies'));
    }

    /**
     * Show single agency verification details.
     */
    public function agencyShow(int $id)
    {
        $agency = Company::with(['verifiedBy', 'activeSubscription.package', 'properties' => fn($q) => $q->latest()->limit(5)])
            ->withCount(['properties', 'users'])
            ->findOrFail($id);

        return view('admin.moderation.agency-show', compact('agency'));
    }

    /**
     * Verify Agency.
     */
    public function agencyVerify(Request $request, int $id)
    {
        $agency = Company::findOrFail($id);
        $this->agencyVerificationService->verifyAgency($agency, $request->user(), $request->input('notes'));

        return back()->with('success', "Agency '{$agency->name}' has been verified successfully!");
    }

    /**
     * Reject Agency Verification.
     */
    public function agencyReject(Request $request, int $id)
    {
        $request->validate(['reason' => 'required|string|min:3']);
        $agency = Company::findOrFail($id);
        $this->agencyVerificationService->rejectAgency($agency, $request->user(), $request->input('reason'));

        return back()->with('success', "Agency '{$agency->name}' verification was rejected.");
    }

    /**
     * Suspend Agency Verification.
     */
    public function agencySuspend(Request $request, int $id)
    {
        $request->validate(['reason' => 'required|string|min:3']);
        $agency = Company::findOrFail($id);
        $this->agencyVerificationService->suspendAgency($agency, $request->user(), $request->input('reason'));

        return back()->with('success', "Agency '{$agency->name}' verification was suspended.");
    }

    /**
     * Listing Reports Queue.
     */
    public function reports(Request $request)
    {
        $query = PropertyReport::with(['property.location', 'property.company', 'reporter', 'resolvedBy']);

        if ($request->has('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }

        $reports = $query->latest()->paginate(15)->withQueryString();

        return view('admin.moderation.reports', compact('reports'));
    }

    /**
     * Resolve Report.
     */
    public function resolveReport(Request $request, int $id)
    {
        $request->validate([
            'status' => 'required|in:reviewed,dismissed,action_taken',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $report = PropertyReport::findOrFail($id);
        $report->update([
            'status' => $request->input('status'),
            'admin_notes' => $request->input('admin_notes'),
            'resolved_by_user_id' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Report status updated successfully.');
    }
}

