<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Add price mode columns - price_1 will be the default/existing price
            if (!Schema::hasColumn('products', 'price_1')) {
                $table->decimal('price_1', 10, 2)->nullable()->after('price')->comment('Price tier 1 (default)');
            }
            if (!Schema::hasColumn('products', 'price_2')) {
                $table->decimal('price_2', 10, 2)->nullable()->after('price_1')->comment('Price tier 2');
            }
            if (!Schema::hasColumn('products', 'price_3')) {
                $table->decimal('price_3', 10, 2)->nullable()->after('price_2')->comment('Price tier 3');
            }
            if (!Schema::hasColumn('products', 'price_4')) {
                $table->decimal('price_4', 10, 2)->nullable()->after('price_3')->comment('Price tier 4');
            }
        });

        // Copy existing price to price_1 for all products
        DB::statement('UPDATE products SET price_1 = price WHERE price_1 IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_1', 'price_2', 'price_3', 'price_4']);
        });
    }
};

