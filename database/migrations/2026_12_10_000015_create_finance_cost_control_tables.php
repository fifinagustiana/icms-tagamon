<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_codes', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 150);
            $table->enum('kategori', ['material', 'labor', 'equipment', 'subcon', 'overhead']);
            $table->timestamps();
        });

        Schema::create('ap_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('no_invoice', 80)->unique();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('proyek_id')->nullable()->constrained('proyeks')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('equipment_rental_id')->nullable()->constrained('equipment_rentals')->nullOnDelete();
            $table->foreignId('cost_code_id')->nullable()->constrained('cost_codes')->nullOnDelete();
            $table->date('tanggal');
            $table->date('jatuh_tempo');
            $table->decimal('total_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'void'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ap_payments', function (Blueprint $table) {
            $table->id();
            $table->string('no_payment', 80)->unique();
            $table->foreignId('ap_invoice_id')->constrained('ap_invoices')->cascadeOnDelete();
            $table->date('tanggal_bayar');
            $table->decimal('amount', 18, 2);
            $table->enum('metode', ['transfer', 'cash', 'giro'])->default('transfer');
            $table->string('referensi_bank', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ar_billings', function (Blueprint $table) {
            $table->id();
            $table->string('no_tagihan', 80)->unique();
            $table->foreignId('proyek_id')->nullable()->constrained('proyeks')->restrictOnDelete();
            $table->foreignId('progress_verification_id')->nullable()->constrained('progress_verifications')->nullOnDelete();
            $table->foreignId('equipment_rental_id')->nullable()->constrained('equipment_rentals')->nullOnDelete();
            $table->string('client_name', 150);
            $table->date('tanggal');
            $table->date('jatuh_tempo');
            $table->decimal('nilai_bruto', 18, 2);
            $table->decimal('retensi_amount', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('nilai_netto', 18, 2);
            $table->decimal('received_amount', 18, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'void'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ar_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('no_receipt', 80)->unique();
            $table->foreignId('ar_billing_id')->constrained('ar_billings')->cascadeOnDelete();
            $table->date('tanggal_terima');
            $table->decimal('amount', 18, 2);
            $table->enum('metode', ['transfer', 'cash', 'giro'])->default('transfer');
            $table->string('referensi_bank', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_receipts');
        Schema::dropIfExists('ar_billings');
        Schema::dropIfExists('ap_payments');
        Schema::dropIfExists('ap_invoices');
        Schema::dropIfExists('cost_codes');
    }
};
