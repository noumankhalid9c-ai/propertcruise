<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntelPropertyReview extends Model
{
    protected $fillable = [
        'intel_property_id',
        'scraper_message_id',
        'reviewer_user_id',
        'action',
        'before_data',
        'after_data',
        'notes',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data' => 'array',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(IntelProperty::class, 'intel_property_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }
}
