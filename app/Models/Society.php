<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Society extends Model
{
    protected $fillable = ['city_id', 'name', 'aliases', 'is_verified'];

    protected $casts = [
        'aliases' => 'array',
        'is_verified' => 'boolean',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class)->orderBy('name');
    }
}
