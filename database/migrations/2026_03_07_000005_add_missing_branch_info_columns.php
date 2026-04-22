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
            if (!Schema::hasColumn('branches', 'manager_name')) {
                $table->string('manager_name')->nullable()->after('email');
            }
            if (!Schema::hasColumn('branches', 'opening_hours')) {
                $table->string('opening_hours')->nullable()->after('manager_name');
            }
            if (!Schema::hasColumn('branches', 'status')) {
                $table->string('status')->default('active')->after('opening_hours');
            }
            if (!Schema::hasColumn('branches', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
            if (!Schema::hasColumn('branches', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('notes');
            }
            if (!Schema::hasColumn('branches', 'registration_number')) {
                $table->string('registration_number')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('branches', 'currency')) {
                $table->string('currency', 10)->nullable()->after('registration_number');
            }
            if (!Schema::hasColumn('branches', 'secondary_currency')) {
                $table->string('secondary_currency', 10)->nullable()->after('currency');
            }
            if (!Schema::hasColumn('branches', 'messages')) {
                $table->text('messages')->nullable()->after('secondary_currency');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $toDrop = [];
            foreach ([
                'manager_name',
                'opening_hours',
                'status',
                'notes',
                'is_active',
                'registration_number',
                'currency',
                'secondary_currency',
                'messages',
            ] as $col) {
                if (Schema::hasColumn('branches', $col)) {
                    $toDrop[] = $col;
                }
            }

            if (!empty($toDrop)) {
                $table->dropColumn($toDrop);
            }
        });
    }
};
