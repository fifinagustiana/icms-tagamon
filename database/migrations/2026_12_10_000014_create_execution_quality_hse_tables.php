<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->string('no_report', 80)->unique();
            $table->foreignId('proyek_id')->constrained('proyeks')->restrictOnDelete();
            $table->date('tanggal');
            $table->enum('cuaca', ['cerah', 'berawan', 'hujan_ringan', 'hujan_lebat'])->default('cerah');
            $table->unsignedInteger('tenaga_kerja_count')->default(0);
            $table->text('ringkasan_pekerjaan');
            $table->text('kendala')->nullable();
            $table->enum('status', ['draft', 'submitted', 'verified', 'rejected'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_report_id')->constrained('daily_reports')->cascadeOnDelete();
            $table->foreignId('wbs_item_id')->nullable()->constrained('wbs_items')->nullOnDelete();
            $table->foreignId('boq_item_id')->nullable()->constrained('boq_items')->nullOnDelete();
            $table->foreignId('project_task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
            $table->string('uraian_aktivitas', 220);
            $table->decimal('volume_harian', 15, 3)->default(0);
            $table->string('satuan', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('progress_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('no_opname_progres', 80)->unique();
            $table->foreignId('proyek_id')->constrained('proyeks')->restrictOnDelete();
            $table->foreignId('wbs_item_id')->constrained('wbs_items')->restrictOnDelete();
            $table->foreignId('boq_item_id')->nullable()->constrained('boq_items')->nullOnDelete();
            $table->foreignId('daily_report_id')->nullable()->constrained('daily_reports')->nullOnDelete();
            $table->date('periode_akhir');
            $table->decimal('volume_periode', 15, 3);
            $table->decimal('volume_kumulatif', 15, 3)->default(0);
            $table->decimal('persen_progres_item', 5, 2)->default(0);
            $table->enum('status', ['submitted', 'approved', 'rejected'])->default('submitted');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('hse_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('no_hse', 80)->unique();
            $table->foreignId('proyek_id')->constrained('proyeks')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('lokasi_area', 180);
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['safe', 'needs_attention', 'critical'])->default('safe');
            $table->text('ringkasan')->nullable();
            $table->timestamps();
        });

        Schema::create('hse_inspection_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hse_inspection_id')->constrained('hse_inspections')->cascadeOnDelete();
            $table->string('kategori_temuan', 100);
            $table->text('deskripsi');
            $table->enum('tingkat_risiko', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->text('tindakan_perbaikan')->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });

        Schema::create('ncrs', function (Blueprint $table) {
            $table->id();
            $table->string('no_ncr', 80)->unique();
            $table->foreignId('proyek_id')->constrained('proyeks')->restrictOnDelete();
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('judul', 200);
            $table->enum('severity', ['minor', 'major', 'critical'])->default('major');
            $table->text('temuan');
            $table->text('tindakan_korektif')->nullable();
            $table->date('target_selesai')->nullable();
            $table->enum('status', ['open', 'in_progress', 'closed', 'verified'])->default('open');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ncrs');
        Schema::dropIfExists('hse_inspection_findings');
        Schema::dropIfExists('hse_inspections');
        Schema::dropIfExists('progress_verifications');
        Schema::dropIfExists('daily_report_items');
        Schema::dropIfExists('daily_reports');
    }
};
