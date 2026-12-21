<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Slide 10: (WRM) - Total Capacity
        if (!Schema::hasTable('wrm_capacity_weeklies')) {
            Schema::create('wrm_capacity_weeklies', function (Blueprint $table) {
                $table->id();
                $table->date('week_start');
                $table->string('mid', 30)->nullable();
                $table->string('description', 150);
                $table->string('row_type', 20)->default('item'); // item, unusable, wpm, pas, unused
                $table->unsignedInteger('wrm3')->default(0);
                $table->unsignedInteger('wrm5')->default(0);
                $table->unsignedInteger('wrm6')->default(0);
                $table->unsignedInteger('whu_max_ppic')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['week_start', 'sort_order']);
            });
        }

        // Slide 11: (WRM) - Incoming Updates
        if (!Schema::hasTable('wrm_incoming_dailies')) {
            Schema::create('wrm_incoming_dailies', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal');
                $table->string('item_name', 120);
                $table->decimal('qty_kg', 14, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['tanggal', 'item_name']);
            });
        }

        // Slide 12: (WRM) - Reservasi Produksi (Transfer ke Produksi in Pallet)
        if (!Schema::hasTable('wrm_transfer_dailies')) {
            Schema::create('wrm_transfer_dailies', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal');
                $table->string('item_name', 150);
                $table->unsignedInteger('qty_pallet')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['tanggal', 'item_name']);
            });
        }

        // Slide 13: (WRM) - History Transfer Gula Kelapa
        if (!Schema::hasTable('wrm_gula_kelapa_weeklies')) {
            Schema::create('wrm_gula_kelapa_weeklies', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('week_number');
                $table->decimal('gula_kelapa_b_kg', 14, 2)->default(0);
                $table->decimal('gula_kelapa_kg', 14, 2)->default(0);
                $table->decimal('total_transfer_kg', 14, 2)->default(0);
                $table->unsignedTinyInteger('working_days')->default(6);
                $table->decimal('avg_per_day_kg', 14, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['year', 'week_number']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wrm_gula_kelapa_weeklies');
        Schema::dropIfExists('wrm_transfer_dailies');
        Schema::dropIfExists('wrm_incoming_dailies');
        Schema::dropIfExists('wrm_capacity_weeklies');
    }
};
