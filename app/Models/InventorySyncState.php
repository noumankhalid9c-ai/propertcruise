<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventorySyncState extends Model
{
    protected $fillable = [
        'spreadsheet_id',
        'worksheet_name',
        'worksheet_gid',
        'spreadsheet_title',
        'detected_tabs',
        'detected_headers',
        'sync_interval_seconds',
        'sync_status',
        'last_synced_at',
        'last_sync_error',
        'total_synced_count',
        'baseline_row_number',
        'last_added_count',
        'last_updated_count',
        'last_deleted_count',
    ];

    protected $casts = [
        'detected_tabs' => 'array',
        'detected_headers' => 'array',
        'baseline_row_number' => 'integer',
        'last_synced_at' => 'datetime',
    ];

    public static function current(): self
    {
        $spreadsheetId = config('google_sheets.inventory.spreadsheet_id', '1JysdC1ZA_0Cl1hLhWi2ec-6itbpAbDRD3LHJsWlW6BE');
        $worksheetName = config('google_sheets.inventory.worksheet_name', 'Pc Sheet');

        return self::firstOrCreate(
            ['spreadsheet_id' => $spreadsheetId],
            [
                'worksheet_name' => $worksheetName,
                'sync_interval_seconds' => (int) config('google_sheets.inventory.sync_interval_seconds', 60),
                'sync_status' => 'idle',
            ]
        );
    }
}
