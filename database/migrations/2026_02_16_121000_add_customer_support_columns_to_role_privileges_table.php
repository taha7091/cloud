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
        Schema::table('role_privileges', function (Blueprint $table) {
            if (!Schema::hasColumn('role_privileges', 'can_manage_customer_calls')) {
                $table->boolean('can_manage_customer_calls')->default(false);
            }
            if (!Schema::hasColumn('role_privileges', 'can_view_customer_call_dashboard')) {
                $table->boolean('can_view_customer_call_dashboard')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('role_privileges', function (Blueprint $table) {
            if (Schema::hasColumn('role_privileges', 'can_view_customer_call_dashboard')) {
                $table->dropColumn('can_view_customer_call_dashboard');
            }
            if (Schema::hasColumn('role_privileges', 'can_manage_customer_calls')) {
                $table->dropColumn('can_manage_customer_calls');
            }
        });
    }
};
