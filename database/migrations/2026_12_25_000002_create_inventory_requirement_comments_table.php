<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_properties', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_properties', 'requirement_status')) {
                $table->string('requirement_status', 40)->default('Open')->after('requirements');
            }
            if (!Schema::hasColumn('inventory_properties', 'requirement_updated_at')) {
                $table->timestamp('requirement_updated_at')->nullable()->after('requirement_status');
            }
            if (!Schema::hasColumn('inventory_properties', 'requirement_updated_by')) {
                $table->foreignId('requirement_updated_by')->nullable()->after('requirement_updated_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::create('inventory_requirement_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_property_id')->constrained('inventory_properties')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->default('comment');
            $table->text('comment')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamps();

            $table->index(['inventory_property_id', 'created_at'], 'inv_req_comments_prop_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_requirement_comments');

        Schema::table('inventory_properties', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_properties', 'requirement_updated_by')) {
                $table->dropForeign(['requirement_updated_by']);
                $table->dropColumn('requirement_updated_by');
            }
            if (Schema::hasColumn('inventory_properties', 'requirement_updated_at')) {
                $table->dropColumn('requirement_updated_at');
            }
            if (Schema::hasColumn('inventory_properties', 'requirement_status')) {
                $table->dropColumn('requirement_status');
            }
        });
    }
};
