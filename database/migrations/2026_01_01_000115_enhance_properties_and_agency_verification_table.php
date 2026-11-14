<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add phone_verified_at to users table
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
        });

        // 2. Enhance properties table
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('verified_by_user_id')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->after('verified_by_user_id');
            $table->timestamp('submitted_at')->nullable()->after('published_at');
            $table->foreignId('duplicate_of_property_id')->nullable()->after('submitted_at')->constrained('properties')->nullOnDelete();
            $table->boolean('is_duplicate_dismissed')->default(false)->after('duplicate_of_property_id');
            $table->integer('duplicate_similarity_score')->nullable()->after('is_duplicate_dismissed');
            $table->timestamp('phone_verified_at')->nullable()->after('duplicate_similarity_score');
            $table->string('rejection_reason')->nullable()->after('phone_verified_at');
            $table->text('rejection_notes')->nullable()->after('rejection_reason');
            $table->text('internal_notes')->nullable()->after('rejection_notes');
            $table->timestamp('expiry_notified_at')->nullable()->after('expires_at');

            $table->index(['moderation_status', 'is_public']);
            $table->index(['expires_at', 'moderation_status']);
        });

        // 3. Enhance companies table for Agency Verification
        Schema::table('companies', function (Blueprint $table) {
            $table->string('registered_business_name')->nullable()->after('name');
            $table->string('business_registration_number')->nullable()->after('registered_business_name');
            $table->string('website')->nullable()->after('whatsapp');
            $table->string('representative_name')->nullable()->after('website');
            $table->string('verification_status')->default('not_submitted')->after('is_verified'); // not_submitted, pending_verification, verified, rejected, suspended
            $table->text('verification_notes')->nullable()->after('verification_status');
            $table->json('verification_documents')->nullable()->after('verification_notes');
            $table->foreignId('verified_by_user_id')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
        });

        // 4. Create phone_verifications table
        Schema::create('phone_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone')->index();
            $table->string('otp_code');
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->integer('attempts')->default(0);
            $table->string('method')->default('sms');
            $table->timestamps();

            $table->index(['phone', 'verified_at']);
        });

        // 5. Enhance property_reports table
        Schema::table('property_reports', function (Blueprint $table) {
            $table->string('reporter_name')->nullable()->after('reporter_user_id');
            $table->string('reporter_email')->nullable()->after('reporter_name');
            $table->string('reporter_phone')->nullable()->after('reporter_email');
            $table->string('evidence_attachment')->nullable()->after('details');
            $table->text('admin_notes')->nullable()->after('evidence_attachment');
            $table->foreignId('resolved_by_user_id')->nullable()->after('admin_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable()->after('resolved_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('property_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by_user_id');
            $table->dropColumn([
                'reporter_name',
                'reporter_email',
                'reporter_phone',
                'evidence_attachment',
                'admin_notes',
                'resolved_at',
            ]);
        });

        Schema::dropIfExists('phone_verifications');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropColumn([
                'registered_business_name',
                'business_registration_number',
                'website',
                'representative_name',
                'verification_status',
                'verification_notes',
                'verification_documents',
            ]);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropConstrainedForeignId('duplicate_of_property_id');
            $table->dropIndex(['moderation_status', 'is_public']);
            $table->dropIndex(['expires_at', 'moderation_status']);
            $table->dropColumn([
                'published_at',
                'submitted_at',
                'is_duplicate_dismissed',
                'duplicate_similarity_score',
                'phone_verified_at',
                'rejection_reason',
                'rejection_notes',
                'internal_notes',
                'expiry_notified_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });
    }
};
