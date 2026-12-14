<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scraper_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('batch_reference', 60)->unique();
            $table->string('batch_uuid', 64)->index();
            $table->longText('raw_content');
            $table->unsignedInteger('total_messages')->default(0);
            $table->unsignedInteger('total_properties')->default(0);
            $table->string('extraction_status', 40)->default('completed')->index();
            $table->timestamps();
        });

        Schema::table('scraper_messages', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('user_id')->constrained('scraper_batches')->nullOnDelete();
        });

        Schema::table('scraper_extracted_properties', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('id')->constrained('scraper_batches')->nullOnDelete();
            $table->boolean('park_facing')->default(false)->after('facing');
            $table->boolean('road_facing')->default(false)->after('park_facing');
            $table->boolean('two_side_open')->default(false)->after('road_facing');
            $table->string('transfer_status', 60)->default('Unknown')->after('ndc_status');
            $table->string('message_date', 60)->nullable()->after('date_received');
            $table->timestamp('extraction_date')->nullable()->after('message_date');
            $table->json('original_data')->nullable()->after('source_line');
            $table->string('extraction_confidence', 30)->default('High')->after('extraction_status')->index();
            $table->unsignedTinyInteger('confidence_score')->default(100)->after('extraction_confidence');
            $table->string('inventory_conversion_status', 40)->default('Not Converted')->after('is_verified')->index();
            $table->timestamp('converted_at')->nullable()->after('converted_lead_id');
            $table->text('conversion_error')->nullable()->after('converted_at');
        });
    }

    public function down(): void
    {
        Schema::table('scraper_extracted_properties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
            $table->dropColumn([
                'park_facing',
                'road_facing',
                'two_side_open',
                'transfer_status',
                'message_date',
                'extraction_date',
                'original_data',
                'extraction_confidence',
                'confidence_score',
                'inventory_conversion_status',
                'converted_at',
                'conversion_error',
            ]);
        });

        Schema::table('scraper_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
        });

        Schema::dropIfExists('scraper_batches');
    }
};
