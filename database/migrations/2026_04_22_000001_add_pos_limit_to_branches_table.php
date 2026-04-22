<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedInteger('pos_limit')->default(1)->after('name');
        });

        $branches = DB::table('branches')
            ->join('companies', 'companies.id', '=', 'branches.company_id')
            ->select('branches.id', 'companies.max_devices', 'companies.pos_limit as company_pos_limit')
            ->get();

        foreach ($branches as $branch) {
            $branchLimit = (int) ($branch->max_devices ?? $branch->company_pos_limit ?? 1);

            DB::table('branches')
                ->where('id', $branch->id)
                ->update(['pos_limit' => max(1, $branchLimit)]);
        }
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('pos_limit');
        });
    }
};
