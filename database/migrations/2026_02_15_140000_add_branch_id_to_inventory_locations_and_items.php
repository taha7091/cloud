<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventory_locations', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_locations', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            }
        });

        // Backfill location.branch_id from brand if possible.
        DB::statement("
            UPDATE inventory_locations l
            LEFT JOIN (
                SELECT brand_id, MIN(id) AS branch_id
                FROM branches
                WHERE brand_id IS NOT NULL
                GROUP BY brand_id
            ) b ON b.brand_id = l.brand_id
            SET l.branch_id = b.branch_id
            WHERE l.branch_id IS NULL
        ");

        Schema::table('inventory_items', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_items', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
                $table->index(['branch_id', 'name']);
            }
        });

        // Backfill item.branch_id from its location.
        DB::statement("
            UPDATE inventory_items i
            JOIN inventory_locations l ON l.id = i.location_id
            SET i.branch_id = l.branch_id
            WHERE i.branch_id IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_items', 'branch_id')) {
                $table->dropIndex(['branch_id', 'name']);
                $table->dropForeign(['branch_id']);
                $table->dropColumn('branch_id');
            }
        });

        Schema::table('inventory_locations', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_locations', 'branch_id')) {
                $table->dropForeign(['branch_id']);
                $table->dropColumn('branch_id');
            }
        });
    }
};
