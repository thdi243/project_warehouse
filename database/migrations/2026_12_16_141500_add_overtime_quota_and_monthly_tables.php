<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wfg_overtime_dailies', function (Blueprint $table) {
            if (!Schema::hasColumn('wfg_overtime_dailies', 'total_index')) {
                $table->decimal('total_index', 10, 2)->default(0)->after('total_jam');
            }
        });

        Schema::table('weekly_report_targets', function (Blueprint $table) {
            if (!Schema::hasColumn('weekly_report_targets', 'overtime_kuota_awal')) {
                $table->decimal('overtime_kuota_awal', 12, 2)->default(2243)->after('mp_bas_detail');
            }
            if (!Schema::hasColumn('weekly_report_targets', 'overtime_jam_kerja')) {
                $table->decimal('overtime_jam_kerja', 12, 2)->default(8650)->after('overtime_kuota_awal');
            }
        });

        if (!Schema::hasTable('wfg_overtime_monthlies')) {
            Schema::create('wfg_overtime_monthlies', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->decimal('total_jam', 10, 2)->default(0);
                $table->decimal('total_index', 10, 2)->default(0);
                $table->decimal('sisa_kuota', 12, 2)->nullable();
                $table->decimal('pct_overtime', 8, 2)->nullable();
                $table->boolean('is_manual_override')->default(false);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->unique(['year', 'month']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wfg_overtime_monthlies');

        Schema::table('weekly_report_targets', function (Blueprint $table) {
            $cols = array_filter([
                'overtime_kuota_awal',
                'overtime_jam_kerja',
            ], fn ($c) => Schema::hasColumn('weekly_report_targets', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('wfg_overtime_dailies', function (Blueprint $table) {
            if (Schema::hasColumn('wfg_overtime_dailies', 'total_index')) {
                $table->dropColumn('total_index');
            }
        });
    }
};
