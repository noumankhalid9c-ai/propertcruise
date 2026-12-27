<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\AgencyTask;
use App\Models\Attendance;
use App\Models\AttendanceBreak;
use App\Models\AttendanceCorrection;
use App\Models\Company;
use App\Models\EmployeeDailyReport;
use App\Models\EmployeeShift;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeaveRequest;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\EmployeeWorkReportService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeAttendanceAndWorkTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createAgencyWithOwner(string $name, string $ownerEmail): array
    {
        $pkg = Package::first() ?? Package::create([
            'name' => 'Pro',
            'slug' => 'pro-' . uniqid(),
            'tier' => 'premium',
            'monthly_price' => 35000,
            'staff_limit' => 50,
            'listing_limit' => 200,
            'monthly_leads_limit' => 500,
            'storage_mb' => 2048,
            'is_public' => true,
        ]);

        $company = Company::create([
            'name' => $name,
            'slug' => str($name)->slug() . '-' . uniqid(),
            'email' => 'info-' . uniqid() . '@agency.pk',
            'is_active' => true,
            'status' => 'active',
        ]);

        Subscription::create([
            'company_id' => $company->id,
            'package_id' => $pkg->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $ownerRole = Role::where('slug', UserRole::COMPANY_OWNER->value)->firstOrFail();

        $owner = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => $name . ' Owner',
            'email' => $ownerEmail,
            'password' => Hash::make('Password123!'),
            'is_active' => true,
            'status' => 'active',
        ]);
        $owner->roles()->attach($ownerRole->id);

        return [$company, $owner];
    }

    private function createAgent(Company $company, string $name, string $email): User
    {
        $role = Role::where('slug', UserRole::AGENT->value)->firstOrFail();
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'user_type' => UserType::TENANT_STAFF,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'is_active' => true,
            'status' => 'active',
            'department' => 'Sales',
        ]);
        $user->roles()->attach($role->id);
        return $user;
    }

    public function test_agency_owner_creates_employee_with_forced_tenant_id_and_tenant_isolation(): void
    {
        [$companyA, $ownerA] = $this->createAgencyWithOwner('Agency A', 'owner-a@test.pk');
        [$companyB, $ownerB] = $this->createAgencyWithOwner('Agency B', 'owner-b@test.pk');

        // Mark ownerA checked in so middleware lets them use workspace
        app(AttendanceService::class)->checkIn($ownerA);
        app(AttendanceService::class)->checkIn($ownerB);

        // Attempt to spoof company_id = companyB->id and assign multiple roles
        $this->actingAs($ownerA)
            ->post('/workspace/users', [
                'name' => 'Ali Sales',
                'email' => 'ali@agencya.pk',
                'roles' => [UserRole::AGENT->value, UserRole::TEAM_LEADER->value],
                'company_id' => $companyB->id,
                'creation_mode' => 'password',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect('/workspace/users');

        $ali = User::withoutGlobalScopes()->where('email', 'ali@agencya.pk')->firstOrFail();
        $this->assertSame($companyA->id, $ali->company_id);
        $this->assertNotEmpty($ali->employee_id);
        $this->assertCount(2, $ali->roles);
        $this->assertTrue($ali->hasRole(UserRole::AGENT->value));
        $this->assertTrue($ali->hasRole(UserRole::TEAM_LEADER->value));

        // Agency B owner cannot view Agency A's employee or daily report
        $this->actingAs($ownerB)
            ->get("/workspace/users/{$ali->id}")
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->get("/workspace/attendance/employees/{$ali->id}/daily-report")
            ->assertNotFound();

        // Agency A owner sees only Agency A employees on today dashboard
        $this->actingAs($ownerA)
            ->get('/workspace/attendance/today')
            ->assertOk()
            ->assertSee('Ali Sales')
            ->assertDontSee('Agency B Owner');
    }

    public function test_first_login_requires_attendance_no_duplicates_and_24h_rule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 09:05:00', 'Asia/Karachi'));
        try {
            [$company, $owner] = $this->createAgencyWithOwner('Alpha Realty', 'owner-alpha@test.pk');
            $agent = $this->createAgent($company, 'Zain Agent', 'zain@alpha.pk');

            // First login: accessing /workspace redirects to check-in screen
            $this->actingAs($agent)
                ->get('/workspace')
                ->assertRedirect('/workspace/attendance/check-in');

            // Profile and check-in screen remain accessible
            $this->actingAs($agent)
                ->get('/workspace/attendance/check-in')
                ->assertOk()
                ->assertSee('Good Morning');

            // Explicit check-in
            $this->actingAs($agent)
                ->post('/workspace/attendance/check-in')
                ->assertRedirect('/workspace');

            // Repeated check-in / refresh does not create duplicate records
            $this->actingAs($agent)
                ->post('/workspace/attendance/check-in');

            $this->assertSame(1, Attendance::withoutGlobalScopes()->where('user_id', $agent->id)->count());

            // Same workday: requiresCheckIn is false
            $svc = app(AttendanceService::class);
            $this->assertFalse($svc->requiresCheckIn($agent));

            // After 24+ hours with no record for the new workday: requiresCheckIn is true
            $future = now()->addHours(25);
            $this->assertTrue($svc->requiresCheckIn($agent, $future));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_timezone_overnight_shift_late_calculation_breaks_and_checkout(): void
    {
        [$company, $owner] = $this->createAgencyWithOwner('Beta Realty', 'owner-beta@test.pk');
        $agent = $this->createAgent($company, 'Bilal Agent', 'bilal@beta.pk');

        $shift = EmployeeShift::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Day Shift',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'half_day_threshold_minutes' => 240,
            'max_break_minutes' => 60,
            'idle_threshold_minutes' => 15,
            'timezone' => 'Asia/Karachi',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            'is_default' => true,
            'is_active' => true,
        ]);
        $agent->update(['shift_id' => $shift->id]);

        $svc = app(AttendanceService::class);

        // 09:30 AM Asia/Karachi -> Late by 30 minutes
        $checkInTime = Carbon::parse('2026-12-28 09:30:00', 'Asia/Karachi')->utc();
        $att = $svc->checkIn($agent, false, '127.0.0.1', $checkInTime);
        $this->assertSame('late', $att->status);
        $this->assertSame(30, $att->late_minutes);

        // Start & end break (30 mins); simultaneous break blocked
        $breakStart = Carbon::parse('2026-12-28 13:00:00', 'Asia/Karachi')->utc();
        $svc->startBreak($agent, 'lunch', null, $breakStart);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        try {
            $svc->startBreak($agent, 'tea', null, $breakStart->copy()->addMinutes(5));
        } catch (\Illuminate\Validation\ValidationException $e) {
            // End the break properly at 13:30
            $breakEnd = Carbon::parse('2026-12-28 13:30:00', 'Asia/Karachi')->utc();
            $ended = $svc->endBreak($agent, $breakEnd);
            $this->assertSame(30, $ended->duration_minutes);

            // Checkout at 18:00 -> gross 510m - 30m break = 480m (8.00 hours)
            $checkOutTime = Carbon::parse('2026-12-28 18:00:00', 'Asia/Karachi')->utc();
            $checkedOut = $svc->checkOut($agent, false, $checkOutTime);
            $this->assertSame(30, $checkedOut->total_break_minutes);
            $this->assertSame(480, $checkedOut->net_working_minutes);
            $this->assertSame('checked_out', $checkedOut->live_status);

            // Overnight shift test: 2026-12-29 02:00 AM belongs to 2026-12-28
            $nightShift = EmployeeShift::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'name' => 'Night Shift',
                'start_time' => '22:00:00',
                'end_time' => '06:00:00',
                'is_overnight' => true,
                'timezone' => 'Asia/Karachi',
                'is_active' => true,
            ]);
            $agent->update(['shift_id' => $nightShift->id]);
            $agent->refresh();
            $twoAm = Carbon::parse('2026-12-29 02:00:00', 'Asia/Karachi')->utc();
            $this->assertSame('2026-12-28', $svc->currentWorkdayDate($agent, $twoAm));

            throw $e;
        }
    }

    public function test_live_status_idle_detection_and_missing_checkout_flagging(): void
    {
        [$company, $owner] = $this->createAgencyWithOwner('Gamma Realty', 'owner-gamma@test.pk');
        $agent = $this->createAgent($company, 'Sara Agent', 'sara@gamma.pk');

        $shift = EmployeeShift::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name' => 'Office',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'idle_threshold_minutes' => 15,
            'timezone' => 'Asia/Karachi',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            'is_default' => true,
            'is_active' => true,
        ]);

        $svc = app(AttendanceService::class);
        $in = Carbon::parse('2026-12-28 09:00:00', 'Asia/Karachi')->utc();
        $att = $svc->checkIn($agent, false, null, $in);

        // Active right after check-in
        $this->assertSame('working', $svc->computeLiveStatus($agent, $att->load('breaks'), $shift, $in->copy()->addMinutes(5)));

        // Idle after 20 mins with no heartbeat
        $this->assertSame('idle', $svc->computeLiveStatus($agent, $att->load('breaks'), $shift, $in->copy()->addMinutes(20)));

        // Scheduled command flags missing checkout after shift end + 1h
        Carbon::setTestNow(Carbon::parse('2026-12-28 20:00:00', 'Asia/Karachi'));
        Artisan::call('attendance:process-daily', ['--date' => '2026-12-28']);
        Carbon::setTestNow();

        $att->refresh();
        $this->assertTrue($att->is_incomplete);
        $this->assertSame('incomplete', $att->live_status);
    }

    public function test_correction_approval_approved_leave_daily_reports_and_super_admin_oversight(): void
    {
        [$company, $owner] = $this->createAgencyWithOwner('Delta Realty', 'owner-delta@test.pk');
        $agent = $this->createAgent($company, 'Usman Agent', 'usman@delta.pk');

        $svc = app(AttendanceService::class);
        $svc->checkIn($owner);
        $att = $svc->checkIn($agent);

        // Unauthorized agent cannot approve their own correction
        $this->actingAs($agent)
            ->post('/workspace/attendance/corrections', [
                'date' => $att->date->toDateString(),
                'requested_check_in' => '09:00',
                'requested_check_out' => '18:00',
                'reason' => 'Forgot to check out',
            ])
            ->assertRedirect();

        $correction = AttendanceCorrection::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($agent)
            ->post("/workspace/attendance/corrections/{$correction->id}/action", ['decision' => 'approved'])
            ->assertForbidden();

        // Owner approves correction
        $this->actingAs($owner)
            ->post("/workspace/attendance/corrections/{$correction->id}/action", ['decision' => 'approved'])
            ->assertRedirect();

        $correction->refresh();
        $this->assertSame('approved', $correction->status);

        // Approved leave prevents absent marking
        $leaveDate = now()->addDays(3)->toDateString();
        $leave = LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'user_id' => $agent->id,
            'leave_type' => 'annual',
            'start_date' => $leaveDate,
            'end_date' => $leaveDate,
            'total_days' => 1,
            'reason' => 'Family trip',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->post("/workspace/attendance/leaves/{$leave->id}/action", ['decision' => 'approved'])
            ->assertRedirect();

        $leaveAtt = Attendance::withoutGlobalScopes()
            ->where('user_id', $agent->id)
            ->whereDate('date', $leaveDate)
            ->firstOrFail();
        $this->assertSame('on_leave', $leaveAtt->status);

        // Real CRM activity appears in Daily Report and report generation is idempotent
        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'assigned_user_id' => $agent->id,
            'customer_name' => 'Buyer One',
            'phone' => '03001112233',
            'status' => 'new',
        ]);
        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $agent->id,
            'type' => 'call',
            'notes' => 'Discussed 1 Kanal plot',
            'completed_at' => now(),
        ]);
        AgencyTask::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'assigned_user_id' => $agent->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Send brochure',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $reportSvc = app(EmployeeWorkReportService::class);
        $today = $svc->currentWorkdayDate($agent);
        $reportSvc->generateDailyReport($agent, $today);
        $reportSvc->generateDailyReport($agent, $today);

        $this->assertSame(1, EmployeeDailyReport::withoutGlobalScopes()->where('user_id', $agent->id)->whereDate('report_date', $today)->count());
        $rep = EmployeeDailyReport::withoutGlobalScopes()->where('user_id', $agent->id)->whereDate('report_date', $today)->first();
        $this->assertSame(1, $rep->summary['work_summary']['calls_logged']);
        $this->assertSame(1, $rep->summary['work_summary']['tasks_completed']);

        $this->actingAs($owner)
            ->get('/workspace/attendance/reports')
            ->assertOk()
            ->assertSee('Buyer One');

        // Super Admin can view global attendance oversight; agency agent cannot
        $saRole = Role::where('slug', UserRole::SUPER_ADMIN->value)->firstOrFail();
        $superAdmin = User::withoutGlobalScopes()->create([
            'user_type' => UserType::PLATFORM,
            'name' => 'Platform SA',
            'email' => 'sa-att@propertcruise.com',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
            'status' => 'active',
        ]);
        $superAdmin->roles()->attach($saRole->id);

        $this->actingAs($agent)->get('/admin/attendance')->assertForbidden();
        $this->actingAs($superAdmin)
            ->get('/admin/attendance')
            ->assertOk()
            ->assertSee('Delta Realty');
    }
}
