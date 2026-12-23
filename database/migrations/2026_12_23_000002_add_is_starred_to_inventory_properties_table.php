<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_properties', 'is_starred')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->boolean('is_starred')->default(false)->index()->after('is_locally_edited');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_properties', 'is_starred')) {
            Schema::table('inventory_properties', function (Blueprint $table) {
                $table->dropColumn('is_starred');
            });
        }
    }
};
