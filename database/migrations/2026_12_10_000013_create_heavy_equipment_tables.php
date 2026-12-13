<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120)->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->string('kode_alat', 50)->unique();
            $table->string('nama', 160);
            $table->foreignId('equipment_category_id')->constrained('equipment_categories')->restrictOnDelete();
            $table->string('merk', 80)->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedSmallInteger('tahun_buat')->nullable();
            $table->string('no_polisi_serial', 80)->nullable();
            $table->enum('ownership_type', ['owned', 'vendor_rented'])->default('owned');
            $table->enum('status', ['available', 'assigned', 'maintenance', 'retired'])->default('available');
            $table->decimal('hourly_rate', 15, 2)->default(0);
            $table->decimal('daily_rate', 15, 2)->default(0);
            $table->decimal('hour_meter_current', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('equipment_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('no_assignment', 80)->unique();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->foreignId('proyek_id')->constrained('proyeks')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['reserved', 'active', 'completed', 'cancelled'])->default('reserved');
            $table->string('operator_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['equipment_id', 'start_date', 'end_date']);
        });

        Schema::create('equipment_rentals', function (Blueprint $table) {
            $table->id();
            $table->string('no_rental', 80)->unique();
            $table->enum('direction', ['outbound_to_client', 'inbound_from_vendor']);
            $table->foreignId('proyek_id')->nullable()->constrained('proyeks')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('client_name', 150)->nullable();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('rate_type', ['hourly', 'daily', 'monthly'])->default('daily');
            $table->decimal('rate_amount', 15, 2);
            $table->decimal('estimated_total', 18, 2)->default(0);
            $table->enum('status', ['draft', 'active', 'completed', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['equipment_id', 'start_date', 'end_date']);
        });

        Schema::create('equipment_operation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('equipment_assignments')->nullOnDelete();
            $table->foreignId('proyek_id')->nullable()->constrained('proyeks')->nullOnDelete();
            $table->date('tanggal');
            $table->decimal('hm_start', 12, 2);
            $table->decimal('hm_end', 12, 2);
            $table->decimal('operating_hours', 6, 2);
            $table->decimal('idle_hours', 6, 2)->default(0);
            $table->decimal('fuel_used_liter', 10, 2)->default(0);
            $table->string('operator_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('equipment_maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('no_maintenance', 80)->unique();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->enum('tipe', ['preventive', 'corrective'])->default('preventive');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->decimal('biaya', 18, 2)->default(0);
            $table->string('vendor_name', 150)->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed'])->default('scheduled');
            $table->text('deskripsi')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_maintenances');
        Schema::dropIfExists('equipment_operation_logs');
        Schema::dropIfExists('equipment_rentals');
        Schema::dropIfExists('equipment_assignments');
        Schema::dropIfExists('equipments');
        Schema::dropIfExists('equipment_categories');
    }
};
