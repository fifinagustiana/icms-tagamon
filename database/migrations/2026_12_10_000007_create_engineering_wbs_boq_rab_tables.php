<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wbs_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('wbs_items')->cascadeOnDelete();
            $table->string('kode_wbs', 40);
            $table->string('nama', 180);
            $table->decimal('bobot_persen', 5, 2)->default(0);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['proyek_id', 'kode_wbs']);
        });

        Schema::create('boq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->foreignId('wbs_item_id')->constrained('wbs_items')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->string('kode_item', 60);
            $table->string('uraian', 220);
            $table->string('satuan', 30);
            $table->decimal('volume_kontrak', 15, 3);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();

            $table->unique(['proyek_id', 'kode_item']);
        });

        Schema::create('budget_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('judul', 180);
            $table->enum('status', ['draft', 'submitted', 'approved', 'superseded', 'rejected'])->default('draft');
            $table->decimal('total_anggaran', 18, 2)->default(0);
            $table->foreignId('parent_version_id')->nullable()->constrained('budget_versions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['proyek_id', 'version_number']);
        });

        Schema::create('rab_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_version_id')->constrained('budget_versions')->cascadeOnDelete();
            $table->foreignId('wbs_item_id')->constrained('wbs_items')->cascadeOnDelete();
            $table->foreignId('boq_item_id')->nullable()->constrained('boq_items')->nullOnDelete();
            $table->enum('cost_category', ['material', 'labor', 'equipment', 'subcon', 'overhead']);
            $table->string('uraian', 220);
            $table->string('satuan', 30);
            $table->decimal('volume', 15, 3);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_items');
        Schema::dropIfExists('budget_versions');
        Schema::dropIfExists('boq_items');
        Schema::dropIfExists('wbs_items');
    }
};
