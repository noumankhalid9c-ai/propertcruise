<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntelAgent extends Model
{
    protected $fillable = [
        'name',
        'primary_phone',
        'whatsapp_number',
        'additional_phones',
        'agency_name',
        'country_id',
        'city_id',
        'email',
        'source_id',
        'first_seen_at',
        'last_seen_at',
        'total_listings',
        'status',
    ];

    protected $casts = [
        'additional_phones' => 'array',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(IntelLeadSource::class, 'source_id');
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(IntelProperty::class, 'intel_agent_properties')
            ->withPivot(['first_seen_at', 'last_seen_at', 'is_active'])
            ->withTimestamps();
    }

    public function demands(): HasMany
    {
        return $this->hasMany(IntelPropertyDemand::class, 'intel_agent_id')->latest('recorded_at');
    }
}
