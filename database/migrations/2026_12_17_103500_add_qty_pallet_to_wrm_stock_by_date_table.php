<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wrm_stock_by_date', function (Blueprint $table) {
            if (!Schema::hasColumn('wrm_stock_by_date', 'qty_pallet')) {
                $table->unsignedInteger('qty_pallet')->default(0)->after('qty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wrm_stock_by_date', function (Blueprint $table) {
            if (Schema::hasColumn('wrm_stock_by_date', 'qty_pallet')) {
                $table->dropColumn('qty_pallet');
            }
        });
    }
};
