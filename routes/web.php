<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'platform' => 'Propert Cruise',
        'status' => 'operational',
        'version' => '1.0.0',
        'market' => 'Lahore, Pakistan',
        'endpoints' => [
            'api_documentation' => '/api/v1',
            'health_check' => '/up',
        ],
    ]);
});

