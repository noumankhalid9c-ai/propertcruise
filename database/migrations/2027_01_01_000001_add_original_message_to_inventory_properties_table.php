<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_properties', function (Blueprint $table) {
            $table->text('original_message')->nullable()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_properties', function (Blueprint $table) {
            $table->dropColumn('original_message');
        });
    }
};
