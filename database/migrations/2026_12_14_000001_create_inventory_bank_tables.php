<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_sync_states', function (Blueprint $table) {
            $table->id();
            $table->string('spreadsheet_id')->unique();
            $table->string('worksheet_name')->default('Pc Sheet');
            $table->string('worksheet_gid')->nullable();
            $table->string('spreadsheet_title')->nullable();
            $table->json('detected_tabs')->nullable();
            $table->json('detected_headers')->nullable();
            $table->unsignedInteger('sync_interval_seconds')->default(60);
            $table->string('sync_status', 30)->default('idle'); // synced, syncing, failed, idle
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_sync_error')->nullable();
            $table->unsignedInteger('total_synced_count')->default(0);
            $table->unsignedInteger('last_added_count')->default(0);
            $table->unsignedInteger('last_updated_count')->default(0);
            $table->unsignedInteger('last_deleted_count')->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_properties', function (Blueprint $table) {
            $table->id();
            $table->string('source_sheet_id')->index();
            $table->string('source_worksheet')->default('Pc Sheet');
            $table->string('source_row_id');
            $table->unsignedInteger('source_row_number')->nullable()->index();
            $table->string('source_origin', 30)->default('google_sheet')->index(); // google_sheet | manual
            $table->string('content_hash', 64)->nullable();
            $table->json('source_data');

            // Indexed columns extracted dynamically from sheet for fast SQL search/filter/sort
            $table->string('sheet_date', 60)->nullable()->index();
            $table->string('phase', 60)->nullable()->index();
            $table->string('block', 60)->nullable()->index();
            $table->string('plot_no', 100)->nullable()->index();
            $table->decimal('demand', 14, 2)->nullable()->index();
            $table->string('size', 80)->nullable()->index();
            $table->string('property_type', 80)->nullable()->index();
            $table->string('corner_road', 120)->nullable()->index();
            $table->string('dealer_name', 160)->nullable()->index();
            $table->string('estate', 160)->nullable()->index();
            $table->string('phone_number', 80)->nullable()->index();
            $table->text('remarks')->nullable();
            $table->string('sheet_status', 80)->nullable()->index();
            $table->string('team_member', 120)->nullable()->index();
            $table->text('search_text')->nullable();

            // Locally managed Super Admin fields (preserved across sheet syncs)
            $table->string('internal_status', 50)->default('Available')->index();
            $table->boolean('is_global_lead')->default(false)->index();
            $table->foreignId('converted_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
            $table->foreignId('converted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_deleted_from_sheet')->default(false)->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['source_sheet_id', 'source_row_id'], 'inv_sheet_row_unique');
        });

        Schema::create('inventory_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_property_id')->nullable()->constrained('inventory_properties')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('inventory_property_id')->nullable()->after('property_id')->constrained('inventory_properties')->nullOnDelete();
            $table->string('inventory_source_ref', 191)->nullable()->after('inventory_property_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_property_id');
            $table->dropColumn('inventory_source_ref');
        });

        Schema::dropIfExists('inventory_activity_logs');
        Schema::dropIfExists('inventory_properties');
        Schema::dropIfExists('inventory_sync_states');
    }
};
