<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntelDuplicateCandidate extends Model
{
    protected $fillable = [
        'primary_property_id',
        'duplicate_property_id',
        'confidence_score',
        'match_reasons',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected $casts = [
        'match_reasons' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function primaryProperty(): BelongsTo
    {
        return $this->belongsTo(IntelProperty::class, 'primary_property_id');
    }

    public function duplicateProperty(): BelongsTo
    {
        return $this->belongsTo(IntelProperty::class, 'duplicate_property_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
