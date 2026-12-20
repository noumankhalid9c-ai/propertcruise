<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntelPropertyDemand extends Model
{
    protected $fillable = [
        'intel_property_id',
        'intel_agent_id',
        'scraper_message_id',
        'original_price_text',
        'numeric_amount',
        'price_unit',
        'currency',
        'normalized_amount',
        'price_per_sqft',
        'price_per_sqyd',
        'previous_amount',
        'change_amount',
        'is_suspicious',
        'recorded_at',
    ];

    protected $casts = [
        'numeric_amount' => 'decimal:4',
        'normalized_amount' => 'decimal:2',
        'price_per_sqft' => 'decimal:2',
        'price_per_sqyd' => 'decimal:2',
        'previous_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'is_suspicious' => 'boolean',
        'recorded_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(IntelProperty::class, 'intel_property_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(IntelAgent::class, 'intel_agent_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ScraperMessage::class, 'scraper_message_id');
    }
}
