<?php

namespace App\Models;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Scopes\TenantScope;
use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Property extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, Auditable;

    protected $fillable = [
        'company_id',
        'creator_user_id',
        'assigned_agent_id',
        'location_id',
        'unique_code',
        'title',
        'slug',
        'description',
        'property_type',
        'purpose',
        'status',
        'moderation_status',
        'price',
        'currency',
        'size',
        'size_unit',
        'size_in_sqft',
        'bedrooms',
        'bathrooms',
        'furnishing',
        'construction_status',
        'address_details',
        'latitude',
        'longitude',
        'is_public',
        'is_featured',
        'is_verified',
        'verified_at',
        'expires_at',
        'features',
        'specifications',
    ];

    protected $casts = [
        'purpose' => PropertyPurpose::class,
        'status' => PropertyStatus::class,
        'moderation_status' => ModerationStatus::class,
        'size_unit' => AreaUnit::class,
        'price' => 'decimal:2',
        'size' => 'decimal:2',
        'size_in_sqft' => 'decimal:2',
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_public' => 'boolean',
        'is_featured' => 'boolean',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'expires_at' => 'datetime',
        'features' => 'array',
        'specifications' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Property $property) {
            if (empty($property->unique_code)) {
                $property->unique_code = 'PC-' . strtoupper(Str::random(6)) . '-' . mt_rand(100, 999);
            }
            if (empty($property->slug)) {
                $property->slug = Str::slug($property->title) . '-' . mt_rand(1000, 9999);
            }

            // Normalize size to sq ft for universal filtering
            if ($property->size && $property->size_unit) {
                $unit = $property->size_unit instanceof AreaUnit ? $property->size_unit : AreaUnit::from($property->size_unit);
                $property->size_in_sqft = $unit->toSquareFeet((float)$property->size);
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_user_id');
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PropertyMedia::class)->orderBy('order_index');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(PropertyMedia::class)->where('is_primary', true);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'amenity_property')->withTimestamps();
    }

    public function moderationReviews(): HasMany
    {
        return $this->hasMany(PropertyModerationReview::class)->latest();
    }

    public function views(): HasMany
    {
        return $this->hasMany(PropertyView::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PropertyReport::class);
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(UserFavourite::class);
    }

    /**
     * Scope for public marketplace query (bypasses tenant scope to show all approved public listings).
     */
    public function scopePublicMarketplace(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where('is_public', true)
            ->where('moderation_status', ModerationStatus::APPROVED->value)
            ->where('status', PropertyStatus::AVAILABLE->value);
    }

    public function scopePendingModeration(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where('moderation_status', ModerationStatus::PENDING->value);
    }

    /**
     * Returns OpenGraph & SEO meta dictionary for this property.
     */
    public function toSeoMeta(): array
    {
        $primaryImg = $this->media()->where('is_primary', true)->first()?->file_url
            ?? 'https://propertcruise.com/images/default-property.jpg';

        $locName = $this->location?->full_path ?? 'Lahore, Pakistan';
        $formattedPrice = number_format($this->price) . ' ' . $this->currency;
        $title = "{$this->size} {$this->size_unit->value} {$this->property_type} for {$this->purpose->value} in {$locName}";

        return [
            'meta_title' => "{$this->title} - {$formattedPrice} | Propert Cruise",
            'meta_description' => Str::limit($this->description ?? "Explore this {$this->size} {$this->size_unit->value} property in {$locName}. Verified on Propert Cruise.", 160),
            'canonical_url' => url("/properties/{$this->slug}"),
            'og_image' => $primaryImg,
            'og_type' => 'website',
            'property_id' => $this->unique_code,
            'price' => $this->price,
            'currency' => $this->currency,
        ];
    }
}
