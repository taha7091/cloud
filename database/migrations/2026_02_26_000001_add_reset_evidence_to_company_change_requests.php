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
        Schema::table('company_change_requests', function (Blueprint $table) {
            $table->text('request_reason')->nullable()->after('requested_value');
            $table->string('id_photo_path')->nullable()->after('request_reason');
            $table->string('reset_proof_path')->nullable()->after('id_photo_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_change_requests', function (Blueprint $table) {
            $table->dropColumn(['request_reason', 'id_photo_path', 'reset_proof_path']);
        });
    }
};

