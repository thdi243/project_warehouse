<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel Reservasi Pemakaian 3 Bulan (dari SAP GI MvT 201, 261, dll)
        if (!Schema::hasTable('wsp_mrp_reservations')) {
            Schema::create('wsp_mrp_reservations', function (Blueprint $table) {
                $table->id();
                $table->string('material', 50)->index();
                $table->string('mvt', 20)->nullable();
                $table->string('time', 30)->nullable();
                $table->date('entry_date')->nullable();
                $table->date('pstng_date')->nullable();
                $table->decimal('quantity', 14, 3)->default(0);
                $table->string('eun', 30)->nullable();
                $table->string('mat_doc', 50)->nullable()->index();
                $table->string('material_description', 255)->nullable();
                $table->string('movement_type_text', 150)->nullable();
                $table->string('order_no', 50)->nullable()->index();
                $table->string('cost_ctr', 50)->nullable()->index();
                $table->string('batch_upload', 100)->nullable()->index();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Tabel Data PR MRP (Purchasing Requisition dari SAP)
        if (!Schema::hasTable('wsp_mrp_prs')) {
            Schema::create('wsp_mrp_prs', function (Blueprint $table) {
                $table->id();
                $table->date('req_date')->nullable();
                $table->date('release_date')->nullable();
                $table->string('purch_req', 50)->index();
                $table->string('material', 50)->index();
                $table->string('short_text', 255)->nullable();
                $table->decimal('quantity', 14, 3)->default(0);
                $table->string('un', 30)->nullable();
                $table->string('pgr', 30)->nullable();
                $table->string('batch_upload', 100)->nullable()->index();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Tambahkan kolom usage_3m dan notes pada wsp_mrp_master jika belum ada
        Schema::table('wsp_mrp_master', function (Blueprint $table) {
            if (!Schema::hasColumn('wsp_mrp_master', 'usage_3m')) {
                $table->decimal('usage_3m', 14, 3)->nullable()->after('qty_mrp');
            }
            if (!Schema::hasColumn('wsp_mrp_master', 'notes')) {
                $table->text('notes')->nullable()->after('usage_3m');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wsp_mrp_master', function (Blueprint $table) {
            if (Schema::hasColumn('wsp_mrp_master', 'notes')) {
                $table->dropColumn('notes');
            }
            if (Schema::hasColumn('wsp_mrp_master', 'usage_3m')) {
                $table->dropColumn('usage_3m');
            }
        });

        Schema::dropIfExists('wsp_mrp_prs');
        Schema::dropIfExists('wsp_mrp_reservations');
    }
};
