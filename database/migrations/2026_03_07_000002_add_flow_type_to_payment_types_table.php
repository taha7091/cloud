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
        if (Schema::hasTable('payment_types') && !Schema::hasColumn('payment_types', 'flow_type')) {
            Schema::table('payment_types', function (Blueprint $table) {
                $table->enum('flow_type', ['cash', 'credit'])->default('cash')->after('code');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('payment_types') && Schema::hasColumn('payment_types', 'flow_type')) {
            Schema::table('payment_types', function (Blueprint $table) {
                $table->dropColumn('flow_type');
            });
        }
    }
};

