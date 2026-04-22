<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'sp1')) {
                $table->decimal('sp1', 10, 2)->nullable()->after('price_4')->comment('Secondary currency price tier 1');
            }
            if (!Schema::hasColumn('products', 'sp2')) {
                $table->decimal('sp2', 10, 2)->nullable()->after('sp1')->comment('Secondary currency price tier 2');
            }
            if (!Schema::hasColumn('products', 'sp3')) {
                $table->decimal('sp3', 10, 2)->nullable()->after('sp2')->comment('Secondary currency price tier 3');
            }
            if (!Schema::hasColumn('products', 'sp4')) {
                $table->decimal('sp4', 10, 2)->nullable()->after('sp3')->comment('Secondary currency price tier 4');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $drops = [];
            foreach (['sp1', 'sp2', 'sp3', 'sp4'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $drops[] = $column;
                }
            }

            if ($drops) {
                $table->dropColumn($drops);
            }
        });
    }
};
