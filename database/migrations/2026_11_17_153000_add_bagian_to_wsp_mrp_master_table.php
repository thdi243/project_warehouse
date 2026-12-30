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
        Schema::table('wsp_mrp_master', function (Blueprint $table) {
            if (!Schema::hasColumn('wsp_mrp_master', 'bagian')) {
                $table->string('bagian', 100)->default('')->after('departemen')->index();
            }
        });

        // Update unique constraint to include bagian
        Schema::table('wsp_mrp_master', function (Blueprint $table) {
            $table->dropUnique('wsp_mrp_master_mid_departemen_unique');
            $table->unique(['mid', 'departemen', 'bagian'], 'wsp_mrp_master_mid_dept_bagian_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wsp_mrp_master', function (Blueprint $table) {
            $table->dropUnique('wsp_mrp_master_mid_dept_bagian_unique');
            $table->unique(['mid', 'departemen'], 'wsp_mrp_master_mid_departemen_unique');
            if (Schema::hasColumn('wsp_mrp_master', 'bagian')) {
                $table->dropColumn('bagian');
            }
        });
    }
};
