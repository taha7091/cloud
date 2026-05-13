<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'business_date')) {
                $table->date('business_date')->nullable()->after('sale_date')->index();
            }
        });

        Schema::table('cloud_sales', function (Blueprint $table) {
            if (!Schema::hasColumn('cloud_sales', 'business_date')) {
                $table->date('business_date')->nullable()->after('sale_date')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'business_date')) {
                $table->dropColumn('business_date');
            }
        });

        Schema::table('cloud_sales', function (Blueprint $table) {
            if (Schema::hasColumn('cloud_sales', 'business_date')) {
                $table->dropColumn('business_date');
            }
        });
    }
};
