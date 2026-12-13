<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyeks', function (Blueprint $table) {
            $table->string('kode_proyek', 50)->nullable()->unique()->after('id');
            $table->string('klien', 150)->nullable()->after('lokasi');
            $table->string('jenis_pekerjaan', 60)->nullable()->after('klien');
            $table->decimal('nilai_kontrak', 18, 2)->default(0)->after('jenis_pekerjaan');
            $table->decimal('retensi_persen', 5, 2)->default(5.00)->after('nilai_kontrak');
            $table->foreignId('project_manager_id')->nullable()->after('retensi_persen')->constrained('users')->nullOnDelete();
            $table->text('deskripsi')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('proyeks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_manager_id');
            $table->dropColumn([
                'kode_proyek',
                'klien',
                'jenis_pekerjaan',
                'nilai_kontrak',
                'retensi_persen',
                'deskripsi',
            ]);
        });
    }
};
