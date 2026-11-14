<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModeratePropertyRequest;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Services\Marketplace\PropertyModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyModerationController extends Controller
{
    public function __construct(protected PropertyModerationService $moderationService)
    {
    }

    /**
     * Moderation summary metrics.
     */
    public function stats(): JsonResponse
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

        return $this->success($stats);
    }

    /**
     * Get property moderation queue with comprehensive filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Property::withoutGlobalScopes()
            ->with([
                'location',
                'primaryImage',
                'company:id,name,slug,is_verified,verification_status',
                'creator:id,name,email,phone,phone_verified_at,email_verified_at',
                'duplicateOf:id,unique_code,title,price,size,size_unit',
                'moderationReviews' => fn($q) => $q->latest()->limit(3),
            ])
            ->withCount(['reports' => fn($q) => $q->where('status', 'pending')]);

        // Filter by Status
        if ($request->has('status') && $request->input('status') !== 'all') {
            $status = $request->input('status');
            if ($status === 'pending') {
                $query->whereIn('moderation_status', [ModerationStatus::PENDING->value, ModerationStatus::PENDING_APPROVAL->value]);
            } else {
                $query->where('moderation_status', $status);
            }
        }

        // Filter by Location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->input('location_id'));
        }

        // Filter by Company
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->input('company_id'));
        }

        // Filter by Property Type
        if ($request->filled('property_type')) {
            $query->where('property_type', $request->input('property_type'));
        }

        // Filter by Duplicate flag
        if ($request->boolean('duplicates_only')) {
            $query->whereNotNull('duplicate_of_property_id')
                  ->where('is_duplicate_dismissed', false);
        }

        // Filter by Reported flag
        if ($request->boolean('reported_only')) {
            $query->has('reports');
        }

        // Universal Search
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

        $properties = $query->latest('submitted_at')->latest('id')->paginate($request->query('per_page', 25));

        return $this->success($properties);
    }

    /**
     * Backward-compatible pending queue endpoint.
     */
    public function pending(Request $request): JsonResponse
    {
        $request->merge(['status' => 'pending']);
        return $this->index($request);
    }

    /**
     * Show single property review workspace with all verification badges and duplicate details.
     */
    public function show(int $id): JsonResponse
    {
        $property = Property::withoutGlobalScopes()
            ->with([
                'location',
                'media',
                'amenities',
                'company',
                'creator',
                'assignedAgent',
                'duplicateOf.location',
                'duplicateOf.primaryImage',
                'moderationReviews.reviewer:id,name',
                'reports.reporter:id,name,email',
            ])
            ->findOrFail($id);

        $data = [
            'property' => $property,
            'badges' => [
                'is_property_verified' => $property->isPropertyVerified(),
                'is_phone_verified' => $property->isPhoneVerified(),
                'is_email_verified' => $property->isEmailVerified(),
                'is_agency_verified' => $property->isAgencyVerified(),
            ],
            'duplicate_details' => [
                'has_duplicate_warning' => !is_null($property->duplicate_of_property_id) && !$property->is_duplicate_dismissed,
                'similarity_score' => $property->duplicate_similarity_score,
                'is_dismissed' => $property->is_duplicate_dismissed,
                'matched_property' => $property->duplicateOf,
            ],
            'history' => $property->moderationReviews,
            'reports_count' => $property->reports()->count(),
        ];

        return $this->success($data);
    }

    /**
     * Perform moderation action on a property listing.
     */
    public function moderate(ModeratePropertyRequest $request, int $id): JsonResponse
    {
        $user = $request->user();

        // Enforce authorization: only platform admins or users with moderation permissions
        if ($user->company_id !== null && !$user->isSuperAdmin() && !$user->hasPermissionTo('properties.approve')) {
            abort(403, 'Unauthorized. Tenant company staff cannot perform platform moderation actions.');
        }

        $property = Property::withoutGlobalScopes()->findOrFail($id);
        $action = $request->input('action');

        match ($action) {
            'approve' => $this->moderationService->approve($property, $user, $request->input('notes')),
            'publish' => $this->moderationService->publish($property, $user, (int)$request->input('duration_days', 60)),
            'reject' => $this->moderationService->reject(
                $property,
                $user,
                $request->input('rejection_reason'),
                $request->input('notes', 'Listing does not adhere to platform quality guidelines.')
            ),
            'request_changes' => $this->moderationService->requestChanges(
                $property,
                $user,
                $request->input('notes', 'Please revise listing details and resubmit.')
            ),
            'archive' => $this->moderationService->archive($property, $user, $request->input('notes')),
            'verify' => $this->moderationService->toggleVerifiedBadge($property, $user, true, $request->input('notes')),
            'unverify' => $this->moderationService->toggleVerifiedBadge($property, $user, false, $request->input('notes')),
            'feature' => $this->moderationService->toggleFeatured($property, true),
            'unfeature' => $this->moderationService->toggleFeatured($property, false),
            'mark_duplicate' => $this->moderationService->markAsDuplicate(
                $property,
                Property::withoutGlobalScopes()->findOrFail((int)$request->input('original_property_id')),
                $user,
                $request->input('notes')
            ),
            'dismiss_duplicate' => $this->moderationService->dismissDuplicate($property, $user, $request->input('notes')),
            'extend_expiry' => $this->moderationService->extendExpiry($property, $user, (int)$request->input('additional_days', 30)),
        };

        return $this->success(
            $property->fresh(['moderationReviews', 'duplicateOf']),
            "Property moderation action '{$action}' applied successfully."
        );
    }

    /**
     * View reported listings queue.
     */
    public function reports(Request $request): JsonResponse
    {
        $query = PropertyReport::with(['property.location', 'property.company', 'reporter:id,name,email', 'resolvedBy:id,name']);

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        $reports = $query->latest()->paginate($request->query('per_page', 25));

        return $this->success($reports);
    }

    /**
     * Resolve or dismiss a reported property.
     */
    public function resolveReport(Request $request, int $id): JsonResponse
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

        return $this->success($report, 'Report status updated successfully.');
    }
}
