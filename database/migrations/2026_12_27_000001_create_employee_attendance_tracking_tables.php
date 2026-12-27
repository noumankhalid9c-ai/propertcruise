<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Employee Shifts & Working Calendar per Agency
        Schema::create('employee_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->time('start_time')->default('09:00:00');
            $table->time('end_time')->default('18:00:00');
            $table->unsignedInteger('grace_period_minutes')->default(15);
            $table->unsignedInteger('half_day_threshold_minutes')->default(240);
            $table->unsignedInteger('max_break_minutes')->default(60);
            $table->unsignedInteger('idle_threshold_minutes')->default(15);
            $table->boolean('is_overnight')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('allow_wfh')->default(false);
            $table->string('timezone', 64)->default('Asia/Karachi');
            $table->json('working_days')->nullable(); // ["mon","tue","wed","thu","fri","sat"]
            $table->string('department')->nullable();
            $table->string('branch')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        // 2. Agency Holidays
        Schema::create('agency_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title');
            $table->date('holiday_date');
            $table->boolean('is_recurring')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'holiday_date']);
        });

        // 3. Extend users table for Employee Management & Live Activity
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'team')) {
                $table->string('team')->nullable()->after('branch');
            }
            if (!Schema::hasColumn('users', 'employment_type')) {
                $table->string('employment_type', 30)->default('full_time')->after('joining_date');
            }
            if (!Schema::hasColumn('users', 'base_salary')) {
                $table->decimal('base_salary', 12, 2)->nullable()->after('employment_type');
            }
            if (!Schema::hasColumn('users', 'shift_id')) {
                $table->foreignId('shift_id')->nullable()->after('base_salary')->constrained('employee_shifts')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'invitation_token')) {
                $table->string('invitation_token', 100)->nullable()->after('remember_token');
            }
            if (!Schema::hasColumn('users', 'invited_at')) {
                $table->timestamp('invited_at')->nullable()->after('invitation_token');
            }
            if (!Schema::hasColumn('users', 'password_set_at')) {
                $table->timestamp('password_set_at')->nullable()->after('invited_at');
            }
            if (!Schema::hasColumn('users', 'last_activity_at')) {
                $table->timestamp('last_activity_at')->nullable()->after('last_login_at');
            }
        });

        // 4. Extend attendances table for 24h rule, timezone shifts, breaks, checkout & live status
        Schema::table('attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('attendances', 'shift_id')) {
                $table->foreignId('shift_id')->nullable()->after('user_id')->constrained('employee_shifts')->nullOnDelete();
            }
            if (!Schema::hasColumn('attendances', 'check_in_at')) {
                $table->timestamp('check_in_at')->nullable()->after('check_in');
            }
            if (!Schema::hasColumn('attendances', 'check_out_at')) {
                $table->timestamp('check_out_at')->nullable()->after('check_out');
            }
            if (!Schema::hasColumn('attendances', 'check_in_method')) {
                $table->string('check_in_method', 30)->default('web')->after('check_out_at');
            }
            if (!Schema::hasColumn('attendances', 'total_break_minutes')) {
                $table->unsignedInteger('total_break_minutes')->default(0)->after('total_hours');
            }
            if (!Schema::hasColumn('attendances', 'net_working_minutes')) {
                $table->unsignedInteger('net_working_minutes')->default(0)->after('total_break_minutes');
            }
            if (!Schema::hasColumn('attendances', 'late_minutes')) {
                $table->unsignedInteger('late_minutes')->default(0)->after('net_working_minutes');
            }
            if (!Schema::hasColumn('attendances', 'early_checkout_minutes')) {
                $table->unsignedInteger('early_checkout_minutes')->default(0)->after('late_minutes');
            }
            if (!Schema::hasColumn('attendances', 'overtime_minutes')) {
                $table->unsignedInteger('overtime_minutes')->default(0)->after('early_checkout_minutes');
            }
            if (!Schema::hasColumn('attendances', 'is_incomplete')) {
                $table->boolean('is_incomplete')->default(false)->after('status');
            }
            if (!Schema::hasColumn('attendances', 'is_work_from_home')) {
                $table->boolean('is_work_from_home')->default(false)->after('is_incomplete');
            }
            if (!Schema::hasColumn('attendances', 'live_status')) {
                $table->string('live_status', 30)->default('not_checked_in')->after('is_work_from_home');
            }
            if (!Schema::hasColumn('attendances', 'last_heartbeat_at')) {
                $table->timestamp('last_heartbeat_at')->nullable()->after('live_status');
            }
            if (!Schema::hasColumn('attendances', 'corrected_by_user_id')) {
                $table->foreignId('corrected_by_user_id')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('attendances', 'corrected_at')) {
                $table->timestamp('corrected_at')->nullable()->after('corrected_by_user_id');
            }
        });

        // 5. Attendance Breaks
        Schema::create('attendance_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('attendance_id')->constrained('attendances')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('break_type', 30)->default('personal'); // lunch, tea, personal, other
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->boolean('is_excessive')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'user_id', 'started_at']);
        });

        // 6. Attendance Corrections & Approval Workflow
        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('original_check_in_at')->nullable();
            $table->timestamp('requested_check_in_at')->nullable();
            $table->timestamp('original_check_out_at')->nullable();
            $table->timestamp('requested_check_out_at')->nullable();
            $table->text('reason');
            $table->string('evidence_path')->nullable();
            $table->string('status', 30)->default('pending'); // pending, approved, rejected
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'user_id', 'date']);
        });

        // 7. Extend Leave Requests + Create Leave Balances
        Schema::table('leave_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_requests', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('reason');
            }
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('leave_type', 40); // annual, sick, casual, emergency, unpaid, other
            $table->decimal('allocated_days', 5, 1)->default(0);
            $table->decimal('used_days', 5, 1)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'year', 'leave_type'], 'leave_bal_unique');
        });

        // 8. Employee Daily Work Activity Logs (Legitimate CRM / Business Actions)
        Schema::create('employee_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('activity_type', 60); // lead_contacted, followup_completed, meeting_scheduled, property_added, deal_closed, task_completed, etc.
            $table->string('related_type', 120)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('description', 500);
            $table->string('source', 60)->default('crm'); // crm, attendance, tasks, properties, deals
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['company_id', 'user_id', 'occurred_at'], 'emp_act_tenant_user_time');
            $table->index(['company_id', 'occurred_at'], 'emp_act_tenant_time');
        });

        // 9. Employee Daily Reports (Idempotent Snapshot)
        Schema::create('employee_daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('report_date');
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->json('summary');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'report_date'], 'emp_daily_rep_unique');
        });

        // 10. Attendance & HR Notifications (Deduplicated)
        Schema::create('attendance_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete(); // subject employee
            $table->foreignId('recipient_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('title');
            $table->text('message');
            $table->date('for_date')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_email_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'recipient_user_id', 'read_at'], 'att_notif_recip_read');
            $table->unique(['company_id', 'recipient_user_id', 'user_id', 'type', 'for_date'], 'att_notif_dedup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_notifications');
        Schema::dropIfExists('employee_daily_reports');
        Schema::dropIfExists('employee_activity_logs');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_breaks');
        Schema::dropIfExists('agency_holidays');
        Schema::dropIfExists('employee_shifts');
    }
};
