<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('weekly_presentations')) {
            Schema::create('weekly_presentations', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->unsignedSmallInteger('year')->nullable();
                $table->date('week_start')->nullable();
                $table->date('update_date')->nullable();
                $table->string('week_label', 100)->nullable();
                $table->longText('deck_json');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('created_by_name', 120)->nullable();
                $table->timestamps();

                $table->index(['year', 'week_start']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_presentations');
    }
};
