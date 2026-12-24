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
        Schema::table('vehicle_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicle_transactions', 'checkout_pos1')) {
                $table->dateTime('checkout_pos1')->nullable()->after('checkin_pos1');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('vehicle_transactions', 'checkout_pos1')) {
                $table->dropColumn('checkout_pos1');
            }
        });
    }
};
