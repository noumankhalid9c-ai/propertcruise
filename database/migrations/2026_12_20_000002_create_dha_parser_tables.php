<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dha_phases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('canonical_name', 120);
            $table->json('aliases')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('dha_subprojects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dha_phase_id')->constrained('dha_phases')->cascadeOnDelete();
            $table->string('canonical_name', 120);
            $table->string('category', 30)->default('residential'); // residential | commercial | mixed
            $table->json('aliases')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['dha_phase_id', 'canonical_name']);
        });

        Schema::create('dha_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dha_phase_id')->constrained('dha_phases')->cascadeOnDelete();
            $table->foreignId('dha_subproject_id')->nullable()->constrained('dha_subprojects')->nullOnDelete();
            $table->string('code', 30);
            $table->string('category', 30)->default('residential'); // residential | commercial | extension | sector
            $table->json('aliases')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_verified')->default(true)->index();
            $table->timestamps();
            $table->unique(['dha_phase_id', 'code']);
        });

        Schema::create('parser_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('batch_code', 60)->unique();
            $table->string('source_type', 30)->default('paste'); // paste | txt_upload | legacy_import
            $table->longText('raw_content');
            $table->unsignedInteger('total_messages')->default(0);
            $table->unsignedInteger('total_records')->default(0);
            $table->string('parser_version', 20)->default('2.0.0');
            $table->string('status', 30)->default('pending_review')->index();
            $table->timestamps();
        });

        Schema::create('parser_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('parser_batches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('message_index')->default(1);
            $table->longText('raw_message');
            $table->string('dealer_name', 160)->nullable()->index();
            $table->string('estate_name', 180)->nullable();
            $table->string('contact_number', 60)->nullable()->index();
            $table->json('additional_contacts')->nullable();
            $table->string('status', 30)->default('pending_review')->index(); // pending_review | approved | rejected
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('parser_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('parser_batches')->cascadeOnDelete();
            $table->foreignId('parser_message_id')->constrained('parser_messages')->cascadeOnDelete();
            $table->foreignId('dha_phase_id')->nullable()->constrained('dha_phases')->nullOnDelete();
            $table->foreignId('dha_subproject_id')->nullable()->constrained('dha_subprojects')->nullOnDelete();
            $table->foreignId('dha_block_id')->nullable()->constrained('dha_blocks')->nullOnDelete();
            $table->string('listing_date', 30)->nullable();
            $table->string('phase_label', 80)->nullable()->index();
            $table->string('subproject_label', 120)->nullable();
            $table->string('block_code', 30)->nullable()->index();
            $table->string('plot_number', 120)->nullable()->index();
            $table->string('original_plot_ref', 120)->nullable();
            $table->string('combination_type', 60)->nullable();
            $table->string('property_type', 60)->default('Residential Plot')->index();
            $table->decimal('demand_lac', 12, 2)->nullable()->index();
            $table->string('demand_raw', 80)->nullable();
            $table->string('size', 80)->nullable();
            $table->string('corner_road', 160)->nullable();
            $table->boolean('is_corner')->default(false);
            $table->string('road_width', 40)->nullable();
            $table->text('remarks')->nullable();
            $table->string('dealer_name', 160)->nullable()->index();
            $table->string('estate_name', 180)->nullable();
            $table->string('contact_number', 60)->nullable();
            $table->json('additional_contacts')->nullable();
            $table->json('field_confidences')->nullable();
            $table->unsignedTinyInteger('confidence_score')->default(100);
            $table->json('validation_warnings')->nullable();
            $table->boolean('unknown_location_flag')->default(false)->index();
            $table->string('review_status', 30)->default('pending_review')->index(); // pending_review | approved | rejected
            $table->foreignId('inventory_property_id')->nullable()->constrained('inventory_properties')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->json('user_corrections')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parser_records');
        Schema::dropIfExists('parser_messages');
        Schema::dropIfExists('parser_batches');
        Schema::dropIfExists('dha_blocks');
        Schema::dropIfExists('dha_subprojects');
        Schema::dropIfExists('dha_phases');
    }
};
