<?php

use App\Enums\LocationType;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\Public\LiveTickerController;
use App\Http\Controllers\SuperAdmin\AgencyManagementWebController;
use App\Http\Controllers\SuperAdmin\AuditLogWebController;
use App\Http\Controllers\SuperAdmin\GlobalAttendanceController;
use App\Http\Controllers\SuperAdmin\GlobalLeadWebController;
use App\Http\Controllers\SuperAdmin\InventoryBankController;
use App\Http\Controllers\SuperAdmin\LeadsIntelligenceController;
use App\Http\Controllers\SuperAdmin\ModerationWebController;
use App\Http\Controllers\SuperAdmin\ParserController;
use App\Http\Controllers\SuperAdmin\PlatformSettingsController;
use App\Http\Controllers\SuperAdmin\RequirementsController;
use App\Http\Controllers\SuperAdmin\TickerAdminController;
use App\Http\Controllers\SuperAdmin\UserWebController as SuperAdminUserWebController;
use App\Http\Controllers\Tenant\LeaveAndShiftController;
use App\Http\Controllers\Tenant\RoleWebController as TenantRoleWebController;
use App\Http\Controllers\Tenant\UserWebController as TenantUserWebController;
use App\Http\Controllers\Tenant\WorkspaceAttendanceController;
use App\Http\Controllers\Tenant\WorkspaceInventoryController;
use App\Http\Controllers\Tenant\WorkspaceLeadController;
use App\Http\Controllers\Tenant\WorkspaceParserController;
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

// Employee Invitation Password Setup
Route::get('/workspace/invitation/{token}', [TenantUserWebController::class, 'acceptInvitationForm'])->name('workspace.invitation.form');
Route::post('/workspace/invitation/{token}', [TenantUserWebController::class, 'acceptInvitation'])->name('workspace.invitation.accept');

// 8. B2B Agency CRM Workspace & Super Admin Control Center
Route::middleware(['auth', 'account.active', 'attendance.required'])->group(function () {
    Route::get('/workspace', [PortalViewController::class, 'workspace'])->name('workspace');
    Route::get('/workspace/dashboard', [PortalViewController::class, 'workspace'])->name('workspace.dashboard');
});
Route::get('/admin', [PortalViewController::class, 'admin'])->name('admin.dashboard');

// 9. Authenticated User Profile, Settings & Login History
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [PortalViewController::class, 'profile'])->name('profile');
    Route::post('/profile', [PortalViewController::class, 'updateProfile']);
    Route::get('/settings', [PortalViewController::class, 'settings'])->name('settings');
    Route::post('/settings/password', [PortalViewController::class, 'updatePassword']);
    Route::get('/login-history', [WebAuthController::class, 'loginHistory'])->name('login.history');
});

// 10. B2B Agency User, Attendance, Leave, Shift & Role Management
Route::middleware(['auth', 'account.active', 'attendance.required'])->prefix('workspace')->group(function () {
    Route::post('/heartbeat', [WorkspaceAttendanceController::class, 'heartbeat'])->name('workspace.heartbeat');

    // Agency Leads, Distribution & History (Tenant-Isolated)
    Route::prefix('leads')->group(function () {
        Route::get('/', [WorkspaceLeadController::class, 'index'])->name('workspace.leads.index');
        Route::post('/', [WorkspaceLeadController::class, 'store'])->name('workspace.leads.store');
        Route::get('/distribution', [WorkspaceLeadController::class, 'distribution'])->name('workspace.leads.distribution');
        Route::post('/{id}/assign', [WorkspaceLeadController::class, 'assign'])->whereNumber('id')->name('workspace.leads.assign');
        Route::get('/history', [WorkspaceLeadController::class, 'history'])->name('workspace.leads.history');
    });

    // Agency Inventory Bank (Tenant-Isolated)
    Route::prefix('inventory')->group(function () {
        Route::get('/', [WorkspaceInventoryController::class, 'index'])->name('workspace.inventory.index');
        Route::post('/manual', [WorkspaceInventoryController::class, 'storeManual'])->name('workspace.inventory.store_manual');
        Route::patch('/{id}', [WorkspaceInventoryController::class, 'update'])->whereNumber('id')->name('workspace.inventory.update');
        Route::delete('/{id}', [WorkspaceInventoryController::class, 'destroy'])->whereNumber('id')->name('workspace.inventory.destroy');
        Route::post('/bulk-delete', [WorkspaceInventoryController::class, 'bulkDelete'])->name('workspace.inventory.bulk_delete');
        Route::post('/{id}/star', [WorkspaceInventoryController::class, 'toggleStar'])->whereNumber('id')->name('workspace.inventory.toggle_star');
        Route::post('/{id}/convert-lead', [WorkspaceInventoryController::class, 'convertToLead'])->whereNumber('id')->name('workspace.inventory.convert_lead');
        Route::get('/export', [WorkspaceInventoryController::class, 'exportCsv'])->name('workspace.inventory.export');
    });

    // Agency Requirements (Tenant-Isolated)
    Route::prefix('requirements')->group(function () {
        Route::get('/', [WorkspaceInventoryController::class, 'requirementsIndex'])->name('workspace.requirements.index');
        Route::get('/{id}/history', [WorkspaceInventoryController::class, 'requirementHistory'])->whereNumber('id')->name('workspace.requirements.history');
        Route::post('/{id}/comments', [WorkspaceInventoryController::class, 'storeRequirementComment'])->whereNumber('id')->name('workspace.requirements.comments.store');
    });

    // Agency Magic Tool / Parser (Tenant-Isolated)
    Route::prefix('parser')->group(function () {
        Route::get('/', [WorkspaceParserController::class, 'index'])->name('workspace.parser.index');
        Route::post('/parse', [WorkspaceParserController::class, 'parse'])->name('workspace.parser.parse');
        Route::patch('/records/{id}', [WorkspaceParserController::class, 'updateRecord'])->whereNumber('id')->name('workspace.parser.update_record');
        Route::post('/records/approve-save', [WorkspaceParserController::class, 'approveAndSave'])->name('workspace.parser.approve_save');
        Route::post('/records/reject', [WorkspaceParserController::class, 'rejectRecords'])->name('workspace.parser.reject');
        Route::get('/export', [WorkspaceParserController::class, 'exportCsv'])->name('workspace.parser.export');
    });

    // Attendance, Breaks, Live Dashboard & Reports
    Route::prefix('attendance')->group(function () {
        Route::get('/check-in', [WorkspaceAttendanceController::class, 'checkInScreen'])->name('workspace.attendance.checkin_screen');
        Route::post('/check-in', [WorkspaceAttendanceController::class, 'storeCheckIn'])->middleware('throttle:20,1')->name('workspace.attendance.checkin');
        Route::post('/check-out', [WorkspaceAttendanceController::class, 'storeCheckOut'])->middleware('throttle:20,1')->name('workspace.attendance.checkout');
        Route::post('/breaks/start', [WorkspaceAttendanceController::class, 'startBreak'])->name('workspace.attendance.breaks.start');
        Route::post('/breaks/end', [WorkspaceAttendanceController::class, 'endBreak'])->name('workspace.attendance.breaks.end');
        Route::get('/my', [WorkspaceAttendanceController::class, 'myDashboard'])->name('workspace.attendance.my');
        Route::get('/today', [WorkspaceAttendanceController::class, 'todayDashboard'])->name('workspace.attendance.today');
        Route::get('/employees/{userId}/daily-report', [WorkspaceAttendanceController::class, 'employeeDailyReport'])->whereNumber('userId')->name('workspace.attendance.daily_report');
        Route::get('/reports', [WorkspaceAttendanceController::class, 'reports'])->name('workspace.attendance.reports');

        // Leaves, Corrections & Shifts
        Route::get('/leaves', [LeaveAndShiftController::class, 'leavesIndex'])->name('workspace.attendance.leaves');
        Route::post('/leaves', [LeaveAndShiftController::class, 'storeLeave'])->name('workspace.attendance.leaves.store');
        Route::post('/leaves/{id}/action', [LeaveAndShiftController::class, 'actionLeave'])->whereNumber('id')->name('workspace.attendance.leaves.action');

        Route::get('/corrections', [LeaveAndShiftController::class, 'correctionsIndex'])->name('workspace.attendance.corrections');
        Route::post('/corrections', [LeaveAndShiftController::class, 'storeCorrection'])->name('workspace.attendance.corrections.store');
        Route::post('/corrections/{id}/action', [LeaveAndShiftController::class, 'actionCorrection'])->whereNumber('id')->name('workspace.attendance.corrections.action');

        Route::get('/shifts', [LeaveAndShiftController::class, 'shiftsIndex'])->name('workspace.attendance.shifts');
        Route::post('/shifts', [LeaveAndShiftController::class, 'storeShift'])->name('workspace.attendance.shifts.store');
        Route::post('/holidays', [LeaveAndShiftController::class, 'storeHoliday'])->name('workspace.attendance.holidays.store');
    });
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
    Route::get('/attendance', [GlobalAttendanceController::class, 'index'])->name('admin.attendance.index');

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
        Route::post('/bulk-delete', [InventoryBankController::class, 'bulkDelete'])->name('admin.inventory.bulk_delete');
        Route::patch('/{id}', [InventoryBankController::class, 'update'])->whereNumber('id')->name('admin.inventory.update');
        Route::delete('/{id}', [InventoryBankController::class, 'destroy'])->whereNumber('id')->name('admin.inventory.destroy');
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
