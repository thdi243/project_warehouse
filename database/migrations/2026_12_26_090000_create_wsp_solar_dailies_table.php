<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wsp_solar_dailies', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('unit_name', 80)->default('LOADER');
            $table->decimal('qty_liter', 12, 2)->default(0);
            $table->decimal('stock_on_hand', 12, 2)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wsp_solar_dailies');
    }
};
