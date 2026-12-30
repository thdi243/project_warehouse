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
        // 1. Master / Main MRP
        Schema::create('wsp_mrp_master', function (Blueprint $table) {
            $table->id();
            $table->string('mid', 50)->index();
            $table->string('deskripsi', 255);
            $table->string('uom', 50)->default('PCS');
            $table->string('departemen', 100)->index();
            $table->decimal('qty_mrp', 12, 2)->default(0);
            $table->string('status_health', 30)->default('healthy'); // healthy, need_review
            $table->boolean('has_reservation_3m')->default(true);
            $table->timestamp('last_reservation_check_at')->nullable();
            $table->string('last_pr_number', 100)->nullable();
            $table->date('last_pr_date')->nullable();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['mid', 'departemen']);
        });

        // 2. MRP Requests (Add, Revise, Delete)
        Schema::create('wsp_mrp_requests', function (Blueprint $table) {
            $table->id();
            $table->string('no_doc', 100)->unique();
            $table->date('request_date');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('departemen', 100);
            $table->string('bagian', 100)->nullable();
            $table->string('status', 30)->default('pending'); // draft, pending, approved, rejected
            $table->string('status_sap', 30)->default('pending'); // pending, partial, completed
            $table->text('catatan')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Detail Item Pengajuan MRP
        Schema::create('wsp_mrp_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_request_id')->constrained('wsp_mrp_requests')->cascadeOnDelete();
            $table->string('mid', 50);
            $table->string('deskripsi', 255);
            $table->string('uom', 50)->default('PCS');
            $table->string('tipe_aksi', 30)->default('revise'); // add, revise, delete
            $table->string('status', 30)->default('pending');
            $table->decimal('qty_as_is', 12, 2)->default(0); // Qty saat ini di master (0 jika Add)
            $table->decimal('qty_requirement', 12, 2)->default(0); // Boleh 0 jika delete
            $table->text('catatan')->nullable();
            $table->text('catatan_approval')->nullable();
            $table->string('status_sap', 30)->default('pending'); // pending, updated
            $table->timestamp('sap_updated_at')->nullable();
            $table->foreignId('sap_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. Riwayat Approval Pengajuan MRP
        Schema::create('wsp_mrp_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_request_id')->constrained('wsp_mrp_requests')->cascadeOnDelete();
            $table->integer('level')->default(1);
            $table->string('role_name', 100)->default('Approver');
            $table->foreignId('approver_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 30)->default('pending'); // pending, approved, rejected
            $table->text('catatan')->nullable();
            $table->text('ttd')->nullable();
            $table->timestamp('action_at')->nullable();
            $table->foreignId('action_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 5. Konfigurasi Dynamic Approval Matrix
        Schema::create('wsp_mrp_approval_configs', function (Blueprint $table) {
            $table->id();
            $table->string('departemen', 100);
            $table->string('bagian', 100)->nullable();
            $table->integer('level')->default(1);
            $table->string('role_name', 100); // e.g. Supervisor, Dept Head, etc.
            $table->foreignId('approver_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wsp_mrp_item_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_request_item_id')->constrained('wsp_mrp_request_items')->cascadeOnDelete();
            $table->foreignId('mrp_approval_id')->constrained('wsp_mrp_approvals')->cascadeOnDelete();
            $table->string('status', 30)->default('pending'); // pending, approved, rejected
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // 6. Log Perubahan MRP
        Schema::create('wsp_mrp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_master_id')->nullable()->constrained('wsp_mrp_master')->nullOnDelete();
            $table->foreignId('mrp_request_id')->nullable()->constrained('wsp_mrp_requests')->nullOnDelete();
            $table->string('mid', 50);
            $table->string('tipe_aksi', 30); // add, revise, delete
            $table->decimal('qty_before', 12, 2)->default(0);
            $table->decimal('qty_after', 12, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 7. Data PR MRP Bulanan & Evaluasi Reservasi 3 Bulan
        Schema::create('wsp_mrp_monthly_records', function (Blueprint $table) {
            $table->id();
            $table->string('periode_bulan', 20)->index(); // YYYY-MM
            $table->string('mid', 50)->index();
            $table->string('deskripsi', 255)->nullable();
            $table->string('departemen', 100)->nullable();
            $table->string('no_pr', 100)->nullable();
            $table->date('pr_date')->nullable();
            $table->decimal('qty_pr', 12, 2)->default(0);
            $table->decimal('qty_reservasi_3m', 12, 2)->default(0);
            $table->boolean('has_reservation')->default(false);
            $table->string('status_health', 30)->default('healthy'); // healthy, need_review
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wsp_mrp_monthly_records');
        Schema::dropIfExists('wsp_mrp_logs');
        Schema::dropIfExists('wsp_mrp_approval_configs');
        Schema::dropIfExists('wsp_mrp_approvals');
        Schema::dropIfExists('wsp_mrp_request_items');
        Schema::dropIfExists('wsp_mrp_requests');
        Schema::dropIfExists('wsp_mrp_master');
    }
};
