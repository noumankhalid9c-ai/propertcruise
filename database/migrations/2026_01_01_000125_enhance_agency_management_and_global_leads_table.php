<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance companies table for agency management
        Schema::table('companies', function (Blueprint $table) {
            $table->string('agency_code', 30)->nullable()->unique()->after('id');
            $table->text('description')->nullable()->after('representative_name');
            $table->foreignId('owner_id')->nullable()->after('verified_by_user_id')->constrained('users')->nullOnDelete();
        });

        // 2. Enhance leads table for global lead distribution
        Schema::table('leads', function (Blueprint $table) {
            $table->string('lead_code', 30)->nullable()->unique()->after('id');
            $table->string('purpose', 30)->default('for_sale')->after('preferred_size');
            $table->string('preferred_city', 100)->default('Lahore')->after('purpose');
            $table->string('preferred_society', 100)->nullable()->after('preferred_city');
            $table->decimal('budget', 15, 2)->nullable()->after('preferred_society');
            $table->text('additional_requirements')->nullable()->after('notes');
            $table->string('assignment_status', 30)->default('unassigned')->after('status');
            $table->foreignId('assigned_by_user_id')->nullable()->after('creator_user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('last_followup_at')->nullable()->after('sla_expires_at');
            $table->timestamp('next_followup_at')->nullable()->after('last_followup_at');

            $table->index(['company_id', 'assignment_status']);
            $table->index(['assignment_status', 'created_at']);
        });

        // 3. Create lead_assignment_histories table
        Schema::create('lead_assignment_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('from_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('to_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assignment_type', 50)->default('global_to_agency');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['lead_id', 'created_at']);
            $table->index(['to_company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_assignment_histories');

        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_by_user_id');
            $table->dropIndex(['company_id', 'assignment_status']);
            $table->dropIndex(['assignment_status', 'created_at']);
            $table->dropColumn([
                'lead_code',
                'purpose',
                'preferred_city',
                'preferred_society',
                'budget',
                'additional_requirements',
                'assignment_status',
                'last_followup_at',
                'next_followup_at',
            ]);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['agency_code', 'description']);
        });
    }
};

