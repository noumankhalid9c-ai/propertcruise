<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hierarchical Global Locations
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('iso_code', 10)->nullable()->index();
            $table->string('currency_code', 10)->default('PKR');
            $table->string('phone_code', 12)->nullable();
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $table->string('name', 120);
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['country_id', 'name']);
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('name', 120);
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['country_id', 'name']);
        });

        Schema::create('societies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->string('name', 150);
            $table->json('aliases')->nullable();
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['city_id', 'name']);
        });

        Schema::create('phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('aliases')->nullable();
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['society_id', 'name']);
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phase_id')->constrained('phases')->cascadeOnDelete();
            $table->string('name', 80);
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['phase_id', 'name']);
        });

        // 2. Lead Sources
        Schema::create('intel_lead_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('channel_type', 50)->default('whatsapp_scraper');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Global Agents
        Schema::create('intel_agents', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->nullable()->index();
            $table->string('primary_phone', 40)->nullable()->unique();
            $table->string('whatsapp_number', 40)->nullable()->index();
            $table->json('additional_phones')->nullable();
            $table->string('agency_name', 180)->nullable()->index();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('email', 160)->nullable();
            $table->foreignId('source_id')->nullable()->constrained('intel_lead_sources')->nullOnDelete();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedInteger('total_listings')->default(0);
            $table->string('status', 30)->default('active')->index(); // active | flagged | inactive
            $table->timestamps();
        });

        // 4. Master Intel Properties
        Schema::create('intel_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('society_id')->nullable()->constrained('societies')->nullOnDelete();
            $table->foreignId('phase_id')->nullable()->constrained('phases')->nullOnDelete();
            $table->foreignId('block_id')->nullable()->constrained('blocks')->nullOnDelete();
            $table->string('sector', 80)->nullable();
            $table->string('plot_number', 120)->nullable()->index();
            $table->string('property_type', 60)->default('Plot')->index();
            $table->decimal('size_value', 12, 2)->nullable();
            $table->string('size_unit', 30)->nullable();
            $table->string('size_raw', 80)->nullable()->index();
            $table->string('intent', 20)->default('sale')->index(); // sale | rent | wanted
            $table->decimal('latest_demand_normalized', 20, 2)->nullable()->index();
            $table->string('latest_currency', 10)->default('PKR')->index();
            $table->string('status', 30)->default('active')->index(); // active | merged | archived
            $table->unsignedTinyInteger('confidence_score')->default(100);
            $table->string('review_status', 30)->default('pending')->index(); // pending | approved | needs_review | rejected
            $table->foreignId('source_id')->nullable()->constrained('intel_lead_sources')->nullOnDelete();
            $table->foreignId('source_message_id')->nullable()->constrained('scraper_messages')->nullOnDelete();
            $table->json('source_evidence')->nullable();
            $table->timestamps();

            $table->index(['country_id', 'city_id', 'society_id', 'phase_id', 'block_id'], 'intel_loc_composite_idx');
            $table->index(['plot_number', 'property_type'], 'intel_plot_type_idx');
        });

        // 5. Property Features
        Schema::create('intel_property_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intel_property_id')->constrained('intel_properties')->cascadeOnDelete();
            $table->boolean('is_corner')->default(false)->index();
            $table->string('possession_status', 40)->default('unknown')->index(); // possession | non_possession | unknown
            $table->string('road_width', 40)->nullable();
            $table->boolean('park_facing')->default(false);
            $table->boolean('mosque_facing')->default(false);
            $table->boolean('main_road_facing')->default(false);
            $table->json('extra_features')->nullable();
            $table->timestamps();
        });

        // 6. Agent-Property M:N Pivot
        Schema::create('intel_agent_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intel_agent_id')->constrained('intel_agents')->cascadeOnDelete();
            $table->foreignId('intel_property_id')->constrained('intel_properties')->cascadeOnDelete();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['intel_agent_id', 'intel_property_id'], 'intel_agent_prop_unique');
        });

        // 7. Historical Property Demands
        Schema::create('intel_property_demands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intel_property_id')->constrained('intel_properties')->cascadeOnDelete();
            $table->foreignId('intel_agent_id')->nullable()->constrained('intel_agents')->nullOnDelete();
            $table->foreignId('scraper_message_id')->nullable()->constrained('scraper_messages')->nullOnDelete();
            $table->string('original_price_text', 120)->nullable();
            $table->decimal('numeric_amount', 16, 4)->nullable();
            $table->string('price_unit', 30)->nullable(); // Lac | Crore | Thousand | Million | Billion | Unknown
            $table->string('currency', 10)->default('PKR');
            $table->decimal('normalized_amount', 20, 2)->nullable()->index();
            $table->decimal('price_per_sqft', 14, 2)->nullable();
            $table->decimal('price_per_sqyd', 14, 2)->nullable();
            $table->decimal('previous_amount', 20, 2)->nullable();
            $table->decimal('change_amount', 20, 2)->nullable();
            $table->boolean('is_suspicious')->default(false)->index();
            $table->timestamp('recorded_at')->nullable()->index();
            $table->timestamps();
        });

        // 8. Duplicate Candidates
        Schema::create('intel_duplicate_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('primary_property_id')->constrained('intel_properties')->cascadeOnDelete();
            $table->foreignId('duplicate_property_id')->constrained('intel_properties')->cascadeOnDelete();
            $table->unsignedTinyInteger('confidence_score')->default(0);
            $table->json('match_reasons')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending | merged | separated
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['primary_property_id', 'duplicate_property_id'], 'intel_dup_pair_unique');
        });

        // 9. Extraction Logs
        Schema::create('intel_extraction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scraper_message_id')->nullable()->constrained('scraper_messages')->nullOnDelete();
            $table->string('engine', 40)->default('smart_parser');
            $table->json('raw_payload')->nullable();
            $table->string('status', 30)->default('success')->index(); // success | warning | failed
            $table->text('error_message')->nullable();
            $table->unsignedInteger('processing_ms')->default(0);
            $table->timestamps();
        });

        // 10. Property Reviews & Audit Trail
        Schema::create('intel_property_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intel_property_id')->nullable()->constrained('intel_properties')->cascadeOnDelete();
            $table->foreignId('scraper_message_id')->nullable()->constrained('scraper_messages')->nullOnDelete();
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->index(); // approve | edit | reject | merge | separate | reprocess
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 11. Saved Searches
        Schema::create('intel_saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('filters');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intel_saved_searches');
        Schema::dropIfExists('intel_property_reviews');
        Schema::dropIfExists('intel_extraction_logs');
        Schema::dropIfExists('intel_duplicate_candidates');
        Schema::dropIfExists('intel_property_demands');
        Schema::dropIfExists('intel_agent_properties');
        Schema::dropIfExists('intel_property_features');
        Schema::dropIfExists('intel_properties');
        Schema::dropIfExists('intel_agents');
        Schema::dropIfExists('intel_lead_sources');
        Schema::dropIfExists('blocks');
        Schema::dropIfExists('phases');
        Schema::dropIfExists('societies');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};
