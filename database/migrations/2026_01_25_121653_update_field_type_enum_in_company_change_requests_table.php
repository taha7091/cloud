<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_change_requests', function (Blueprint $table) {
            $table->enum('field_type', ['name', 'phone', 'brand_name', 'branch_name'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_change_requests', function (Blueprint $table) {
            $table->enum('field_type', ['name', 'phone'])->change();
        });
    }
};
