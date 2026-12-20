<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DhaPhase extends Model
{
    protected $fillable = ['code', 'canonical_name', 'aliases', 'is_active', 'is_verified'];

    protected $casts = [
        'aliases' => 'array',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
    ];

    public function subprojects(): HasMany
    {
        return $this->hasMany(DhaSubproject::class)->orderBy('canonical_name');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(DhaBlock::class)->orderBy('code');
    }
}
