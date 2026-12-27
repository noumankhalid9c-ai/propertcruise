<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_properties', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_properties', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
                $table->index(['company_id', 'is_deleted_from_sheet'], 'inv_props_company_deleted_idx');
                $table->index(['company_id', 'sort_date'], 'inv_props_company_sort_date_idx');
            }
        });

        Schema::table('inventory_requirement_comments', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_requirement_comments', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
                $table->index(['company_id', 'inventory_property_id'], 'inv_req_comm_company_prop_idx');
            }
        });

        Schema::table('parser_batches', function (Blueprint $table) {
            if (! Schema::hasColumn('parser_batches', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
                $table->index('company_id', 'parser_batches_company_idx');
            }
        });

        Schema::table('parser_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('parser_messages', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
                $table->index('company_id', 'parser_messages_company_idx');
            }
        });

        Schema::table('parser_records', function (Blueprint $table) {
            if (! Schema::hasColumn('parser_records', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
                $table->index(['company_id', 'review_status'], 'parser_records_company_status_idx');
            }
        });
    }

    public function down(): void
    {
        foreach (['parser_records', 'parser_messages', 'parser_batches', 'inventory_requirement_comments', 'inventory_properties'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                if (Schema::hasColumn($tbl, 'company_id')) {
                    $table->dropForeign(['company_id']);
                    $table->dropColumn('company_id');
                }
            });
        }
    }
};
