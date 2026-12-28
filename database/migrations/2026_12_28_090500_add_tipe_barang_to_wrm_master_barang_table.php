<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wrm_master_barang', function (Blueprint $table) {
            if (!Schema::hasColumn('wrm_master_barang', 'tipe_barang')) {
                $table->string('tipe_barang', 20)->default('non_liquid')->after('uom');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wrm_master_barang', function (Blueprint $table) {
            if (Schema::hasColumn('wrm_master_barang', 'tipe_barang')) {
                $table->dropColumn('tipe_barang');
            }
        });
    }
};
