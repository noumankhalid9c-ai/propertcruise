<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Google Sheets Live Ticker Configuration
    |--------------------------------------------------------------------------
    */
    'default_spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID', '1U05gHxj_9BFd7UivPoI5HSTFcI9Lh70QnWt2de_Sugs'),

    'default_worksheet_name' => env('GOOGLE_SHEETS_WORKSHEET_NAME', 'Pc Sheet'),

    /*
    |--------------------------------------------------------------------------
    | Google Service Account Authentication (Optional for Private Sheets)
    |--------------------------------------------------------------------------
    | Place your Google Cloud Service Account JSON file in storage/app/google/
    | and set GOOGLE_SHEETS_CREDENTIALS_PATH in .env, or paste the raw JSON in
    | GOOGLE_SHEETS_SERVICE_ACCOUNT_JSON.
    */
    'credentials_path' => env('GOOGLE_SHEETS_CREDENTIALS_PATH', storage_path('app/google/service-account.json')),

    'service_account_json' => env('GOOGLE_SHEETS_SERVICE_ACCOUNT_JSON'),

    'api_key' => env('GOOGLE_SHEETS_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Synchronization & Cache Defaults
    |--------------------------------------------------------------------------
    */
    'default_sync_interval_seconds' => (int) env('TICKER_SYNC_INTERVAL', 60),

    'default_slide_duration_seconds' => (int) env('TICKER_SLIDE_DURATION', 8),

    'webhook_secret' => env('GOOGLE_SHEETS_WEBHOOK_SECRET', ''),

    'verify_ssl' => env('GOOGLE_SHEETS_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Inventory Bank Configuration
    |--------------------------------------------------------------------------
    */
    'inventory' => [
        'spreadsheet_id' => env('GOOGLE_SHEETS_INVENTORY_SPREADSHEET_ID', '1JysdC1ZA_0Cl1hLhWi2ec-6itbpAbDRD3LHJsWlW6BE'),
        'worksheet_name' => env('GOOGLE_SHEETS_INVENTORY_WORKSHEET_NAME', 'Pc Sheet'),
        'sync_interval_seconds' => (int) env('INVENTORY_SYNC_INTERVAL', 60),
    ],
];
