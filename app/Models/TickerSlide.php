<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TickerSlide extends Model
{
    protected $fillable = [
        'ticker_setting_id',
        'row_number',
        'row_key',
        'row_hash',
        'title',
        'subtitle',
        'badge_text',
        'primary_metric',
        'raw_data',
        'is_enabled',
        'sort_order',
    ];

    protected $casts = [
        'raw_data' => 'array',
        'is_enabled' => 'boolean',
        'row_number' => 'integer',
        'sort_order' => 'integer',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(TickerSetting::class, 'ticker_setting_id');
    }
}
