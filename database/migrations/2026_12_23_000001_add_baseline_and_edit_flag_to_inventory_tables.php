<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_sync_states', 'baseline_row_number')) {
            Schema::table('inventory_sync_states', function (Blueprint $table) {
                $table->unsignedInteger('baseline_row_number')->default(0)->after('total_synced_count');
            });
        }

        if (! Schema::hasColumn('inventory_properties', 'is_locally_edited')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->boolean('is_locally_edited')->default(false)->after('is_deleted_from_sheet');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_sync_states', 'baseline_row_number')) {
            Schema::table('inventory_sync_states', function (Blueprint $table) {
                $table->dropColumn('baseline_row_number');
            });
        }

        if (Schema::hasColumn('inventory_properties', 'is_locally_edited')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->dropColumn('is_locally_edited');
            });
        }
    }
};
