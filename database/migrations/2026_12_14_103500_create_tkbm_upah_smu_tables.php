<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tkbm_upah_smu_masters')) {
            Schema::create('tkbm_upah_smu_masters', function (Blueprint $table) {
                $table->id();
                $table->decimal('rp_per_kg', 12, 2)->default(8);
                $table->decimal('fee_percent', 6, 2)->default(6.50);
                $table->decimal('ppn_percent', 6, 2)->default(11.00);
                $table->decimal('pph_percent', 6, 2)->default(2.00);
                $table->string('keterangan')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });

            // Seed default master tarif sesuai standar awal Upah Bongkar SMU
            DB::table('tkbm_upah_smu_masters')->insert([
                'rp_per_kg'   => 8.00,
                'fee_percent' => 6.50,
                'ppn_percent' => 11.00,
                'pph_percent' => 2.00,
                'keterangan'  => 'Tarif default awal Upah Bongkar SMU',
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        if (!Schema::hasTable('tkbm_upah_smu_batches')) {
            Schema::create('tkbm_upah_smu_batches', function (Blueprint $table) {
                $table->id();
                $table->string('no_dok', 100)->nullable();
                $table->string('rev', 20)->default('0');
                $table->date('tanggal_dokumen')->nullable();
                $table->date('periode_start')->nullable();
                $table->date('periode_end')->nullable();
                $table->string('periode_label', 150)->nullable();
                $table->string('grup', 150)->default('Alvi Yana Jaya');

                // Snapshot nilai master tarif pada saat transaksi disimpan (tidak terpengaruh perubahan master di masa depan)
                $table->unsignedBigInteger('master_id')->nullable();
                $table->decimal('rp_per_kg', 12, 2)->default(0);
                $table->decimal('fee_percent', 6, 2)->default(0);
                $table->decimal('ppn_percent', 6, 2)->default(0);
                $table->decimal('pph_percent', 6, 2)->default(0);

                // Ringkasan total
                $table->unsignedInteger('total_rows')->default(0);
                $table->decimal('total_net_weight', 16, 2)->default(0);
                $table->decimal('total_upah', 18, 2)->default(0);
                $table->decimal('total_fee', 18, 2)->default(0);
                $table->decimal('ppn_amount', 18, 2)->default(0);
                $table->decimal('pph_amount', 18, 2)->default(0);
                $table->decimal('grand_total', 18, 2)->default(0);

                $table->string('ecp_filename')->nullable();
                $table->string('sap_filename')->nullable();
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('master_id')
                    ->references('id')
                    ->on('tkbm_upah_smu_masters')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('tkbm_upah_smu_items')) {
            Schema::create('tkbm_upah_smu_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('batch_id')
                    ->constrained('tkbm_upah_smu_batches')
                    ->onDelete('cascade');
                $table->unsignedBigInteger('wfg_bongkar_muat_id')->nullable();
                $table->date('tanggal')->nullable();
                $table->string('no_ecp', 100)->nullable()->index();
                $table->string('no_truk', 50)->nullable();
                $table->string('no_po', 100)->nullable();
                $table->string('no_ref', 100)->nullable()->index();
                $table->string('no_matdoc', 100)->nullable();
                $table->unsignedInteger('jumlah_tkbm')->default(0);
                $table->string('match_status', 30)->default('matched');
                $table->decimal('net_weight', 14, 2)->default(0);
                $table->decimal('rp_per_kg', 12, 2)->default(0);
                $table->decimal('total', 16, 2)->default(0);
                $table->decimal('fee', 16, 2)->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('permissions')) {
            $now = now();
            DB::table('permissions')->insertOrIgnore([
                [
                    'name'        => 'tkbm-upah-smu',
                    'section'     => 'TKBM',
                    'description' => 'Akses Menu Upah Bongkar SMU',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ],
                [
                    'name'        => 'tkbm-upah-smu-form',
                    'section'     => 'TKBM',
                    'description' => 'Akses Form & Olah Data Upah Bongkar SMU',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ],
                [
                    'name'        => 'tkbm-upah-smu-report',
                    'section'     => 'TKBM',
                    'description' => 'Akses Report & Export PDF Upah Bongkar SMU',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tkbm_upah_smu_items');
        Schema::dropIfExists('tkbm_upah_smu_batches');
        Schema::dropIfExists('tkbm_upah_smu_masters');
    }
};
