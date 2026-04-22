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
        Schema::table('branches', function (Blueprint $table) {
            $table->string('receipt_line_1')->nullable()->after('email');
            $table->string('receipt_line_2')->nullable()->after('receipt_line_1');
            $table->string('receipt_line_3')->nullable()->after('receipt_line_2');
            $table->string('receipt_line_4')->nullable()->after('receipt_line_3');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn([
                'receipt_line_1',
                'receipt_line_2',
                'receipt_line_3',
                'receipt_line_4',
            ]);
        });
    }
};
