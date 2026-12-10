<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TickerSetting extends Model
{
    protected $fillable = [
        'spreadsheet_id',
        'spreadsheet_url',
        'spreadsheet_title',
        'worksheet_name',
        'worksheet_gid',
        'detected_tabs',
        'detected_headers',
        'slide_duration_seconds',
        'sync_interval_seconds',
        'max_slides',
        'auto_play',
        'transition_effect',
        'webhook_secret',
        'last_synced_at',
        'last_sync_status',
        'last_sync_error',
        'last_sync_hash',
        'last_synced_count',
    ];

    protected $casts = [
        'detected_tabs' => 'array',
        'detected_headers' => 'array',
        'auto_play' => 'boolean',
        'last_synced_at' => 'datetime',
        'slide_duration_seconds' => 'integer',
        'sync_interval_seconds' => 'integer',
        'max_slides' => 'integer',
        'last_synced_count' => 'integer',
    ];

    public function slides(): HasMany
    {
        return $this->hasMany(TickerSlide::class)->orderBy('sort_order');
    }

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'spreadsheet_id' => config('google_sheets.default_spreadsheet_id'),
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/' . config('google_sheets.default_spreadsheet_id') . '/edit',
                'worksheet_name' => config('google_sheets.default_worksheet_name'),
                'slide_duration_seconds' => config('google_sheets.default_slide_duration_seconds', 8),
                'sync_interval_seconds' => config('google_sheets.default_sync_interval_seconds', 60),
                'max_slides' => 5000,
                'auto_play' => true,
                'transition_effect' => 'fade',
            ]
        );
    }
}
