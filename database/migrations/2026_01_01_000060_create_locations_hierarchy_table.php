<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('type', 30); // country, province, city, area, society, phase, block, sector
            $table->string('name');
            $table->string('slug');
            $table->string('full_path')->nullable(); // Cached breadcrumb path
            $table->json('aliases')->nullable(); // e.g. ["DHA 6", "Phase VI"]
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_verified')->default(true);
            $table->integer('order_index')->default(0);
            $table->timestamps();

            $table->index(['type', 'is_active']);
            $table->index('parent_id');
            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};

