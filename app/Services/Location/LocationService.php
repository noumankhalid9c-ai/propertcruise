<?php

namespace App\Services\Location;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class LocationService
{
    /**
     * Get societies in Lahore.
     */
    public function getLahoreSocieties(): Collection
    {
        return Cache::remember('locations.lahore.societies', 3600, function () {
            return Location::active()
                ->where('type', LocationType::SOCIETY)
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * Get child locations (e.g. phases of DHA, or blocks of a phase).
     */
    public function getSubLocations(int $parentId): Collection
    {
        return Location::active()
            ->where('parent_id', $parentId)
            ->orderBy('order_index')
            ->orderBy('name')
            ->get();
    }

    /**
     * Search locations across Lahore hierarchy by query text or alias.
     */
    public function search(string $query, int $limit = 20): Collection
    {
        return Location::active()
            ->search($query)
            ->limit($limit)
            ->get();
    }

    /**
     * Build full breadcrumb trail for a location.
     */
    public function getBreadcrumbs(Location $location): array
    {
        $trail = [];
        $current = $location;

        while ($current) {
            array_unshift($trail, [
                'id' => $current->id,
                'name' => $current->name,
                'slug' => $current->slug,
                'type' => $current->type->value,
            ]);
            $current = $current->parent;
        }

        return $trail;
    }
}

