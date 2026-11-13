<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('recipient_phone', 50);
            $table->string('direction')->default('outbound'); // inbound, outbound
            $table->string('template_name')->nullable(); // e.g. visit_confirmation, price_drop_alert
            $table->text('message_body');
            $table->string('status')->default('sent'); // queued, sent, delivered, read, failed
            $table->string('wa_message_id')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'recipient_phone']);
        });

        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users');

            $table->string('platform')->default('facebook'); // facebook, instagram
            $table->text('caption');
            $table->json('hashtags')->nullable();
            $table->string('image_url')->nullable();
            $table->string('status')->default('draft'); // draft, scheduled, published, failed
            $table->dateTime('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });

        Schema::create('ai_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('task_type'); // property_description_en, property_description_ur, crm_summary, social_caption
            $table->text('prompt');
            $table->text('response_text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generation_logs');
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('whatsapp_messages');
    }
};

