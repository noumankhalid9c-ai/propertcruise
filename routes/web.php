<?php

use App\Enums\LocationType;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\SuperAdmin\ModerationWebController;
use App\Http\Controllers\SuperAdmin\UserWebController as SuperAdminUserWebController;
use App\Http\Controllers\Tenant\RoleWebController as TenantRoleWebController;
use App\Http\Controllers\Tenant\UserWebController as TenantUserWebController;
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
Route::post('/properties/{id}/report', [PortalViewController::class, 'submitPropertyReport']);

// 3. Lahore Housing Societies & Locations Directory
Route::get('/societies', [PortalViewController::class, 'societies']);

// 4. B2B SaaS Packages & Pricing
Route::get('/packages', [PortalViewController::class, 'packages']);

// 5. Agency Onboarding / Registration
Route::get('/register-agency', [PortalViewController::class, 'registerAgency']);
Route::post('/register-agency', [PortalViewController::class, 'submitAgencyRegistration']);

// 6. CMS & Compliance Pages
Route::get('/about', [PortalViewController::class, 'about']);
Route::get('/contact', [PortalViewController::class, 'contact']);
Route::get('/faq', [PortalViewController::class, 'faq']);
Route::get('/terms', [PortalViewController::class, 'terms']);

// 7. Web Authentication System
Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
Route::get('/admin/login', [WebAuthController::class, 'showLoginForm']);
Route::post('/login', [WebAuthController::class, 'login']);
Route::match(['get', 'post'], '/logout', [WebAuthController::class, 'logout'])->name('logout');

// Public User Registration
Route::get('/register', [WebAuthController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [WebAuthController::class, 'register']);

// Password Reset Routes
Route::get('/forgot-password', [WebAuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [WebAuthController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [WebAuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [WebAuthController::class, 'resetPassword'])->name('password.update');

// Email Verification Routes
Route::get('/email/verify', [WebAuthController::class, 'showVerificationNotice'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [WebAuthController::class, 'verifyEmail'])->name('verification.verify');
Route::post('/email/verification-notification', [WebAuthController::class, 'resendVerificationEmail'])->name('verification.send');

// Account Status & Suspended Error Screens
Route::get('/suspended', function () {
    return view('errors.suspended');
})->name('suspended');

// 8. B2B Agency CRM Workspace & Super Admin Control Center
Route::get('/workspace', [PortalViewController::class, 'workspace'])->name('workspace');
Route::get('/admin', [PortalViewController::class, 'admin'])->name('admin.dashboard');

// 9. Authenticated User Profile, Settings & Login History
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [PortalViewController::class, 'profile'])->name('profile');
    Route::post('/profile', [PortalViewController::class, 'updateProfile']);
    Route::get('/settings', [PortalViewController::class, 'settings'])->name('settings');
    Route::post('/settings/password', [PortalViewController::class, 'updatePassword']);
    Route::get('/login-history', [WebAuthController::class, 'loginHistory'])->name('login.history');
});

// 10. B2B Agency User & Role Management
Route::middleware(['auth', 'account.active'])->prefix('workspace')->group(function () {
    // Company User Management
    Route::prefix('users')->group(function () {
        Route::get('/', [TenantUserWebController::class, 'index'])->name('workspace.users.index');
        Route::get('/create', [TenantUserWebController::class, 'create'])->name('workspace.users.create');
        Route::post('/', [TenantUserWebController::class, 'store'])->name('workspace.users.store');
        Route::get('/{id}', [TenantUserWebController::class, 'show'])->name('workspace.users.show');
        Route::get('/{id}/edit', [TenantUserWebController::class, 'edit'])->name('workspace.users.edit');
        Route::match(['put', 'post'], '/{id}', [TenantUserWebController::class, 'update'])->name('workspace.users.update');
        Route::post('/{id}/status', [TenantUserWebController::class, 'updateStatus'])->name('workspace.users.status');
        Route::get('/{id}/login-history', [TenantUserWebController::class, 'loginHistory'])->name('workspace.users.login_history');
    });

    // Company Role & Permission Management
    Route::prefix('roles')->group(function () {
        Route::get('/', [TenantRoleWebController::class, 'index'])->name('workspace.roles.index');
        Route::get('/create', [TenantRoleWebController::class, 'create'])->name('workspace.roles.create');
        Route::post('/', [TenantRoleWebController::class, 'store'])->name('workspace.roles.store');
        Route::get('/{id}/edit', [TenantRoleWebController::class, 'edit'])->name('workspace.roles.edit');
        Route::match(['put', 'post'], '/{id}', [TenantRoleWebController::class, 'update'])->name('workspace.roles.update');
        Route::post('/{id}/duplicate', [TenantRoleWebController::class, 'duplicate'])->name('workspace.roles.duplicate');
        Route::delete('/{id}', [TenantRoleWebController::class, 'destroy'])->name('workspace.roles.destroy');
        Route::get('/{id}/permissions', [TenantRoleWebController::class, 'permissions'])->name('workspace.roles.permissions');
        Route::post('/{id}/permissions', [TenantRoleWebController::class, 'updatePermissions'])->name('workspace.roles.update_permissions');
        Route::get('/{id}/users', [TenantRoleWebController::class, 'users'])->name('workspace.roles.users');
    });
});

// 11. Super Admin Platform Control Center Management
Route::middleware(['auth', 'account.active', 'role.super_admin'])->prefix('admin')->group(function () {
    Route::prefix('users')->group(function () {
        Route::get('/', [SuperAdminUserWebController::class, 'index'])->name('admin.users.index');
        Route::get('/{id}', [SuperAdminUserWebController::class, 'show'])->name('admin.users.show');
        Route::post('/{id}/status', [SuperAdminUserWebController::class, 'updateStatus'])->name('admin.users.status');
    });

    Route::get('/login-history', [SuperAdminUserWebController::class, 'loginHistory'])->name('admin.login_history');

    // Property Moderation
    Route::prefix('moderation')->group(function () {
        Route::get('/', [ModerationWebController::class, 'index'])->name('admin.moderation.index');
        Route::get('/reports', [ModerationWebController::class, 'reports'])->name('admin.moderation.reports');
        Route::post('/reports/{id}/resolve', [ModerationWebController::class, 'resolveReport'])->name('admin.moderation.reports.resolve');
        Route::get('/{id}', [ModerationWebController::class, 'show'])->name('admin.moderation.show');
        Route::post('/{id}', [ModerationWebController::class, 'moderate'])->name('admin.moderation.action');
    });

    // Agency Verification
    Route::prefix('agencies/verification')->group(function () {
        Route::get('/', [ModerationWebController::class, 'agencies'])->name('admin.agencies.index');
        Route::get('/{id}', [ModerationWebController::class, 'agencyShow'])->name('admin.agencies.show');
        Route::post('/{id}/verify', [ModerationWebController::class, 'agencyVerify'])->name('admin.agencies.verify');
        Route::post('/{id}/reject', [ModerationWebController::class, 'agencyReject'])->name('admin.agencies.reject');
        Route::post('/{id}/suspend', [ModerationWebController::class, 'agencySuspend'])->name('admin.agencies.suspend');
    });
});
