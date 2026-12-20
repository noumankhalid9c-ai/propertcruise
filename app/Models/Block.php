<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Block extends Model
{
    protected $fillable = ['phase_id', 'name', 'is_verified'];

    protected $casts = ['is_verified' => 'boolean'];

    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }
}
