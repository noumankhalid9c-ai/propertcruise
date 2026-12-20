<?php

use App\Http\Controllers\PropertyCruise\DealerMessageParserController;
use Illuminate\Support\Facades\Route;

/*
| Add this file to an existing Laravel 11 application by requiring it from
| routes/web.php (see INSTALL_CPANEL.md). Keep these endpoints behind auth.
*/
Route::middleware(['web', 'auth'])->prefix('property-cruise/parser')->name('property-cruise.parser.')->group(function () {
    Route::post('/parse', [DealerMessageParserController::class, 'parse'])->name('parse');
    Route::post('/export-csv', [DealerMessageParserController::class, 'exportCsv'])->name('export-csv');
});
