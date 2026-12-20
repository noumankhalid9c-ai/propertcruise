<?php

use App\Models\InventoryProperty;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_properties', 'sort_date')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->date('sort_date')->nullable()->index()->after('sheet_date');
            });
        }

        // Backfill normalized chronological sort_date for all existing inventory records
        InventoryProperty::query()
            ->select(['id', 'sheet_date'])
            ->whereNull('sort_date')
            ->whereNotNull('sheet_date')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    $parsed = InventoryProperty::parseSheetDate($row->sheet_date);
                    if ($parsed !== null) {
                        DB::table('inventory_properties')
                            ->where('id', $row->id)
                            ->update(['sort_date' => $parsed]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_properties', 'sort_date')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->dropColumn('sort_date');
            });
        }
    }
};
