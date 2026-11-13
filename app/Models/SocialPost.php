<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPost extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'property_id',
        'created_by_user_id',
        'platform',
        'caption',
        'hashtags',
        'image_url',
        'status',
        'scheduled_at',
        'published_at',
    ];

    protected $casts = [
        'hashtags' => 'array',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}

