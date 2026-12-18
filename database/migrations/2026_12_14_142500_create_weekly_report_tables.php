<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('weekly_report_targets')) {
            Schema::create('weekly_report_targets', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year')->unique();
                $table->decimal('target_outbound_box', 16, 2)->default(0);
                $table->string('target_note')->nullable();
                $table->string('cover_title')->default('WAREHOUSE DEPT');
                $table->string('cover_subtitle')->default('WFG, WRM, WPM, WCP, WSP & BATU BARA');
                $table->string('cover_presenter')->default('Warehouse Dept.');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wfg_throughput_dailies')) {
            Schema::create('wfg_throughput_dailies', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->decimal('qty_outbound_box', 16, 2)->default(0);
                $table->decimal('qty_outbound_pallet', 14, 2)->default(0);
                $table->decimal('qty_inbound_box', 16, 2)->default(0);
                $table->decimal('qty_inbound_pallet', 14, 2)->default(0);
                $table->decimal('total_throughput_box', 16, 2)->default(0);
                $table->decimal('total_throughput_pallet', 14, 2)->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wfg_throughput_monthlies')) {
            Schema::create('wfg_throughput_monthlies', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->string('period_code', 6)->index(); // YYYYMM e.g. 202612
                $table->decimal('qty_outbound_box', 16, 2)->default(0);
                $table->decimal('qty_outbound_pallet', 14, 2)->default(0);
                $table->decimal('qty_inbound_box', 16, 2)->default(0);
                $table->decimal('qty_inbound_pallet', 14, 2)->default(0);
                $table->decimal('total_throughput_box', 16, 2)->default(0);
                $table->decimal('total_throughput_pallet', 14, 2)->default(0);
                $table->boolean('is_manual_override')->default(false);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['year', 'month']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wfg_throughput_monthlies');
        Schema::dropIfExists('wfg_throughput_dailies');
        Schema::dropIfExists('weekly_report_targets');
    }
};
