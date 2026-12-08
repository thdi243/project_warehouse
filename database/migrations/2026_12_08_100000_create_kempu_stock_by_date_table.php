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
        Schema::create('kempu_stock_by_date', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->timestamp('snapshot_at')->nullable();

            // Stok per area (In Transit sudah diatribusikan ke area tujuan masing-masing)
            $table->unsignedInteger('qty_wpm')->default(0);
            $table->unsignedInteger('qty_prd')->default(0);
            $table->unsignedInteger('qty_wfg')->default(0);
            $table->unsignedInteger('qty_pas')->default(0);
            $table->unsignedInteger('qty_qc_pm')->default(0);
            $table->unsignedInteger('qty_qc_proses')->default(0);
            $table->unsignedInteger('qty_eng')->default(0);
            $table->unsignedInteger('qty_scrap')->default(0);

            // Rincian jumlah kempu In Transit yang masuk ke masing-masing area tujuan
            $table->unsignedInteger('in_transit_to_wpm')->default(0);
            $table->unsignedInteger('in_transit_to_prd')->default(0);
            $table->unsignedInteger('in_transit_to_wfg')->default(0);
            $table->unsignedInteger('in_transit_to_pas')->default(0);
            $table->unsignedInteger('total_in_transit')->default(0);

            // Total
            $table->unsignedInteger('total_active')->default(0);
            $table->unsignedInteger('total_all')->default(0);
            $table->string('source', 30)->default('scheduler');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kempu_stock_by_date');
    }
};
