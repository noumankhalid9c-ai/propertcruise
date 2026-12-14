<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScraperBatch extends Model
{
    protected $fillable = [
        'user_id',
        'batch_reference',
        'batch_uuid',
        'raw_content',
        'total_messages',
        'total_properties',
        'extraction_status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ScraperMessage::class, 'batch_id')->orderBy('message_index');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(ScraperExtractedProperty::class, 'batch_id')->orderBy('id');
    }
}
