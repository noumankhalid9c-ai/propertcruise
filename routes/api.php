<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TenantRegistrationController;
use App\Http\Controllers\Public\AmenityController;
use App\Http\Controllers\Public\LiveTickerController;
use App\Http\Controllers\Public\LocationLookupController;
use App\Http\Controllers\Public\PhoneVerificationController;
use App\Http\Controllers\Public\PublicListingController;
use App\Http\Controllers\Public\UserPreferenceController;
use App\Http\Controllers\SuperAdmin\AgencyVerificationController as SuperAdminAgencyVerificationController;
use App\Http\Controllers\SuperAdmin\CompanyManagementController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\DisputeResolutionController;
use App\Http\Controllers\SuperAdmin\LocationDirectoryController;
use App\Http\Controllers\SuperAdmin\PackageManagementController;
use App\Http\Controllers\SuperAdmin\PropertyModerationController;
use App\Http\Controllers\Tenant\AgencyVerificationController as TenantAgencyVerificationController;
use App\Http\Controllers\Tenant\AttendanceController;
use App\Http\Controllers\Tenant\CommissionWebController;
use App\Http\Controllers\Tenant\CompanySettingsController;
use App\Http\Controllers\Tenant\DealController;
use App\Http\Controllers\Tenant\FinanceController;
use App\Http\Controllers\Tenant\LeadCrmController;
use App\Http\Controllers\Tenant\LeaveController;
use App\Http\Controllers\Tenant\MarketingController;
use App\Http\Controllers\Tenant\PayrollController;
use App\Http\Controllers\Tenant\PropertyManagementController as TenantPropertyController;
use App\Http\Controllers\Tenant\StaffManagementController;
use App\Http\Controllers\Tenant\TaskController;
use App\Http\Controllers\Tenant\WorkspaceDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Propert Cruise Platform (v1 Complete Ecosystem)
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

    // Phone OTP Verification
    Route::prefix('phone')->group(function () {
        Route::post('send-otp', [PhoneVerificationController::class, 'sendOtp']);
        Route::post('verify-otp', [PhoneVerificationController::class, 'verifyOtp']);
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

    // Google Sheets Apps Script Webhook for Instant Ticker Sync
    Route::post('ticker/webhook', [LiveTickerController::class, 'webhook'])->name('api.ticker.webhook');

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
            Route::post('companies', [CompanyManagementController::class, 'store']);
            Route::get('companies/{id}', [CompanyManagementController::class, 'show']);
            Route::post('companies/{id}/suspend', [CompanyManagementController::class, 'suspend']);
            Route::post('companies/{id}/reactivate', [CompanyManagementController::class, 'reactivate']);
            Route::post('companies/{id}/upgrade', [CompanyManagementController::class, 'upgradePackage']);

            // Property Moderation & Fraud Prevention Queue
            Route::prefix('moderation')->group(function () {
                Route::get('stats', [PropertyModerationController::class, 'stats']);
                Route::get('/', [PropertyModerationController::class, 'index']);
                Route::get('pending', [PropertyModerationController::class, 'pending']);
                Route::get('{id}', [PropertyModerationController::class, 'show']);
                Route::post('{id}', [PropertyModerationController::class, 'moderate']);
                Route::get('reports', [PropertyModerationController::class, 'reports']);
                Route::post('reports/{id}/resolve', [PropertyModerationController::class, 'resolveReport']);
            });

            // Agency Business Verification Queue
            Route::prefix('agencies')->group(function () {
                Route::get('verification', [SuperAdminAgencyVerificationController::class, 'index']);
                Route::get('{id}/verification', [SuperAdminAgencyVerificationController::class, 'show']);
                Route::post('{id}/verify', [SuperAdminAgencyVerificationController::class, 'verify']);
                Route::post('{id}/reject', [SuperAdminAgencyVerificationController::class, 'reject']);
                Route::post('{id}/suspend', [SuperAdminAgencyVerificationController::class, 'suspend']);
            });

            // Lead Dispute Review Queue
            Route::prefix('disputes')->group(function () {
                Route::get('/', [DisputeResolutionController::class, 'index']);
                Route::post('{id}/resolve', [DisputeResolutionController::class, 'resolve']);
            });

            // Package & Subscription Configurator
            Route::apiResource('packages', PackageManagementController::class);

            // Dynamic Lahore Location Directory Management
            Route::apiResource('locations', LocationDirectoryController::class);
        });

    // ==========================================
    // 4. B2B TENANT AGENCY WORKSPACE (Agency OS)
    // ==========================================
    Route::middleware(['auth:sanctum', 'tenant', 'tenant.active'])
        ->prefix('tenant')
        ->group(function () {
            // Agency Operating Dashboard & Quotas
            Route::get('dashboard', [WorkspaceDashboardController::class, 'index']);
            Route::get('reports/kpis', [WorkspaceDashboardController::class, 'kpis']);
            Route::get('reports/export/leads', [WorkspaceDashboardController::class, 'exportLeads']);
            Route::get('reports/export/financials', [WorkspaceDashboardController::class, 'exportFinancials']);

            // Agency Profile & Branding Settings
            Route::get('settings', [CompanySettingsController::class, 'show']);
            Route::put('settings', [CompanySettingsController::class, 'update']);

            // Staff & RBAC Management (Enforces Package Staff Limit)
            Route::apiResource('staff', StaffManagementController::class);

            // B2B Property Inventory (Enforces Package Listing Limit)
            Route::post('properties/draft', [TenantPropertyController::class, 'saveDraft']);
            Route::post('properties/{id}/submit-draft', [TenantPropertyController::class, 'submitDraft']);
            Route::post('properties/{id}/resubmit', [TenantPropertyController::class, 'resubmit']);
            Route::post('properties/{id}/archive', [TenantPropertyController::class, 'archive']);
            Route::apiResource('properties', TenantPropertyController::class);

            // Agency Business Verification
            Route::prefix('agency/verification')->group(function () {
                Route::get('/', [TenantAgencyVerificationController::class, 'status']);
                Route::post('/', [TenantAgencyVerificationController::class, 'submit']);
            });

            // CRM Leads & Kanban Sales Pipeline
            Route::prefix('crm')->group(function () {
                Route::get('kanban', [LeadCrmController::class, 'kanban']);
                Route::post('leads/{id}/stage', [LeadCrmController::class, 'updateStage']);
                Route::post('leads/{id}/assign-agent', [LeadCrmController::class, 'assignAgent']);
                Route::post('leads/{id}/activity', [LeadCrmController::class, 'logActivity']);
                Route::post('leads/{id}/dispute', [LeadCrmController::class, 'dispute']);
            });

            // Deals & Transactions
            Route::apiResource('deals', DealController::class);
            Route::post('deals/{id}/approve', [DealController::class, 'approve']);
            Route::post('deals/{id}/installments', [DealController::class, 'addInstallment']);

            // Payroll & Payslips
            Route::apiResource('payrolls', PayrollController::class);
            Route::post('payrolls/generate', [PayrollController::class, 'generate']);
            Route::post('payrolls/{id}/approve', [PayrollController::class, 'approve']);
            Route::post('payrolls/{id}/pay', [PayrollController::class, 'pay']);

            // Financial Management & Accounting
            Route::prefix('finance')->group(function () {
                Route::get('accounts', [FinanceController::class, 'accounts']);
                Route::get('transactions', [FinanceController::class, 'transactions']);
                Route::post('transactions', [FinanceController::class, 'storeTransaction']);
                Route::get('pnl', [FinanceController::class, 'profitAndLoss']);
            });

            // Internal Tasks & Assignments
            Route::apiResource('tasks', TaskController::class);
            Route::post('tasks/{id}/status', [TaskController::class, 'updateStatus']);

            // HR, Attendance & Leave Management
            Route::prefix('hr')->group(function () {
                // Attendance
                Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);
                Route::post('attendance/check-out', [AttendanceController::class, 'checkOut']);
                Route::get('attendance', [AttendanceController::class, 'index']);
                Route::post('attendance/{id}/correct', [AttendanceController::class, 'correct']);

                // Leave Management
                Route::get('leaves', [LeaveController::class, 'index']);
                Route::post('leaves', [LeaveController::class, 'store']);
                Route::get('leaves/balance', [LeaveController::class, 'balance']);
                Route::post('leaves/{id}/approve', [LeaveController::class, 'approve']);
                Route::post('leaves/{id}/reject', [LeaveController::class, 'reject']);
            });

            // Configurable Commissions & Statements
            Route::prefix('commissions')->group(function () {
                Route::get('rules', [CommissionWebController::class, 'rules']);
                Route::post('rules', [CommissionWebController::class, 'storeRule']);
                Route::get('statement', [CommissionWebController::class, 'statement']);
                Route::get('report', [CommissionWebController::class, 'report']);
            });

            // Marketing & AI Tools
            Route::prefix('marketing')->group(function () {
                Route::post('ai-copy/{propertyId}', [MarketingController::class, 'generateAiCopy']);
                Route::post('schedule-post', [MarketingController::class, 'schedulePost']);
                Route::post('whatsapp', [MarketingController::class, 'sendWhatsApp']);
            });
        });

    // Global Property Leads Intelligence API (Sanctum + Rate Limited)
    Route::middleware(['auth:sanctum', 'account.active', 'role.super_admin', 'throttle:60,1'])
        ->prefix('intelligence')
        ->group(function () {
            Route::post('ingest', function (\App\Http\Requests\Intelligence\IngestScraperMessageRequest $request) {
                $msg = \App\Models\ScraperMessage::create([
                    'user_id' => $request->user()->id,
                    'batch_uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'message_index' => 1,
                    'raw_message' => $request->validated('raw_message'),
                    'status' => 'queued',
                    'received_at' => now(),
                ]);
                \App\Jobs\ProcessScrapedMessageIntelligenceJob::dispatch($msg->id);
                return response()->json(['ok' => true, 'message_id' => $msg->id], 201);
            });

            Route::get('properties', function (\Illuminate\Http\Request $request) {
                return response()->json(
                    \App\Models\IntelProperty::with(['country:id,name', 'city:id,name', 'society:id,name', 'phase:id,name', 'block:id,name'])
                        ->where('status', '!=', 'merged')
                        ->latest()
                        ->paginate(25)
                );
            });
        });
});
