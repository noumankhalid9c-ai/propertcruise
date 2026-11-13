<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('creator_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('location_id')->constrained('locations');

            $table->string('unique_code', 30)->unique();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();

            $table->string('property_type'); // house, flat, residential_plot, commercial_plot, etc.
            $table->string('purpose')->default('for_sale'); // for_sale, for_rent, new_project, investment
            $table->string('status')->default('available'); // available, reserved, under_negotiation, booked, sold, rented
            $table->string('moderation_status')->default('pending'); // pending, approved, rejected, expired

            $table->decimal('price', 15, 2);
            $table->string('currency', 10)->default('PKR');
            $table->decimal('size', 10, 2);
            $table->string('size_unit', 20)->default('marla'); // marla, kanal, sq_ft, sq_yards
            $table->decimal('size_in_sqft', 12, 2); // Normalized for search

            $table->integer('bedrooms')->nullable();
            $table->integer('bathrooms')->nullable();
            $table->string('furnishing')->nullable(); // unfurnished, semi-furnished, furnished
            $table->string('construction_status')->nullable(); // under_construction, ready, balloted

            $table->text('address_details')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Marketplace vs Private Inventory control
            $table->boolean('is_public')->default(true); // Public on marketplace or private to tenant
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->json('features')->nullable(); // Electricity, Sui Gas, Corner, Main Boulevard, Facing Park
            $table->json('specifications')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'is_public', 'status']);
            $table->index(['location_id', 'purpose', 'price']);
            $table->index(['size_in_sqft', 'property_type']);
        });

        Schema::create('property_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_url');
            $table->string('media_type', 30)->default('image'); // image, video_tour, document, floor_plan
            $table->integer('order_index')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_media');
        Schema::dropIfExists('properties');
    }
};

