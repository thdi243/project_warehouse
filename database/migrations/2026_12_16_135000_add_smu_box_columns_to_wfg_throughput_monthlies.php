<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wfg_throughput_monthlies', function (Blueprint $table) {
            if (!Schema::hasColumn('wfg_throughput_monthlies', 'outbound_smu_box')) {
                $table->decimal('outbound_smu_box', 14, 2)->default(0)->after('qty_inbound_pallet');
            }
            if (!Schema::hasColumn('wfg_throughput_monthlies', 'inbound_smu_box')) {
                $table->decimal('inbound_smu_box', 14, 2)->default(0)->after('outbound_smu_box');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wfg_throughput_monthlies', function (Blueprint $table) {
            $cols = array_filter([
                'outbound_smu_box',
                'inbound_smu_box',
            ], fn ($c) => Schema::hasColumn('wfg_throughput_monthlies', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
