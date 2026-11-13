<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('payslip_code', 40)->unique();
            $table->string('month', 7); // e.g. 2026-11
            $table->decimal('basic_salary', 15, 2);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->decimal('allowances', 15, 2)->default(0);
            $table->decimal('bonuses', 15, 2)->default(0);
            $table->decimal('deductions', 15, 2)->default(0);
            $table->decimal('advances_deducted', 15, 2)->default(0);
            $table->decimal('net_salary', 15, 2);
            $table->string('currency', 10)->default('PKR');

            $table->string('status')->default('draft'); // draft, approved, paid, cancelled
            $table->date('payment_date')->nullable();
            $table->string('payment_method')->nullable(); // bank_transfer, cheque, cash
            $table->string('payment_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'month']);
            $table->index(['company_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};

