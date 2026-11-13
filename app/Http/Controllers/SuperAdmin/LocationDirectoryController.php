<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class LocationDirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Location::with('children')->whereNull('parent_id');

        if ($request->has('type')) {
            $query = Location::where('type', $request->query('type'));
        }

        $locations = $query->orderBy('order_index')->orderBy('name')->paginate($request->query('per_page', 50));

        return $this->success($locations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:locations,id',
            'type' => ['required', new Enum(LocationType::class)],
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'aliases' => 'nullable|array',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'order_index' => 'integer',
        ]);

        $location = Location::create($validated);

        return $this->success($location, 'Location created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $location = Location::with(['children', 'parent'])->findOrFail($id);
        return $this->success($location);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $location = Location::findOrFail($id);

        $validated = $request->validate([
            'parent_id' => 'nullable|exists:locations,id',
            'name' => 'sometimes|string|max:255',
            'slug' => 'nullable|string|max:255',
            'aliases' => 'nullable|array',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'order_index' => 'integer',
        ]);

        $location->update($validated);

        return $this->success($location, 'Location updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $location = Location::withCount('properties')->findOrFail($id);

        if ($location->properties_count > 0) {
            return $this->error('Cannot delete location because properties are associated with it. Deactivate it instead.', 422);
        }

        $location->delete();

        return $this->success(null, 'Location deleted successfully.');
    }
}

