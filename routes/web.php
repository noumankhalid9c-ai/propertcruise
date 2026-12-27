<?php

use App\Enums\LocationType;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\Public\LiveTickerController;
use App\Http\Controllers\SuperAdmin\AgencyManagementWebController;
use App\Http\Controllers\SuperAdmin\AuditLogWebController;
use App\Http\Controllers\SuperAdmin\GlobalLeadWebController;
use App\Http\Controllers\SuperAdmin\InventoryBankController;
use App\Http\Controllers\SuperAdmin\LeadsIntelligenceController;
use App\Http\Controllers\SuperAdmin\ModerationWebController;
use App\Http\Controllers\SuperAdmin\ParserController;
use App\Http\Controllers\SuperAdmin\PlatformSettingsController;
use App\Http\Controllers\SuperAdmin\RequirementsController;
use App\Http\Controllers\SuperAdmin\TickerAdminController;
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
    $tickerFeed = app(\App\Services\Ticker\GoogleSheetsTickerService::class)->getFeedPayload();

    return view('welcome', compact('societies', 'societiesCount', 'packages', 'packagesCount', 'properties', 'tickerFeed'));
});

// 2. Public Marketplace Search, Listing Creation & Single Details
Route::get('/properties', [PortalViewController::class, 'properties'])->name('properties.index');
Route::get('/properties/create', [PortalViewController::class, 'createProperty'])->name('properties.create');
Route::get('/list-property', [PortalViewController::class, 'createProperty'])->name('properties.list');
Route::post('/properties', [PortalViewController::class, 'storeProperty'])->name('properties.store');
Route::get('/properties/{slug}', [PortalViewController::class, 'propertyDetail'])->name('properties.show');
Route::post('/properties/{id}/report', [PortalViewController::class, 'submitPropertyReport'])->name('properties.report');

// 3. Lahore Housing Societies & Locations Directory
Route::get('/societies', [PortalViewController::class, 'societies']);

// 4. B2B SaaS Packages & Pricing
Route::get('/packages', [PortalViewController::class, 'packages']);

// 4b. Google Sheets Live Ticker & Automatic Slideshow
Route::get('/ticker', [LiveTickerController::class, 'show'])->name('ticker.show');
Route::get('/ticker/tv', [LiveTickerController::class, 'show'])->name('ticker.tv');
Route::get('/ticker/feed', [LiveTickerController::class, 'feed'])->name('ticker.feed');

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
Route::get('/workspace/dashboard', [PortalViewController::class, 'workspace'])->name('workspace.dashboard');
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
Route::get('/workspace/exit-inspection', [AgencyManagementWebController::class, 'exitWorkspaceInspection'])->name('workspace.exit_inspection');

Route::middleware(['auth', 'account.active', 'role.super_admin'])->prefix('admin')->group(function () {
    Route::prefix('users')->group(function () {
        Route::get('/', [SuperAdminUserWebController::class, 'index'])->name('admin.users.index');
        Route::get('/create', [SuperAdminUserWebController::class, 'create'])->name('admin.users.create');
        Route::post('/', [SuperAdminUserWebController::class, 'store'])->name('admin.users.store');
        Route::get('/{id}', [SuperAdminUserWebController::class, 'show'])->name('admin.users.show');
        Route::post('/{id}/status', [SuperAdminUserWebController::class, 'updateStatus'])->name('admin.users.status');
        Route::post('/{id}/role', [SuperAdminUserWebController::class, 'updateRole'])->name('admin.users.role');
    });

    Route::get('/login-history', [SuperAdminUserWebController::class, 'loginHistory'])->name('admin.login_history');

    // Agency Management & Cloning
    Route::prefix('agencies')->group(function () {
        Route::get('/', [AgencyManagementWebController::class, 'index'])->name('admin.agencies.index');
        Route::get('/create', [AgencyManagementWebController::class, 'create'])->name('admin.agencies.create');
        Route::post('/', [AgencyManagementWebController::class, 'store'])->name('admin.agencies.store');
        Route::get('/{id}', [AgencyManagementWebController::class, 'show'])->name('admin.agencies.show');
        Route::get('/{id}/edit', [AgencyManagementWebController::class, 'edit'])->name('admin.agencies.edit');
        Route::put('/{id}', [AgencyManagementWebController::class, 'update'])->name('admin.agencies.update');
        Route::post('/{id}/status', [AgencyManagementWebController::class, 'updateStatus'])->name('admin.agencies.status');
        Route::delete('/{id}', [AgencyManagementWebController::class, 'destroy'])->name('admin.agencies.destroy');
        Route::get('/{id}/workspace-access', [AgencyManagementWebController::class, 'accessWorkspace'])->name('admin.agencies.workspace_access');
        Route::post('/{id}/reset-password', [AgencyManagementWebController::class, 'resetOwnerPassword'])->name('admin.agencies.reset_password');
    });

    // Agency Business Verification Queue
    Route::prefix('agency-verification')->group(function () {
        Route::get('/', [ModerationWebController::class, 'agencies'])->name('admin.agency_verification.index');
        Route::get('/{id}', [ModerationWebController::class, 'agencyShow'])->name('admin.agency_verification.show');
        Route::post('/{id}/verify', [ModerationWebController::class, 'agencyVerify'])->name('admin.agency_verification.verify');
        Route::post('/{id}/reject', [ModerationWebController::class, 'agencyReject'])->name('admin.agency_verification.reject');
        Route::post('/{id}/suspend', [ModerationWebController::class, 'agencySuspend'])->name('admin.agency_verification.suspend');
    });

    // Global Lead Management & Distribution
    Route::prefix('leads')->group(function () {
        Route::get('/', [GlobalLeadWebController::class, 'index'])->name('admin.leads.index');
        Route::get('/create', [GlobalLeadWebController::class, 'create'])->name('admin.leads.create');
        Route::post('/', [GlobalLeadWebController::class, 'store'])->name('admin.leads.store');
        Route::post('/check-duplicates', [GlobalLeadWebController::class, 'checkDuplicates'])->name('admin.leads.check_duplicates');
        Route::get('/distribution', [GlobalLeadWebController::class, 'distribution'])->name('admin.leads.distribution');
        Route::get('/history', [GlobalLeadWebController::class, 'history'])->name('admin.leads.history');
        Route::post('/bulk-assign', [GlobalLeadWebController::class, 'bulkAssign'])->name('admin.leads.bulk_assign');
        Route::get('/{id}', [GlobalLeadWebController::class, 'show'])->name('admin.leads.show');
        Route::post('/{id}/assign', [GlobalLeadWebController::class, 'assign'])->name('admin.leads.assign');
        Route::post('/{id}/transfer', [GlobalLeadWebController::class, 'transfer'])->name('admin.leads.transfer');
        Route::post('/{id}/unassign', [GlobalLeadWebController::class, 'unassign'])->name('admin.leads.unassign');
    });

    // Global Reports & Analytics
    Route::prefix('reports')->group(function () {
        Route::get('/', [GlobalLeadWebController::class, 'reports'])->name('admin.reports.index');
        Route::get('/export-leads', [GlobalLeadWebController::class, 'exportLeadsCsv'])->name('admin.reports.export_leads_csv');
        Route::get('/export-performance', [GlobalLeadWebController::class, 'exportPerformanceCsv'])->name('admin.reports.export_performance_csv');
    });

    // Property Moderation
    Route::prefix('moderation')->group(function () {
        Route::get('/', [ModerationWebController::class, 'index'])->name('admin.moderation.index');
        Route::get('/reports', [ModerationWebController::class, 'reports'])->name('admin.moderation.reports');
        Route::post('/reports/{id}/resolve', [ModerationWebController::class, 'resolveReport'])->name('admin.moderation.reports.resolve');
        Route::get('/{id}', [ModerationWebController::class, 'show'])->name('admin.moderation.show');
        Route::post('/{id}', [ModerationWebController::class, 'moderate'])->name('admin.moderation.action');
    });

    // Platform Operational Settings & Integrations
    Route::prefix('settings')->group(function () {
        Route::get('/', [PlatformSettingsController::class, 'index'])->name('admin.settings.index');
        Route::post('/', [PlatformSettingsController::class, 'update'])->name('admin.settings.update');
    });

    // Google Sheets Live Ticker & Slideshow Admin
    Route::prefix('ticker')->group(function () {
        Route::get('/', [TickerAdminController::class, 'index'])->name('admin.ticker.index');
        Route::post('/', [TickerAdminController::class, 'update'])->name('admin.ticker.update');
        Route::post('/sync', [TickerAdminController::class, 'syncNow'])->name('admin.ticker.sync');
        Route::post('/slides/{id}/toggle', [TickerAdminController::class, 'toggleSlide'])->name('admin.ticker.slides.toggle');
    });

    // Super Admin Inventory Bank (Master Google Sheets Inventory)
    Route::prefix('inventory')->group(function () {
        Route::get('/', [InventoryBankController::class, 'index'])->name('admin.inventory.index');
        Route::post('/sync', [InventoryBankController::class, 'syncNow'])->name('admin.inventory.sync');
        Route::get('/sync-status', [InventoryBankController::class, 'syncStatus'])->name('admin.inventory.sync_status');
        Route::post('/bulk-status', [InventoryBankController::class, 'bulkStatus'])->name('admin.inventory.bulk_status');
        Route::patch('/{id}', [InventoryBankController::class, 'update'])->whereNumber('id')->name('admin.inventory.update');
        Route::post('/{id}/star', [InventoryBankController::class, 'toggleStar'])->whereNumber('id')->name('admin.inventory.toggle_star');
        Route::post('/convert-leads', [InventoryBankController::class, 'convertToLeads'])->name('admin.inventory.convert_leads');
        Route::post('/manual', [InventoryBankController::class, 'storeManual'])->name('admin.inventory.store_manual');
        Route::get('/export', [InventoryBankController::class, 'exportCsv'])->name('admin.inventory.export');
    });

    // Requirements (Auto-shifted from Inventory Bank Requirements Box)
    Route::prefix('requirements')->group(function () {
        Route::get('/', [RequirementsController::class, 'index'])->name('admin.requirements.index');
        Route::get('/{id}/history', [RequirementsController::class, 'showHistory'])->whereNumber('id')->name('admin.requirements.history');
        Route::post('/{id}/comments', [RequirementsController::class, 'storeComment'])->whereNumber('id')->name('admin.requirements.comments.store');
    });

    // Property Cruise DHA WhatsApp Dealer Message Parser
    Route::prefix('parser')->group(function () {
        Route::get('/', [ParserController::class, 'index'])->name('admin.parser.index');
        Route::post('/parse', [ParserController::class, 'parse'])->name('admin.parser.parse');
        Route::patch('/records/{id}', [ParserController::class, 'updateRecord'])->name('admin.parser.update_record');
        Route::post('/records/approve-save', [ParserController::class, 'approveAndSave'])->name('admin.parser.approve_save');
        Route::post('/records/reject', [ParserController::class, 'rejectRecords'])->name('admin.parser.reject');
        Route::get('/export', [ParserController::class, 'exportCsv'])->name('admin.parser.export');
        Route::get('/locations', [ParserController::class, 'locations'])->name('admin.parser.locations');
        Route::post('/locations', [ParserController::class, 'storeLocation'])->name('admin.parser.locations.store');
        Route::post('/locations/blocks/{id}/toggle', [ParserController::class, 'toggleBlock'])->name('admin.parser.locations.toggle_block');
    });

    // Global Property Leads Intelligence System
    Route::prefix('intelligence')->group(function () {
        Route::get('/', [LeadsIntelligenceController::class, 'dashboard'])->name('admin.intel.dashboard');
        Route::post('/ingest', [LeadsIntelligenceController::class, 'ingestMessage'])->name('admin.intel.ingest');
        Route::get('/search', [LeadsIntelligenceController::class, 'search'])->name('admin.intel.search');
        Route::post('/saved-searches', [LeadsIntelligenceController::class, 'saveSearch'])->name('admin.intel.save_search');
        Route::get('/properties/{id}', [LeadsIntelligenceController::class, 'showProperty'])->name('admin.intel.property_show');
        Route::get('/review', [LeadsIntelligenceController::class, 'reviewQueue'])->name('admin.intel.review');
        Route::post('/review/{id}', [LeadsIntelligenceController::class, 'reviewProperty'])->name('admin.intel.review_action');
        Route::post('/duplicates/{id}/resolve', [LeadsIntelligenceController::class, 'resolveDuplicate'])->name('admin.intel.resolve_duplicate');
        Route::post('/reprocess/{messageId}', [LeadsIntelligenceController::class, 'reprocessMessage'])->name('admin.intel.reprocess');
        Route::get('/agents', [LeadsIntelligenceController::class, 'agents'])->name('admin.intel.agents');
        Route::get('/locations', [LeadsIntelligenceController::class, 'locations'])->name('admin.intel.locations');
        Route::post('/locations', [LeadsIntelligenceController::class, 'storeLocation'])->name('admin.intel.locations.store');
        Route::post('/locations/verify-all', [LeadsIntelligenceController::class, 'verifyAllLocations'])->name('admin.intel.locations.verify_all');
        Route::post('/import', [LeadsIntelligenceController::class, 'importProperties'])->name('admin.intel.import');
        Route::get('/export/properties', [LeadsIntelligenceController::class, 'exportProperties'])->name('admin.intel.export_properties');
        Route::get('/export/agents', [LeadsIntelligenceController::class, 'exportAgents'])->name('admin.intel.export_agents');
        Route::get('/export/demands', [LeadsIntelligenceController::class, 'exportDemands'])->name('admin.intel.export_demands');
    });

    // Immutable Audit Logs
    Route::prefix('audit-logs')->group(function () {
        Route::get('/', [AuditLogWebController::class, 'index'])->name('admin.audit_logs.index');
        Route::get('/export', [AuditLogWebController::class, 'export'])->name('admin.audit_logs.export');
    });
});
