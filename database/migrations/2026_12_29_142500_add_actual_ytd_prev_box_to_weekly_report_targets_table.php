<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_report_targets', function (Blueprint $table) {
            if (!Schema::hasColumn('weekly_report_targets', 'actual_ytd_prev_box')) {
                $table->decimal('actual_ytd_prev_box', 18, 2)->nullable()->after('target_outbound_box');
            }
        });
    }

    public function down(): void
    {
        Schema::table('weekly_report_targets', function (Blueprint $table) {
            if (Schema::hasColumn('weekly_report_targets', 'actual_ytd_prev_box')) {
                $table->dropColumn('actual_ytd_prev_box');
            }
        });
    }
};
