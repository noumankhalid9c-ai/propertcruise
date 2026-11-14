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

// 6. B2B SaaS Packages & Pricing
Route::get('/packages', [PortalViewController::class, 'packages']);

// 7. Agency Onboarding / Registration
Route::get('/register-agency', [PortalViewController::class, 'registerAgency']);
Route::post('/register-agency', [PortalViewController::class, 'submitAgencyRegistration']);

// 8. CMS & Compliance Pages
Route::get('/about', [PortalViewController::class, 'about']);
Route::get('/contact', [PortalViewController::class, 'contact']);
Route::get('/faq', [PortalViewController::class, 'faq']);
Route::get('/terms', [PortalViewController::class, 'terms']);

// 9. Web Authentication (Admin & Agency Portal Login/Logout)
Route::get('/login', [PortalViewController::class, 'showLoginForm'])->name('login');
Route::get('/admin/login', [PortalViewController::class, 'showLoginForm']);
Route::post('/login', [PortalViewController::class, 'login']);
Route::match(['get', 'post'], '/logout', [PortalViewController::class, 'logout'])->name('logout');

// 10. User Profile & Settings
Route::get('/profile', [PortalViewController::class, 'profile'])->name('profile');
Route::post('/profile', [PortalViewController::class, 'updateProfile']);
Route::get('/settings', [PortalViewController::class, 'settings'])->name('settings');
Route::post('/settings/password', [PortalViewController::class, 'updatePassword']);
Route::get('/suspended', function () {
    return view('errors.suspended');
})->name('suspended');
