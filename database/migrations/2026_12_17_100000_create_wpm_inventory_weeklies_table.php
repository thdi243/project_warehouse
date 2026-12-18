<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wpm_inventory_weeklies')) {
            Schema::create('wpm_inventory_weeklies', function (Blueprint $table) {
                $table->id();
                $table->date('week_start')->unique();
                $table->date('week_end');
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->unsignedTinyInteger('week_of_month');
                $table->string('week_label', 40);
                $table->unsignedInteger('kapasitas_kardus')->default(1040);
                $table->unsignedInteger('actual_kardus')->default(0);
                $table->unsignedInteger('kapasitas_pouch')->default(200);
                $table->unsignedInteger('actual_pouch')->default(0);
                $table->unsignedInteger('kapasitas_lain')->default(560);
                $table->unsignedInteger('actual_lain')->default(0);
                $table->unsignedInteger('total_kapasitas')->default(1800);
                $table->unsignedInteger('total_actual')->default(0);
                $table->decimal('pct_kapasitas', 6, 2)->default(0);
                $table->string('note', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wpm_inventory_weeklies');
    }
};
