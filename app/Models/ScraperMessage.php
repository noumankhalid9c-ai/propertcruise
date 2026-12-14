<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScraperMessage extends Model
{
    protected $fillable = [
        'user_id',
        'batch_id',
        'batch_uuid',
        'message_index',
        'raw_message',
        'status',
        'dealer_name',
        'dealer_phone',
        'estate_name',
        'extracted_count',
        'saved_inventory_count',
        'converted_leads_count',
        'extraction_engine',
        'extraction_error',
        'received_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ScraperBatch::class, 'batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function extractedProperties(): HasMany
    {
        return $this->hasMany(ScraperExtractedProperty::class)->orderBy('id');
    }
}
