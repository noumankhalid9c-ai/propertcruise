<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DhaBlock extends Model
{
    protected $fillable = ['dha_phase_id', 'dha_subproject_id', 'code', 'category', 'aliases', 'is_active', 'is_verified'];

    protected $casts = [
        'aliases' => 'array',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
    ];

    public function phase(): BelongsTo
    {
        return $this->belongsTo(DhaPhase::class, 'dha_phase_id');
    }

    public function subproject(): BelongsTo
    {
        return $this->belongsTo(DhaSubproject::class, 'dha_subproject_id');
    }
}
