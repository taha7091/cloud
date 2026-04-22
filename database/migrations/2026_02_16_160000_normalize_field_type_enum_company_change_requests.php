<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("\n            ALTER TABLE company_change_requests\n            MODIFY field_type ENUM(\n                'name',\n                'email',\n                'phone',\n                'brand_name',\n                'branch_name',\n                'branch_opening_hours',\n                'add_brand_default_data',\n                'data_reset_sales',\n                'data_reset_inventory',\n                'data_reset_all'\n            ) NOT NULL\n        ");
    }

    public function down(): void
    {
        DB::statement("\n            ALTER TABLE company_change_requests\n            MODIFY field_type ENUM(\n                'name',\n                'phone',\n                'brand_name',\n                'branch_name',\n                'data_reset_sales',\n                'data_reset_inventory',\n                'data_reset_all'\n            ) NOT NULL\n        ");
    }
};
