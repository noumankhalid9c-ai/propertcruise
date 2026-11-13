<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\Location\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationLookupController extends Controller
{
    public function __construct(protected LocationService $locationService)
    {
    }

    /**
     * Get primary Lahore housing societies (e.g. DHA, Bahria Town, Lake City, Johar Town).
     */
    public function societies(): JsonResponse
    {
        $societies = $this->locationService->getLahoreSocieties();
        return $this->success($societies);
    }

    /**
     * Get sub-locations (e.g. Phases of DHA, or Blocks of a Phase).
     */
    public function children(int $id): JsonResponse
    {
        $children = $this->locationService->getSubLocations($id);
        return $this->success($children);
    }

    /**
     * Autocomplete search for location names and aliases.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:2']);
        $query = $request->query('q');

        $results = $this->locationService->search($query);

        return $this->success($results);
    }
}

