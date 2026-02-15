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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('price_mode')->default(1)->comment('1-4 for different price tiers');
            $table->boolean('pos_order_type_enabled')->default(true)->comment('Enable dine-in/takeaway/delivery selection');
            $table->boolean('is_active')->default(true);
            $table->string('icon')->nullable()->comment('Icon name or path');
            $table->string('color')->default('#3b82f6')->comment('Background color for UI');
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};

