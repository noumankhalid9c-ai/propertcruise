<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Phase extends Model
{
    protected $fillable = ['society_id', 'name', 'aliases', 'is_verified'];

    protected $casts = [
        'aliases' => 'array',
        'is_verified' => 'boolean',
    ];

    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class)->orderBy('name');
    }
}
