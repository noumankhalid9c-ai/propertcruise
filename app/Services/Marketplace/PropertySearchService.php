<?php

namespace App\Services\Marketplace;

use App\Enums\AreaUnit;
use App\Models\Location;
use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PropertySearchService
{
    /**
     * Executes advanced marketplace query with multi-faceted Lahore real estate filters.
     */
    public function search(Request $request, int $perPage = 18): LengthAwarePaginator
    {
        $query = Property::publicMarketplace()
            ->with(['location', 'primaryImage', 'company:id,name,slug,logo_url,phone,whatsapp,city', 'amenities']);

        // 1. Purpose filter (for_sale, for_rent, etc.)
        if ($request->filled('purpose')) {
            $query->where('purpose', $request->query('purpose'));
        }

        // 2. Property Type filter (house, flat, residential_plot, commercial_plot, etc.)
        if ($request->filled('property_type')) {
            $type = $request->query('property_type');
            if (is_array($type)) {
                $query->whereIn('property_type', $type);
            } else {
                $query->where('property_type', $type);
            }
        }

        // 3. Hierarchical Location Expansion (e.g. Society -> all Phases -> all Blocks)
        if ($request->filled('location_id')) {
            $locationId = (int)$request->query('location_id');
            $locationIds = $this->resolveAllDescendantLocationIds($locationId);
            $query->whereIn('location_id', $locationIds);
        } elseif ($request->filled('location_slug')) {
            $loc = Location::where('slug', $request->query('location_slug'))->first();
            if ($loc) {
                $locationIds = $this->resolveAllDescendantLocationIds($loc->id);
                $query->whereIn('location_id', $locationIds);
            }
        }

        // 4. Price range (PKR)
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float)$request->query('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float)$request->query('max_price'));
        }

        // 5. Size Range in Marla / Kanal (Normalized to Square Feet for consistency)
        if ($request->filled('size_marla')) {
            // Exact size filter (e.g. 5 Marla, 10 Marla, 1 Kanal)
            $marla = (float)$request->query('size_marla');
            $sqft = $marla * 225;
            $tolerance = 20; // Allow slight tolerance in plotting
            $query->whereBetween('size_in_sqft', [$sqft - $tolerance, $sqft + $tolerance]);
        } else {
            if ($request->filled('min_marla')) {
                $minSqft = (float)$request->query('min_marla') * 225;
                $query->where('size_in_sqft', '>=', $minSqft);
            }
            if ($request->filled('max_marla')) {
                $maxSqft = (float)$request->query('max_marla') * 225;
                $query->where('size_in_sqft', '<=', $maxSqft);
            }
        }

        // 6. Bedrooms & Bathrooms
        if ($request->filled('bedrooms')) {
            $query->where('bedrooms', '>=', (int)$request->query('bedrooms'));
        }
        if ($request->filled('bathrooms')) {
            $query->where('bathrooms', '>=', (int)$request->query('bathrooms'));
        }

        // 7. Furnishing & Construction Status
        if ($request->filled('furnishing')) {
            $query->where('furnishing', $request->query('furnishing'));
        }
        if ($request->filled('construction_status')) {
            $query->where('construction_status', $request->query('construction_status'));
        }

        // 8. Amenities matching (e.g. Electricity, Sui Gas, Corner, Facing Park)
        if ($request->filled('amenities')) {
            $amenitySlugs = (array)$request->query('amenities');
            foreach ($amenitySlugs as $amenitySlug) {
                $query->whereHas('amenities', function ($q) use ($amenitySlug) {
                    $q->where('slug', $amenitySlug);
                });
            }
        }

        // 9. Verified & Featured options
        if ($request->boolean('verified_only')) {
            $query->where('is_verified', true);
        }

        // 10. Map Bounding Box (latitude / longitude bounds)
        if ($request->filled(['north_east_lat', 'north_east_lng', 'south_west_lat', 'south_west_lng'])) {
            $query->whereBetween('latitude', [(float)$request->query('south_west_lat'), (float)$request->query('north_east_lat')])
                  ->whereBetween('longitude', [(float)$request->query('south_west_lng'), (float)$request->query('north_east_lng')]);
        }

        // 11. Sorting
        $sort = $request->query('sort', 'featured');
        match($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'size_asc' => $query->orderBy('size_in_sqft', 'asc'),
            'size_desc' => $query->orderBy('size_in_sqft', 'desc'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        return $query->paginate($perPage);
    }

    /**
     * Resolves an ID and all nested child location IDs recursively (e.g. DHA -> Phase 6 -> Block J).
     */
    protected function resolveAllDescendantLocationIds(int $parentId): array
    {
        $ids = [$parentId];
        $children = Location::where('parent_id', $parentId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->resolveAllDescendantLocationIds($childId));
        }

        return array_unique($ids);
    }
}

