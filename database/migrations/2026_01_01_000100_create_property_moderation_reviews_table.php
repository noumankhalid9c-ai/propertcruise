<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_moderation_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action'); // approved, rejected, edit_requested, flagged_duplicate
            $table->string('rejection_reason')->nullable(); // misleading_price, invalid_images, duplicate, unverified_ownership, policy_violation
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_moderation_reviews');
    }
};

