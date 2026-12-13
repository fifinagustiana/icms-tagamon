<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->string('no_kontrak', 80)->unique();
            $table->string('judul', 200);
            $table->string('pihak_klien', 150);
            $table->decimal('nilai_kontrak', 18, 2);
            $table->date('tanggal_kontrak');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['draft', 'active', 'completed', 'terminated'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contract_addendums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_contract_id')->constrained('project_contracts')->cascadeOnDelete();
            $table->string('no_addendum', 80)->unique();
            $table->string('judul', 200);
            $table->decimal('perubahan_nilai', 18, 2)->default(0);
            $table->integer('perubahan_hari')->default(0);
            $table->date('tanggal_addendum');
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected'])->default('draft');
            $table->text('alasan')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->string('judul', 180);
            $table->date('target_tanggal');
            $table->decimal('bobot_persen', 5, 2)->default(0);
            $table->enum('status', ['pending', 'in_progress', 'achieved', 'delayed'])->default('pending');
            $table->date('tanggal_capai')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('contract_addendums');
        Schema::dropIfExists('project_contracts');
    }
};
