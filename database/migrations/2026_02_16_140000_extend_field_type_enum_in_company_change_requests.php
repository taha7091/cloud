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
        DB::statement("
            ALTER TABLE company_change_requests
            MODIFY field_type ENUM(
                'name',
                'email',
                'phone',
                'brand_name',
                'branch_name',
                'branch_opening_hours',
                'add_brand_default_data',
                'data_reset_sales',
                'data_reset_inventory',
                'data_reset_all'
            ) NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE company_change_requests
            MODIFY field_type ENUM('name', 'phone', 'brand_name', 'branch_name') NOT NULL
        ");
    }
};
