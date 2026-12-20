<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IntelProperty extends Model
{
    protected $fillable = [
        'country_id',
        'state_id',
        'city_id',
        'society_id',
        'phase_id',
        'block_id',
        'sector',
        'plot_number',
        'property_type',
        'size_value',
        'size_unit',
        'size_raw',
        'intent',
        'latest_demand_normalized',
        'latest_currency',
        'status',
        'confidence_score',
        'review_status',
        'source_id',
        'source_message_id',
        'source_evidence',
    ];

    protected $casts = [
        'size_value' => 'decimal:2',
        'latest_demand_normalized' => 'decimal:2',
        'source_evidence' => 'array',
    ];

    public function country(): BelongsTo { return $this->belongsTo(Country::class); }
    public function state(): BelongsTo { return $this->belongsTo(State::class); }
    public function city(): BelongsTo { return $this->belongsTo(City::class); }
    public function society(): BelongsTo { return $this->belongsTo(Society::class); }
    public function phase(): BelongsTo { return $this->belongsTo(Phase::class); }
    public function block(): BelongsTo { return $this->belongsTo(Block::class); }
    public function source(): BelongsTo { return $this->belongsTo(IntelLeadSource::class, 'source_id'); }
    public function sourceMessage(): BelongsTo { return $this->belongsTo(ScraperMessage::class, 'source_message_id'); }

    public function features(): HasOne
    {
        return $this->hasOne(IntelPropertyFeature::class, 'intel_property_id');
    }

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(IntelAgent::class, 'intel_agent_properties')
            ->withPivot(['first_seen_at', 'last_seen_at', 'is_active'])
            ->withTimestamps();
    }

    public function demands(): HasMany
    {
        return $this->hasMany(IntelPropertyDemand::class, 'intel_property_id')->latest('recorded_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(IntelPropertyReview::class, 'intel_property_id')->latest();
    }

    public function duplicateCandidates(): HasMany
    {
        return $this->hasMany(IntelDuplicateCandidate::class, 'duplicate_property_id');
    }
}
