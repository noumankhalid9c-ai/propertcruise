<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('scraper_extracted_properties');

        if (Schema::hasTable('scraper_messages') && Schema::hasColumn('scraper_messages', 'batch_id')) {
            Schema::table('scraper_messages', function (Blueprint $table) {
                $table->dropConstrainedForeignId('batch_id');
            });
        }

        Schema::dropIfExists('scraper_batches');
    }

    public function down(): void
    {
        // Intentionally left empty; Data Scraper module removed.
    }
};
