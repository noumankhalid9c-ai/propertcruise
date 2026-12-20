<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntelExtractionLog extends Model
{
    protected $fillable = [
        'scraper_message_id',
        'engine',
        'raw_payload',
        'status',
        'error_message',
        'processing_ms',
    ];

    protected $casts = [
        'raw_payload' => 'array',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ScraperMessage::class, 'scraper_message_id');
    }
}
