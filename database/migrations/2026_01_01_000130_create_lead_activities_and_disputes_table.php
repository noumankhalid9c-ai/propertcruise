<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type'); // call_log, meeting, site_visit, note, stage_change, reminder
            $table->text('notes')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('outcome')->nullable(); // completed, cancelled, rescheduled, no_answer
            $table->timestamps();

            $table->index(['lead_id', 'type']);
        });

        Schema::create('lead_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('claimant_user_id')->constrained('users');
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason'); // duplicate, fake_number, wrong_city, unresponsive, out_of_budget
            $table->text('evidence')->nullable();
            $table->string('status')->default('pending'); // pending, approved_credited, rejected
            $table->text('admin_response')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_disputes');
        Schema::dropIfExists('lead_activities');
    }
};

