<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_improvements', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20)->default('general'); // 'wcp' or 'general'
            $table->string('title', 255);
            $table->string('before_image_path', 255)->nullable();
            $table->string('after_image_path', 255)->nullable();
            $table->text('before_text')->nullable();
            $table->text('after_text')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['category', 'is_active', 'sort_order'], 'idx_weekly_improvements_cat_act_sort');
        });

        Schema::create('warehouse_cost_ratio_monthlies', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year');
            $table->tinyInteger('month');
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->decimal('cost_pareto', 18, 2)->default(0);
            $table->decimal('pgi_value', 20, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month'], 'uq_wh_cost_ratio_year_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_cost_ratio_monthlies');
        Schema::dropIfExists('weekly_improvements');
    }
};
