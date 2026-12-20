<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DhaSubproject extends Model
{
    protected $fillable = ['dha_phase_id', 'canonical_name', 'category', 'aliases', 'is_active', 'is_verified'];

    protected $casts = [
        'aliases' => 'array',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
    ];

    public function phase(): BelongsTo
    {
        return $this->belongsTo(DhaPhase::class, 'dha_phase_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(DhaBlock::class)->orderBy('code');
    }
}
