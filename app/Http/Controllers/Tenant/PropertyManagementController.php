<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePropertyRequest;
use App\Models\Property;
use App\Services\Marketplace\PropertySubmissionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyManagementController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected PropertySubmissionService $submissionService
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
            $query->where('moderation_status', $request->query('moderation_status'));
        }

        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ILIKE', "%{$search}%")
                  ->orWhere('unique_code', 'ILIKE', "%{$search}%");
            });
        }

        $properties = $query->latest()->paginate($request->query('per_page', 20));

        return $this->success($properties);
    }

    /**
     * Create new agency property (enforces package listing quota!).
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
     * Archive or delete property from inventory.
     */
    public function destroy(int $id): JsonResponse
    {
        $property = Property::findOrFail($id);
        $property->delete();

        return $this->success(null, 'Property removed from active inventory.');
    }
}

