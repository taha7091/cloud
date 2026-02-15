<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSelectedBrandIdToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('selected_brand_id')->nullable()->after('branch_id');

            $table->foreign('selected_brand_id')
                  ->references('id')->on('brands')
                  ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['selected_brand_id']);
            $table->dropColumn('selected_brand_id');
        });
    }
}
