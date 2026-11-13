<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'type',
        'name',
        'slug',
        'full_path',
        'aliases',
        'latitude',
        'longitude',
        'is_active',
        'is_verified',
        'order_index',
    ];

    protected $casts = [
        'type' => LocationType::class,
        'aliases' => 'array',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'order_index' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Location $location) {
            if (empty($location->slug)) {
                $location->slug = Str::slug($location->name);
            }

            // Automatically compute hierarchical breadcrumb path
            $location->full_path = $location->computeFullPath();
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id')->orderBy('order_index')->orderBy('name');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function computeFullPath(): string
    {
        $parts = [$this->name];
        $current = $this->parent;

        while ($current) {
            array_unshift($parts, $current->name);
            $current = $current->parent;
        }

        return implode(' / ', $parts);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeType(Builder $query, LocationType $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'ILIKE', "%{$term}%")
              ->orWhere('slug', 'ILIKE', "%{$term}%")
              ->orWhereJsonContains('aliases', $term);
        });
    }
}

