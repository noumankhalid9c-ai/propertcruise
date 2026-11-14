<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePropertyRequest;
use App\Models\Property;
use App\Services\Marketplace\PropertyModerationService;
use App\Services\Marketplace\PropertySubmissionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyManagementController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PropertySubmissionService $submissionService,
        protected PropertyModerationService $moderationService
    ) {
    }

    /**
     * List agency inventory (automatically scoped to tenant via BelongsToTenant).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Property::with(['location', 'primaryImage', 'assignedAgent']);

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('is_public')) {
            $query->where('is_public', $request->boolean('is_public'));
        }

        if ($request->has('moderation_status')) {
            $status = $request->query('moderation_status');
            if ($status === 'pending') {
                $query->whereIn('moderation_status', [ModerationStatus::PENDING->value, ModerationStatus::PENDING_APPROVAL->value]);
            } else {
                $query->where('moderation_status', $status);
            }
        }

        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('unique_code', 'LIKE', "%{$search}%");
            });
        }

        $properties = $query->latest()->paginate($request->query('per_page', 20));

        return $this->success($properties);
    }

    /**
     * Create new agency property and submit for moderation.
     */
    public function store(CreatePropertyRequest $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $user = $request->user();

        $property = $this->submissionService->submit(
            data: $request->validated(),
            user: $user,
            company: $company
        );

        return $this->success(
            $property->load(['location', 'media']),
            'Property added to agency inventory and submitted for marketplace review.',
            201
        );
    }

    /**
     * Save property as Draft without submitting for moderation.
     */
    public function saveDraft(CreatePropertyRequest $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();
        $user = $request->user();

        $property = $this->submissionService->saveDraft(
            data: $request->validated(),
            user: $user,
            company: $company
        );

        return $this->success(
            $property->load(['location', 'media']),
            'Property saved as draft.',
            201
        );
    }

    /**
     * Submit an existing Draft property for approval.
     */
    public function submitDraft(int $id): JsonResponse
    {
        $property = Property::findOrFail($id);

        if (!$property->isDraft()) {
            return $this->error('Only draft properties can be submitted.', 422);
        }

        $property = $this->submissionService->submitDraft($property, request()->user());

        return $this->success($property, 'Draft property submitted for moderation approval.');
    }

    /**
     * Resubmit an edited property after rejection.
     */
    public function resubmit(Request $request, int $id): JsonResponse
    {
        $property = Property::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:1',
            'features' => 'nullable|array',
            'address_details' => 'nullable|string|max:500',
        ]);

        $property = $this->moderationService->resubmit($property, $validated, $request->user());

        return $this->success($property->fresh(['moderationReviews']), 'Property resubmitted for review.');
    }

    /**
     * Show single property from agency inventory.
     */
    public function show(int $id): JsonResponse
    {
        $property = Property::with(['location', 'media', 'amenities', 'assignedAgent', 'moderationReviews'])
            ->findOrFail($id);

        return $this->success($property);
    }

    /**
     * Update agency property details.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $property = Property::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:1',
            'status' => 'sometimes|in:available,reserved,under_negotiation,booked,sold,rented,unavailable',
            'is_public' => 'sometimes|boolean',
            'assigned_agent_id' => 'nullable|exists:users,id',
            'features' => 'nullable|array',
            'address_details' => 'nullable|string|max:500',
        ]);

        $property->update($validated);

        return $this->success($property->fresh(), 'Property updated successfully.');
    }

    /**
     * Archive property from active inventory.
     */
    public function archive(int $id): JsonResponse
    {
        $property = Property::findOrFail($id);
        $this->moderationService->archive($property, request()->user());

        return $this->success($property->fresh(), 'Property archived successfully.');
    }

    /**
     * Archive or delete property from inventory.
     */
    public function destroy(int $id): JsonResponse
    {
        $property = Property::findOrFail($id);
        $property->delete();

        return $this->success(null, 'Property removed from active inventory.');
    }
}
