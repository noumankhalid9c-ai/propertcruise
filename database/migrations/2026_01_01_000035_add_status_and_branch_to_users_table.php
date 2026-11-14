<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status')->default('active')->after('is_active'); // active, inactive, suspended, pending_verification
            $table->string('branch')->nullable()->after('department');
            $table->timestamp('last_login_at')->nullable()->after('two_factor_secret');

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'status']);
            $table->dropColumn(['status', 'branch', 'last_login_at']);
        });
    }
};

