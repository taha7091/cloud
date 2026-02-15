<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            DB::statement('ALTER TABLE inv_categories DROP INDEX inv_categories_branch_id_name_unique');
        } catch (\Throwable $e) {
            // ignore if missing
        }

        try {
            DB::statement('ALTER TABLE inv_categories ADD UNIQUE inv_categories_brand_id_name_unique (brand_id, name)');
        } catch (\Throwable $e) {
            // ignore if already exists
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            DB::statement('ALTER TABLE inv_categories DROP INDEX inv_categories_brand_id_name_unique');
        } catch (\Throwable $e) {
            // ignore if missing
        }

        try {
            DB::statement('ALTER TABLE inv_categories ADD UNIQUE inv_categories_branch_id_name_unique (branch_id, name)');
        } catch (\Throwable $e) {
            // ignore if already exists
        }
    }
};
