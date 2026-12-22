<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wrm_susut_monthlies', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year');
            $table->tinyInteger('month');
            $table->string('material_name', 80);
            $table->decimal('qty_susut', 14, 2)->default(0);
            $table->decimal('qty_transfer', 14, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month', 'material_name'], 'wrm_susut_ym_mat_unique');
        });

        Schema::create('wlq_stock_weeklies', function (Blueprint $table) {
            $table->id();
            $table->date('week_start')->unique();
            $table->decimal('glukosa_max_ton', 10, 2)->default(540);
            $table->decimal('glukosa_aktual_kg', 14, 2)->default(0);
            $table->decimal('glukosa_sap_kg', 14, 2)->default(0);
            $table->decimal('glukosa_hmi_kg', 14, 2)->default(0);
            $table->decimal('fruktosa_max_ton', 10, 2)->default(1200);
            $table->decimal('fruktosa_aktual_kg', 14, 2)->default(0);
            $table->decimal('fruktosa_sap_kg', 14, 2)->default(0);
            $table->decimal('fruktosa_hmi_kg', 14, 2)->default(0);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('wlq_dailies', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->decimal('transfer_glukosa_kg', 14, 2)->default(0);
            $table->decimal('transfer_hfcs_kg', 14, 2)->default(0);
            $table->decimal('incoming_glukosa_kg', 14, 2)->default(0);
            $table->decimal('incoming_hfcs_kg', 14, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wlq_dailies');
        Schema::dropIfExists('wlq_stock_weeklies');
        Schema::dropIfExists('wrm_susut_monthlies');
    }
};
