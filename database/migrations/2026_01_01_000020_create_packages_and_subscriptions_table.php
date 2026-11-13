<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Basic, Premium, Gold, Custom
            $table->string('tier')->default('basic'); // basic, premium, gold, custom
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 12, 2)->default(0);
            $table->decimal('quarterly_price', 12, 2)->default(0);
            $table->decimal('annual_price', 12, 2)->default(0);
            $table->string('currency', 10)->default('PKR');

            // Resource quotas (Limits)
            $table->integer('staff_limit')->default(5);
            $table->integer('monthly_leads_limit')->default(20);
            $table->integer('listing_limit')->default(50);
            $table->integer('storage_mb')->default(1024); // 1 GB
            $table->integer('branches_limit')->default(1);

            // Feature flags
            $table->boolean('has_advanced_crm')->default(false);
            $table->boolean('has_automated_lead_assignment')->default(false);
            $table->boolean('has_whatsapp_integration')->default(false);
            $table->boolean('has_white_label')->default(false);
            $table->boolean('has_custom_domain')->default(false);
            $table->boolean('has_payroll_and_attendance')->default(false);
            $table->boolean('has_commission_engine')->default(false);
            $table->boolean('has_social_scheduling')->default(false);
            $table->boolean('has_ai_assistant')->default(false);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->json('custom_metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages');
            $table->string('status')->default('trial'); // trial, active, past_due, suspended, cancelled
            $table->string('billing_interval')->default('monthly'); // monthly, quarterly, annual
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('currency', 10)->default('PKR');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('payment_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->string('metric_key'); // e.g. leads_allocated_this_month, active_staff_count, active_listings_count
            $table->integer('current_value')->default(0);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'subscription_id', 'metric_key', 'period_start'], 'sub_usage_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_usages');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('packages');
    }
};

