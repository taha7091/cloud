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
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('customer_id')
                    ->constrained('departments')->nullOnDelete();
            }
            if (!Schema::hasColumn('sales', 'order_type')) {
                $table->enum('order_type', ['dine-in', 'takeaway', 'delivery'])->nullable()->after('department_id');
            }
            if (!Schema::hasColumn('sales', 'table_id')) {
                $table->foreignId('table_id')->nullable()->after('order_type')
                    ->constrained('restaurant_tables')->nullOnDelete();
            }
            if (!Schema::hasColumn('sales', 'price_mode')) {
                $table->integer('price_mode')->default(1)->after('table_id')
                    ->comment('Price mode used for this sale (1-4)');
            }
            if (!Schema::hasColumn('sales', 'delivery_address')) {
                $table->text('delivery_address')->nullable()->after('price_mode');
            }
            if (!Schema::hasColumn('sales', 'delivery_phone')) {
                $table->string('delivery_phone')->nullable()->after('delivery_address');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['table_id']);
            $table->dropColumn([
                'department_id',
                'order_type',
                'table_id',
                'price_mode',
                'delivery_address',
                'delivery_phone'
            ]);
        });
    }
};

