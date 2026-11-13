<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveSearchRequest;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\SavedSearch;
use App\Models\UserFavourite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserPreferenceController extends Controller
{
    /**
     * Toggle a property in user's favourites / wishlist.
     */
    public function toggleFavourite(Request $request, int $propertyId): JsonResponse
    {
        $user = $request->user();
        Property::publicMarketplace()->findOrFail($propertyId);

        $favourite = UserFavourite::where('user_id', $user->id)
            ->where('property_id', $propertyId)
            ->first();

        if ($favourite) {
            $favourite->delete();
            return $this->success(['is_favourited' => false], 'Removed from favourites.');
        }

        UserFavourite::create([
            'user_id' => $user->id,
            'property_id' => $propertyId,
        ]);

        return $this->success(['is_favourited' => true], 'Added to favourites.');
    }

    /**
     * Get authenticated user's favourited properties.
     */
    public function getFavourites(Request $request): JsonResponse
    {
        $user = $request->user();

        $properties = Property::publicMarketplace()
            ->whereHas('favourites', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with(['location', 'primaryImage', 'company:id,name,slug,phone,whatsapp'])
            ->latest('user_favourites.created_at')
            ->paginate(15);

        return $this->success($properties);
    }

    /**
     * Save search criteria for instant email / push alerts.
     */
    public function saveSearch(SaveSearchRequest $request): JsonResponse
    {
        $user = $request->user();

        $savedSearch = SavedSearch::create([
            'user_id' => $user->id,
            'name' => $request->input('name'),
            'criteria' => $request->input('criteria'),
            'email_alerts_enabled' => $request->boolean('email_alerts_enabled', true),
        ]);

        return $this->success($savedSearch, 'Search alert saved successfully.', 201);
    }

    /**
     * Get user's saved searches.
     */
    public function getSavedSearches(Request $request): JsonResponse
    {
        $searches = $request->user()->savedSearches()->latest()->get();
        return $this->success($searches);
    }

    /**
     * Delete a saved search.
     */
    public function deleteSavedSearch(Request $request, int $id): JsonResponse
    {
        $savedSearch = $request->user()->savedSearches()->findOrFail($id);
        $savedSearch->delete();

        return $this->success(null, 'Saved search removed.');
    }

    /**
     * Get user's recently viewed properties.
     */
    public function getRecentlyViewed(Request $request): JsonResponse
    {
        $user = $request->user();

        $propertyIds = PropertyView::where('user_id', $user->id)
            ->latest('viewed_at')
            ->limit(10)
            ->pluck('property_id')
            ->unique();

        $properties = Property::publicMarketplace()
            ->whereIn('id', $propertyIds)
            ->with(['location', 'primaryImage'])
            ->get();

        return $this->success($properties);
    }
}
