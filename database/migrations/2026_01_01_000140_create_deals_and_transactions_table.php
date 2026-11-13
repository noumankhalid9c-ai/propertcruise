<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('agent_id')->constrained('users');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('deal_code', 30)->unique();
            $table->string('title');
            $table->decimal('deal_value', 15, 2);
            $table->decimal('booking_amount', 15, 2)->default(0);
            $table->decimal('commission_pool', 15, 2)->default(0);
            $table->string('currency', 10)->default('PKR');

            $table->string('buyer_name');
            $table->string('buyer_phone');
            $table->string('buyer_cnic')->nullable();
            $table->string('seller_name');
            $table->string('seller_phone');
            $table->string('seller_cnic')->nullable();

            $table->string('status')->default('submitted'); // draft, submitted, approved, completed, cancelled
            $table->date('closing_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index('agent_id');
        });

        Schema::create('deal_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained('deals')->cascadeOnDelete();
            $table->string('title'); // e.g. Token Money, Down Payment, 1st Installment, Possession
            $table->decimal('amount', 15, 2);
            $table->date('due_date');
            $table->date('paid_date')->nullable();
            $table->string('status')->default('pending'); // pending, paid, overdue, cancelled
            $table->string('payment_method')->nullable(); // bank_transfer, cheque, cash, pay_order
            $table->string('receipt_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['deal_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_installments');
        Schema::dropIfExists('deals');
    }
};

