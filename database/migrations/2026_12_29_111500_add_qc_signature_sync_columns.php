<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicle_transactions')) {
            Schema::table('vehicle_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('vehicle_transactions', 'qc_signer_name')) {
                    $table->string('qc_signer_name', 150)->nullable()->after('qc_notes');
                }
                if (!Schema::hasColumn('vehicle_transactions', 'qc_signer_nik')) {
                    $table->string('qc_signer_nik', 50)->nullable()->after('qc_signer_name');
                }
                if (!Schema::hasColumn('vehicle_transactions', 'qc_signature_path')) {
                    $table->string('qc_signature_path', 255)->nullable()->after('qc_signer_nik');
                }
                if (!Schema::hasColumn('vehicle_transactions', 'qc_signed_at')) {
                    $table->dateTime('qc_signed_at')->nullable()->after('qc_signature_path');
                }
            });
        }

        if (Schema::hasTable('wrm_bongkar_muats')) {
            Schema::table('wrm_bongkar_muats', function (Blueprint $table) {
                if (!Schema::hasColumn('wrm_bongkar_muats', 'qc_signer_name')) {
                    $table->string('qc_signer_name', 150)->nullable()->after('qc_user_id');
                }
            });
        }

        if (Schema::hasTable('wpm_bongkar_muats')) {
            Schema::table('wpm_bongkar_muats', function (Blueprint $table) {
                if (!Schema::hasColumn('wpm_bongkar_muats', 'qc_signer_name')) {
                    $table->string('qc_signer_name', 150)->nullable()->after('qc_user_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vehicle_transactions')) {
            Schema::table('vehicle_transactions', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['qc_signer_name', 'qc_signer_nik', 'qc_signature_path', 'qc_signed_at'],
                    fn ($c) => Schema::hasColumn('vehicle_transactions', $c)
                ));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('wrm_bongkar_muats') && Schema::hasColumn('wrm_bongkar_muats', 'qc_signer_name')) {
            Schema::table('wrm_bongkar_muats', function (Blueprint $table) {
                $table->dropColumn('qc_signer_name');
            });
        }

        if (Schema::hasTable('wpm_bongkar_muats') && Schema::hasColumn('wpm_bongkar_muats', 'qc_signer_name')) {
            Schema::table('wpm_bongkar_muats', function (Blueprint $table) {
                $table->dropColumn('qc_signer_name');
            });
        }
    }
};
