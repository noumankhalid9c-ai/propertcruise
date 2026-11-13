<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyMedia extends Model
{
    protected $fillable = [
        'property_id',
        'file_path',
        'file_url',
        'media_type',
        'order_index',
        'is_primary',
    ];

    protected $casts = [
        'order_index' => 'integer',
        'is_primary' => 'boolean',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

