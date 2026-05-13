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
        if (!Schema::hasTable('sales') || Schema::hasColumn('sales', 'pos_receipt_number')) {
            return;
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->string('pos_receipt_number', 50)->nullable()->after('sale_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('sales') || !Schema::hasColumn('sales', 'pos_receipt_number')) {
            return;
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('pos_receipt_number');
        });
    }
};

