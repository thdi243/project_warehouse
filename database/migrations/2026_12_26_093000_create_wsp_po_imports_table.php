<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wsp_po_imports', function (Blueprint $table) {
            $table->id();
            $table->string('no_po', 60);
            $table->string('mid', 40);
            $table->string('deskripsi', 255);
            $table->decimal('qty', 12, 2)->default(0);
            $table->string('uom', 20)->default('PCS');
            $table->string('no_pr', 60)->nullable();
            $table->date('pr_date')->nullable();
            $table->text('penjelasan')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('status', 20)->default('open');
            $table->integer('sort_order')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'sort_order'], 'idx_wsp_po_imports_status_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wsp_po_imports');
    }
};
