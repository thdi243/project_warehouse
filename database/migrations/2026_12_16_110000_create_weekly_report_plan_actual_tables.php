<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wfg_plan_actual_dailies')) {
            Schema::create('wfg_plan_actual_dailies', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->decimal('scm_plan_box', 16, 2)->default(0);
                $table->decimal('outbound_bas_box', 16, 2)->default(0);
                $table->decimal('outbound_bas_pallet', 14, 2)->default(0);
                $table->decimal('outbound_smu_box', 16, 2)->default(0);
                $table->decimal('outbound_smu_pallet', 14, 2)->default(0);
                $table->decimal('outbound_total_box', 16, 2)->default(0);
                $table->decimal('outbound_total_pallet', 14, 2)->default(0);
                $table->unsignedInteger('qty_mobil')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wfg_overtime_dailies')) {
            Schema::create('wfg_overtime_dailies', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->unsignedInteger('total_man_power')->default(0);
                $table->decimal('total_jam', 10, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wfg_overtime_dailies');
        Schema::dropIfExists('wfg_plan_actual_dailies');
    }
};
