<?php

use App\Enums\LocationType;
use App\Http\Controllers\Web\PortalViewController;
use App\Models\Location;
use App\Models\Package;
use App\Models\Property;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Propert Cruise Platform
|--------------------------------------------------------------------------
*/

// 1. Public Marketplace Home
Route::get('/', function () {
    $societies = Location::active()->where('type', LocationType::SOCIETY)->orderBy('name')->get();
    $societiesCount = Location::active()->count();
    $packages = Package::where('is_public', true)->orderBy('monthly_price')->get();
    $packagesCount = Package::where('is_public', true)->count();
    $properties = Property::publicMarketplace()->with(['location', 'media', 'company'])->latest()->limit(6)->get();

    return view('welcome', compact('societies', 'societiesCount', 'packages', 'packagesCount', 'properties'));
});

// 2. Public Marketplace Search & Single Details
Route::get('/properties', [PortalViewController::class, 'properties']);
Route::get('/properties/{slug}', [PortalViewController::class, 'propertyDetail']);

// 3. Lahore Housing Societies & Locations Directory
Route::get('/societies', [PortalViewController::class, 'societies']);

// 4. B2B Agency CRM & Operating System Workspace
Route::get('/workspace', [PortalViewController::class, 'workspace']);

// 5. Super Admin Platform Control Center
Route::get('/admin', [PortalViewController::class, 'admin']);
