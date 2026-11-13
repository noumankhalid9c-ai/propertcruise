<?php

namespace App\Http\Controllers\Public;

use App\Enums\AreaUnit;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Services\Subscription\QuotaManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicListingController extends Controller
{
    public function __construct(protected QuotaManager $quotaManager)
    {
    }

    /**
     * Browse public properties with filters (price range, purpose, size, location).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Property::publicMarketplace()
            ->with(['location', 'primaryImage', 'company:id,name,slug,logo_url,phone,whatsapp']);

        // Filter by purpose (for_sale, for_rent)
        if ($request->filled('purpose')) {
            $query->where('purpose', $request->query('purpose'));
        }

        // Filter by property type
        if ($request->filled('property_type')) {
            $query->where('property_type', $request->query('property_type'));
        }

        // Filter by location id (or society/phase)
        if ($request->filled('location_id')) {
            $locationId = (int)$request->query('location_id');
            $query->where(function ($q) use ($locationId) {
                $q->where('location_id', $locationId)
                  ->orWhereHas('location', function ($sub) use ($locationId) {
                      $sub->where('parent_id', $locationId);
                  });
            });
        }

        // Filter by price range
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float)$request->query('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float)$request->query('max_price'));
        }

        // Filter by size in Marla / Kanal (converted to sq ft)
        if ($request->filled('min_marla')) {
            $minSqft = (float)$request->query('min_marla') * 225;
            $query->where('size_in_sqft', '>=', $minSqft);
        }
        if ($request->filled('max_marla')) {
            $maxSqft = (float)$request->query('max_marla') * 225;
            $query->where('size_in_sqft', '<=', $maxSqft);
        }

        // Bedrooms / Bathrooms
        if ($request->filled('bedrooms')) {
            $query->where('bedrooms', (int)$request->query('bedrooms'));
        }

        // Sorting
        $sort = $request->query('sort', 'newest');
        match($sort) {
            'price_low' => $query->orderBy('price', 'asc'),
            'price_high' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        $properties = $query->paginate($request->query('per_page', 18));

        return $this->success($properties);
    }

    /**
     * Show single property details.
     */
    public function show(string $slug): JsonResponse
    {
        $property = Property::publicMarketplace()
            ->with(['location.parent.parent', 'media', 'company:id,name,slug,logo_url,phone,whatsapp,city'])
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->success($property);
    }

    /**
     * Send lead inquiry for a property.
     */
    public function enquire(Request $request, int $id): JsonResponse
    {
        $property = Property::publicMarketplace()->findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'message' => 'nullable|string|max:1000',
        ]);

        $company = $property->company;

        // If property belongs to an agency, verify if company can receive leads under quota
        if ($company) {
            $this->quotaManager->canReceiveLead($company, throw: false);
        }

        $lead = Lead::create([
            'company_id' => $company?->id,
            'property_id' => $property->id,
            'preferred_location_id' => $property->location_id,
            'customer_name' => $validated['customer_name'],
            'phone' => $validated['phone'],
            'whatsapp' => $validated['whatsapp'] ?? $validated['phone'],
            'email' => $validated['email'] ?? null,
            'source' => 'marketplace',
            'status' => 'new',
            'priority' => 'medium',
            'notes' => $validated['message'] ?? 'Inquiry sent from marketplace property page.',
            'assigned_at' => now(),
            'sla_expires_at' => now()->addHours(2), // 2-hour response SLA
        ]);

        if ($company) {
            $this->quotaManager->recordLeadAllocated($company);
        }

        return $this->success([
            'lead_id' => $lead->id,
            'status' => 'submitted',
        ], 'Your inquiry has been submitted to the listing agent. You will be contacted shortly.', 201);
    }
}
