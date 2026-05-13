<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('end_of_day_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('report_date')->index();
            $table->unsignedInteger('total_sales')->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->unsignedInteger('total_items_sold')->default(0);
            $table->decimal('average_sale', 14, 2)->default(0);
            $table->json('payment_methods')->nullable();
            $table->json('hourly_breakdown')->nullable();
            $table->json('top_products')->nullable();
            $table->json('cashier_performance')->nullable();
            $table->json('sales_snapshot')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->string('generated_by')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('end_of_day_reports');
    }
};
