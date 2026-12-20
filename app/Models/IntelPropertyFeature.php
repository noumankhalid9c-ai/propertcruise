<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntelPropertyFeature extends Model
{
    protected $fillable = [
        'intel_property_id',
        'is_corner',
        'possession_status',
        'road_width',
        'park_facing',
        'mosque_facing',
        'main_road_facing',
        'extra_features',
    ];

    protected $casts = [
        'is_corner' => 'boolean',
        'park_facing' => 'boolean',
        'mosque_facing' => 'boolean',
        'main_road_facing' => 'boolean',
        'extra_features' => 'array',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(IntelProperty::class, 'intel_property_id');
    }
}
