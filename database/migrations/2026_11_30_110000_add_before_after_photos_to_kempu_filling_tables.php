<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kempu_main', function (Blueprint $table) {
            $table->string('foto_before_1', 255)->nullable()->after('no_po');
            $table->string('foto_before_2', 255)->nullable()->after('foto_before_1');
            $table->string('foto_before_3', 255)->nullable()->after('foto_before_2');
            $table->string('foto_before_4', 255)->nullable()->after('foto_before_3');
            $table->string('foto_after_1', 255)->nullable()->after('foto_before_4');
            $table->string('foto_after_2', 255)->nullable()->after('foto_after_1');
            $table->string('foto_after_3', 255)->nullable()->after('foto_after_2');
            $table->string('foto_after_4', 255)->nullable()->after('foto_after_3');
        });

        Schema::table('kempu_cycle_fillings', function (Blueprint $table) {
            $table->string('foto_before_1', 255)->nullable()->after('no_po');
            $table->string('foto_before_2', 255)->nullable()->after('foto_before_1');
            $table->string('foto_before_3', 255)->nullable()->after('foto_before_2');
            $table->string('foto_before_4', 255)->nullable()->after('foto_before_3');
            $table->string('foto_after_1', 255)->nullable()->after('foto_before_4');
            $table->string('foto_after_2', 255)->nullable()->after('foto_after_1');
            $table->string('foto_after_3', 255)->nullable()->after('foto_after_2');
            $table->string('foto_after_4', 255)->nullable()->after('foto_after_3');
            $table->boolean('is_draft')->default(false)->after('foto_after_4');
        });

        // Copy existing foto_1..4 to foto_before_1..4 if present
        try {
            DB::statement("UPDATE kempu_main SET foto_before_1 = foto_1, foto_before_2 = foto_2, foto_before_3 = foto_3, foto_before_4 = foto_4 WHERE foto_1 IS NOT NULL");
            DB::statement("UPDATE kempu_cycle_fillings SET foto_before_1 = foto_1, foto_before_2 = foto_2, foto_before_3 = foto_3, foto_before_4 = foto_4 WHERE foto_1 IS NOT NULL");
        } catch (\Throwable $e) {
            // Ignore if columns were empty
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kempu_main', function (Blueprint $table) {
            $table->dropColumn([
                'foto_before_1',
                'foto_before_2',
                'foto_before_3',
                'foto_before_4',
                'foto_after_1',
                'foto_after_2',
                'foto_after_3',
                'foto_after_4',
            ]);
        });

        Schema::table('kempu_cycle_fillings', function (Blueprint $table) {
            $table->dropColumn([
                'foto_before_1',
                'foto_before_2',
                'foto_before_3',
                'foto_before_4',
                'foto_after_1',
                'foto_after_2',
                'foto_after_3',
                'foto_after_4',
                'is_draft',
            ]);
        });
    }
};
