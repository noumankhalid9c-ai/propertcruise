<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePropertyRequest;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\PropertyView;
use App\Services\Marketplace\PropertySearchService;
use App\Services\Marketplace\PropertySubmissionService;
use App\Services\Subscription\QuotaManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicListingController extends Controller
{
    public function __construct(
        protected PropertySearchService $searchService,
        protected PropertySubmissionService $submissionService,
        protected QuotaManager $quotaManager
    ) {
    }

    /**
     * Search public marketplace listings using multi-faceted filters.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int)$request->query('per_page', 18);
        $results = $this->searchService->search($request, $perPage);

        return $this->success($results);
    }

    /**
     * Show single property details, record view, and attach SEO meta.
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $property = Property::publicMarketplace()
            ->with([
                'location.parent.parent',
                'media',
                'amenities',
                'company:id,name,slug,logo_url,phone,whatsapp,city',
                'assignedAgent:id,name,email,phone,whatsapp,avatar_url',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        // Asynchronously record unique property view
        PropertyView::create([
            'property_id' => $property->id,
            'user_id' => $request->user()?->id,
            'ip_address' => $request->ip(),
        ]);

        // Find Similar Properties in the same society / price range
        $similarProperties = Property::publicMarketplace()
            ->where('id', '!=', $property->id)
            ->where('location_id', $property->location_id)
            ->where('purpose', $property->purpose->value)
            ->with(['location', 'primaryImage'])
            ->limit(4)
            ->get();

        return $this->success([
            'property' => $property,
            'seo' => $property->toSeoMeta(),
            'views_count' => $property->views()->count(),
            'similar_properties' => $similarProperties,
        ]);
    }

    /**
     * Public B2C user property submission (Direct homeowner submission for moderation).
     */
    public function submitListing(CreatePropertyRequest $request): JsonResponse
    {
        $user = $request->user();
        $property = $this->submissionService->submit($request->validated(), user: $user);

        return $this->success([
            'property_id' => $property->id,
            'unique_code' => $property->unique_code,
            'moderation_status' => $property->moderation_status->value,
        ], 'Property submitted successfully! It is now pending verification by our moderation team.', 201);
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
            'sla_expires_at' => now()->addHours(2),
        ]);

        if ($company) {
            $this->quotaManager->recordLeadAllocated($company);
        }

        return $this->success([
            'lead_id' => $lead->id,
            'status' => 'submitted',
        ], 'Your inquiry has been submitted to the agent. You will be contacted shortly.', 201);
    }

    /**
     * Report suspicious or fraudulent listing.
     */
    public function report(Request $request, int $id): JsonResponse
    {
        $property = Property::publicMarketplace()->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|in:fake_listing,sold_already,wrong_location,wrong_price,suspicious_fraud,duplicate,other',
            'details' => 'nullable|string|max:1000',
            'reporter_name' => 'nullable|string|max:255',
            'reporter_email' => 'nullable|email|max:255',
            'reporter_phone' => 'nullable|string|max:50',
            'evidence_attachment' => 'nullable|string|max:255',
        ]);

        $report = PropertyReport::create([
            'property_id' => $property->id,
            'reporter_user_id' => $request->user()?->id,
            'reporter_name' => $validated['reporter_name'] ?? $request->user()?->name,
            'reporter_email' => $validated['reporter_email'] ?? $request->user()?->email,
            'reporter_phone' => $validated['reporter_phone'] ?? $request->user()?->phone,
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'evidence_attachment' => $validated['evidence_attachment'] ?? null,
            'status' => 'pending',
        ]);

        return $this->success($report, 'Thank you for reporting this listing. Our trust & safety team will review it promptly.');
    }
}
