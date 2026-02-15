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
        Schema::table('inv_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('inv_categories', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('brand_id');
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            }
        });

        // Backfill branch_id from existing brand_id using the first branch in each brand.
        DB::statement("
            UPDATE inv_categories c
            LEFT JOIN (
                SELECT brand_id, MIN(id) AS branch_id
                FROM branches
                WHERE brand_id IS NOT NULL
                GROUP BY brand_id
            ) b ON b.brand_id = c.brand_id
            SET c.branch_id = b.branch_id
            WHERE c.branch_id IS NULL
        ");

        // Move uniqueness from (brand_id, name) to (branch_id, name).
        try {
            DB::statement('ALTER TABLE inv_categories DROP INDEX inv_categories_brand_id_name_unique');
        } catch (\Throwable $e) {
            // Ignore if index does not exist.
        }

        try {
            DB::statement('ALTER TABLE inv_categories ADD UNIQUE inv_categories_branch_id_name_unique (branch_id, name)');
        } catch (\Throwable $e) {
            // Ignore if already exists.
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            DB::statement('ALTER TABLE inv_categories DROP INDEX inv_categories_branch_id_name_unique');
        } catch (\Throwable $e) {
            // Ignore if missing.
        }

        try {
            DB::statement('ALTER TABLE inv_categories ADD UNIQUE inv_categories_brand_id_name_unique (brand_id, name)');
        } catch (\Throwable $e) {
            // Ignore if already exists.
        }

        Schema::table('inv_categories', function (Blueprint $table) {
            if (Schema::hasColumn('inv_categories', 'branch_id')) {
                $table->dropForeign(['branch_id']);
                $table->dropColumn('branch_id');
            }
        });
    }
};
