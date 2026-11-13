<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TenantRegistrationController;
use App\Http\Controllers\Public\AmenityController;
use App\Http\Controllers\Public\LocationLookupController;
use App\Http\Controllers\Public\PublicListingController;
use App\Http\Controllers\Public\UserPreferenceController;
use App\Http\Controllers\SuperAdmin\CompanyManagementController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\LocationDirectoryController;
use App\Http\Controllers\SuperAdmin\PackageManagementController;
use App\Http\Controllers\SuperAdmin\PropertyModerationController;
use App\Http\Controllers\Tenant\CompanySettingsController;
use App\Http\Controllers\Tenant\PropertyManagementController as TenantPropertyController;
use App\Http\Controllers\Tenant\StaffManagementController;
use App\Http\Controllers\Tenant\WorkspaceDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Propert Cruise Platform (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ==========================================
    // 1. PUBLIC ROUTES (Marketplace & Discovery)
    // ==========================================
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('register-company', [TenantRegistrationController::class, 'register']);
    });

    // Public packages pricing
    Route::get('packages', [PackageManagementController::class, 'index']);

    // Standard Amenities list
    Route::get('amenities', [AmenityController::class, 'index']);

    // Public Lahore Location Directory
    Route::prefix('locations')->group(function () {
        Route::get('societies', [LocationLookupController::class, 'societies']);
        Route::get('{id}/children', [LocationLookupController::class, 'children']);
        Route::get('search', [LocationLookupController::class, 'search']);
    });

    // Public Marketplace Listings (Zameen-style Discovery)
    Route::prefix('properties')->group(function () {
        Route::get('/', [PublicListingController::class, 'index']);
        Route::get('{slug}', [PublicListingController::class, 'show']);
        Route::post('{id}/enquire', [PublicListingController::class, 'enquire']);
        Route::post('{id}/report', [PublicListingController::class, 'report']);
    });

    // ==========================================
    // 2. AUTHENTICATED USER ROUTES
    // ==========================================
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'user']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // Homeowner public property submission
        Route::post('properties/submit', [PublicListingController::class, 'submitListing']);

        // B2C User Favourites & Saved Searches
        Route::prefix('user')->group(function () {
            Route::post('favourites/{propertyId}', [UserPreferenceController::class, 'toggleFavourite']);
            Route::get('favourites', [UserPreferenceController::class, 'getFavourites']);
            Route::post('saved-searches', [UserPreferenceController::class, 'saveSearch']);
            Route::get('saved-searches', [UserPreferenceController::class, 'getSavedSearches']);
            Route::delete('saved-searches/{id}', [UserPreferenceController::class, 'deleteSavedSearch']);
            Route::get('recently-viewed', [UserPreferenceController::class, 'getRecentlyViewed']);
        });
    });

    // ==========================================
    // 3. SUPER ADMIN PLATFORM MANAGEMENT
    // ==========================================
    Route::middleware(['auth:sanctum', 'role.super_admin'])
        ->prefix('super-admin')
        ->group(function () {
            Route::get('dashboard', [SuperAdminDashboardController::class, 'index']);

            // Companies (Tenants) Administration
            Route::get('companies', [CompanyManagementController::class, 'index']);
            Route::get('companies/{id}', [CompanyManagementController::class, 'show']);
            Route::post('companies/{id}/suspend', [CompanyManagementController::class, 'suspend']);
            Route::post('companies/{id}/reactivate', [CompanyManagementController::class, 'reactivate']);
            Route::post('companies/{id}/upgrade', [CompanyManagementController::class, 'upgradePackage']);

            // Property Moderation & Fraud Prevention Queue
            Route::prefix('moderation')->group(function () {
                Route::get('pending', [PropertyModerationController::class, 'pending']);
                Route::post('{id}', [PropertyModerationController::class, 'moderate']);
                Route::get('reports', [PropertyModerationController::class, 'reports']);
                Route::post('reports/{id}/resolve', [PropertyModerationController::class, 'resolveReport']);
            });

            // Package & Subscription Configurator
            Route::apiResource('packages', PackageManagementController::class);

            // Dynamic Lahore Location Directory Management
            Route::apiResource('locations', LocationDirectoryController::class);
        });

    // ==========================================
    // 4. B2B TENANT AGENCY WORKSPACE
    // ==========================================
    Route::middleware(['auth:sanctum', 'tenant', 'tenant.active'])
        ->prefix('tenant')
        ->group(function () {
            // Agency Operating Dashboard & Quotas
            Route::get('dashboard', [WorkspaceDashboardController::class, 'index']);

            // Agency Profile & Branding Settings
            Route::get('settings', [CompanySettingsController::class, 'show']);
            Route::put('settings', [CompanySettingsController::class, 'update']);

            // Staff & RBAC Management (Enforces Package Staff Limit)
            Route::apiResource('staff', StaffManagementController::class);

            // B2B Property Inventory (Enforces Package Listing Limit)
            Route::apiResource('properties', TenantPropertyController::class);
        });
});
