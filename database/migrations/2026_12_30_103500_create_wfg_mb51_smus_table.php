<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wfg_mb51_smus', function (Blueprint $table) {
            $table->id();
            $table->date('posting_date')->index();
            $table->string('mid', 40)->index();
            $table->string('material_desc', 255)->nullable();
            $table->decimal('qty', 14, 2)->default(0);
            $table->string('uom', 20)->default('BOX');
            $table->string('movement_type', 20)->nullable();
            $table->string('direction', 20)->default('outbound');
            $table->decimal('qty_per_pallet', 12, 2)->default(0);
            $table->integer('qty_pallet')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['posting_date', 'direction'], 'idx_wfg_mb51_smus_date_dir');
        });

        Schema::table('wfg_throughput_dailies', function (Blueprint $table) {
            if (!Schema::hasColumn('wfg_throughput_dailies', 'outbound_smu_pallet')) {
                $table->decimal('outbound_smu_pallet', 14, 2)->default(0)->after('outbound_smu_box');
            }
            if (!Schema::hasColumn('wfg_throughput_dailies', 'inbound_smu_pallet')) {
                $table->decimal('inbound_smu_pallet', 14, 2)->default(0)->after('inbound_smu_box');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wfg_throughput_dailies', function (Blueprint $table) {
            if (Schema::hasColumn('wfg_throughput_dailies', 'outbound_smu_pallet')) {
                $table->dropColumn('outbound_smu_pallet');
            }
            if (Schema::hasColumn('wfg_throughput_dailies', 'inbound_smu_pallet')) {
                $table->dropColumn('inbound_smu_pallet');
            }
        });
        Schema::dropIfExists('wfg_mb51_smus');
    }
};
