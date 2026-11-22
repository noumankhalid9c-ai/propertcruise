<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('rule_type'); // percentage_pool, percentage_sale, fixed, agent_split, manager_override, team_split, referral, agency_retained, custom
            $table->string('recipient_role')->default('agent'); // agent, manager, team_lead, referral, agency
            $table->decimal('percentage', 5, 2)->nullable();
            $table->decimal('fixed_amount', 15, 2)->nullable();
            $table->string('property_type')->nullable(); // house, plot, commercial, etc.
            $table->decimal('min_deal_value', 15, 2)->nullable();
            $table->decimal('max_deal_value', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
            $table->index(['company_id', 'rule_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};

