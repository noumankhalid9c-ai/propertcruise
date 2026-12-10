<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticker_settings', function (Blueprint $table) {
            $table->id();
            $table->string('spreadsheet_id')->default('1U05gHxj_9BFd7UivPoI5HSTFcI9Lh70QnWt2de_Sugs');
            $table->string('spreadsheet_url')->nullable();
            $table->string('spreadsheet_title')->nullable();
            $table->string('worksheet_name')->default('WEB LIVE TICKER');
            $table->string('worksheet_gid')->nullable();
            $table->json('detected_tabs')->nullable();
            $table->json('detected_headers')->nullable();
            $table->unsignedInteger('slide_duration_seconds')->default(8);
            $table->unsignedInteger('sync_interval_seconds')->default(30);
            $table->unsignedInteger('max_slides')->default(100);
            $table->boolean('auto_play')->default(true);
            $table->string('transition_effect', 30)->default('fade');
            $table->string('webhook_secret')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_status', 30)->default('pending');
            $table->text('last_sync_error')->nullable();
            $table->string('last_sync_hash', 64)->nullable();
            $table->unsignedInteger('last_synced_count')->default(0);
            $table->timestamps();
        });

        Schema::create('ticker_slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticker_setting_id')->constrained('ticker_settings')->cascadeOnDelete();
            $table->unsignedInteger('row_number')->default(1);
            $table->string('row_key', 120)->index();
            $table->string('row_hash', 64)->index();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('badge_text', 100)->nullable();
            $table->string('primary_metric', 120)->nullable();
            $table->json('raw_data');
            $table->boolean('is_enabled')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['ticker_setting_id', 'row_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticker_slides');
        Schema::dropIfExists('ticker_settings');
    }
};
