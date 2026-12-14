<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scraper_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('batch_uuid', 64)->index();
            $table->unsignedInteger('message_index')->default(1);
            $table->longText('raw_message');
            $table->string('status', 30)->default('draft')->index(); // draft | extracted | needs_review | failed
            $table->string('dealer_name', 160)->nullable()->index();
            $table->string('dealer_phone', 80)->nullable();
            $table->string('estate_name', 160)->nullable();
            $table->unsignedInteger('extracted_count')->default(0);
            $table->unsignedInteger('saved_inventory_count')->default(0);
            $table->unsignedInteger('converted_leads_count')->default(0);
            $table->string('extraction_engine', 40)->nullable();
            $table->text('extraction_error')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('scraper_extracted_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scraper_message_id')->constrained('scraper_messages')->cascadeOnDelete();
            $table->string('date_received', 60)->nullable();
            $table->string('project', 120)->nullable()->index();
            $table->string('phase', 60)->nullable()->index();
            $table->string('block', 60)->nullable()->index();
            $table->string('plot_number', 120)->nullable()->index();
            $table->string('property_pair', 120)->nullable();
            $table->string('size', 80)->nullable();
            $table->string('property_type', 60)->nullable();
            $table->decimal('demand', 14, 2)->nullable();
            $table->string('demand_unit', 20)->nullable();
            $table->string('corner', 60)->nullable();
            $table->string('facing', 100)->nullable();
            $table->string('road_width', 60)->nullable();
            $table->string('possession', 60)->default('Unknown');
            $table->string('ndc_status', 60)->default('Unknown');
            $table->string('documents', 120)->nullable();
            $table->string('dealer_name', 160)->nullable()->index();
            $table->string('dealer_phone', 80)->nullable();
            $table->string('estate_agency', 160)->nullable();
            $table->text('remarks')->nullable();
            $table->text('source_line')->nullable();
            $table->string('extraction_status', 40)->default('Extracted')->index(); // Extracted | Needs Review | Verified
            $table->json('uncertain_fields')->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->foreignId('inventory_property_id')->nullable()->constrained('inventory_properties')->nullOnDelete();
            $table->foreignId('converted_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scraper_extracted_properties');
        Schema::dropIfExists('scraper_messages');
    }
};
