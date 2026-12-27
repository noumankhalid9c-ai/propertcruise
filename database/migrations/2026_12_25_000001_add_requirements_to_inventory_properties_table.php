<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_properties', 'requirements')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->text('requirements')->nullable()->after('remarks');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_properties', 'requirements')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->dropColumn('requirements');
            });
        }
    }
};
