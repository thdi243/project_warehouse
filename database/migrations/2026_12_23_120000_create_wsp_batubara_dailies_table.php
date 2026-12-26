<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wsp_batubara_dailies', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->decimal('qty', 12, 2)->default(0);
            $table->decimal('cancel_qty', 12, 2)->default(0);
            $table->decimal('total_reservasi', 12, 2)->default(0);
            $table->decimal('stock_on_hand', 12, 2)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wsp_batubara_dailies');
    }
};
