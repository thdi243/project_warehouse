<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wfg_throughput_dailies', function (Blueprint $table) {
            if (!Schema::hasColumn('wfg_throughput_dailies', 'outbound_smu_box')) {
                $table->decimal('outbound_smu_box', 14, 2)->default(0)->after('qty_inbound_pallet');
            }
            if (!Schema::hasColumn('wfg_throughput_dailies', 'inbound_smu_box')) {
                $table->decimal('inbound_smu_box', 14, 2)->default(0)->after('outbound_smu_box');
            }
            if (!Schema::hasColumn('wfg_throughput_dailies', 'jml_mp_bas')) {
                $table->unsignedInteger('jml_mp_bas')->default(0)->after('inbound_smu_box');
            }
            if (!Schema::hasColumn('wfg_throughput_dailies', 'jml_mp_smu')) {
                $table->unsignedInteger('jml_mp_smu')->default(0)->after('jml_mp_bas');
            }
            if (!Schema::hasColumn('wfg_throughput_dailies', 'jml_mp')) {
                $table->unsignedInteger('jml_mp')->default(0)->after('jml_mp_smu');
            }
        });

        Schema::table('wfg_throughput_monthlies', function (Blueprint $table) {
            if (!Schema::hasColumn('wfg_throughput_monthlies', 'box_per_mp_all')) {
                $table->decimal('box_per_mp_all', 12, 2)->nullable()->after('total_throughput_pallet');
            }
            if (!Schema::hasColumn('wfg_throughput_monthlies', 'box_per_mp_bas')) {
                $table->decimal('box_per_mp_bas', 12, 2)->nullable()->after('box_per_mp_all');
            }
        });

        Schema::table('weekly_report_targets', function (Blueprint $table) {
            if (!Schema::hasColumn('weekly_report_targets', 'target_box_per_mp_bas')) {
                $table->decimal('target_box_per_mp_bas', 12, 2)->default(3600)->after('target_outbound_box');
            }
            if (!Schema::hasColumn('weekly_report_targets', 'mp_bas')) {
                $table->unsignedInteger('mp_bas')->default(19)->after('target_box_per_mp_bas');
            }
            if (!Schema::hasColumn('weekly_report_targets', 'mp_smu')) {
                $table->unsignedInteger('mp_smu')->default(8)->after('mp_bas');
            }
            if (!Schema::hasColumn('weekly_report_targets', 'mp_bas_detail')) {
                $table->string('mp_bas_detail')->nullable()->default('Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1')->after('mp_smu');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wfg_throughput_dailies', function (Blueprint $table) {
            $cols = array_filter([
                'outbound_smu_box',
                'inbound_smu_box',
                'jml_mp_bas',
                'jml_mp_smu',
                'jml_mp',
            ], fn ($c) => Schema::hasColumn('wfg_throughput_dailies', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('wfg_throughput_monthlies', function (Blueprint $table) {
            $cols = array_filter([
                'box_per_mp_all',
                'box_per_mp_bas',
            ], fn ($c) => Schema::hasColumn('wfg_throughput_monthlies', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('weekly_report_targets', function (Blueprint $table) {
            $cols = array_filter([
                'target_box_per_mp_bas',
                'mp_bas',
                'mp_smu',
                'mp_bas_detail',
            ], fn ($c) => Schema::hasColumn('weekly_report_targets', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
