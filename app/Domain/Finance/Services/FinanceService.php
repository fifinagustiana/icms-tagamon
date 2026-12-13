<?php

namespace App\Domain\Finance\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Domain\Execution\Models\ProgressVerification;
use App\Domain\Finance\Models\ApInvoice;
use App\Domain\Finance\Models\ApPayment;
use App\Domain\Finance\Models\ArBilling;
use App\Domain\Finance\Models\ArReceipt;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly AuditService $auditService
    ) {
    }

    public function createApInvoice(array $data, User $actor): ApInvoice
    {
        return DB::transaction(function () use ($data, $actor) {
            $invoice = ApInvoice::create([
                'no_invoice'          => ! empty($data['no_invoice']) ? $data['no_invoice'] : $this->numberingService->generateUniqueCode('API', 'ap_invoices', 'no_invoice'),
                'supplier_id'         => $data['supplier_id'] ?? null,
                'proyek_id'           => $data['proyek_id'] ?? null,
                'purchase_order_id'   => $data['purchase_order_id'] ?? null,
                'equipment_rental_id' => $data['equipment_rental_id'] ?? null,
                'cost_code_id'        => $data['cost_code_id'] ?? null,
                'tanggal'             => $data['tanggal'],
                'jatuh_tempo'         => $data['jatuh_tempo'],
                'total_amount'        => round((float) $data['total_amount'], 2),
                'paid_amount'         => 0,
                'status'              => ApInvoice::STATUS_UNPAID,
                'notes'               => $data['notes'] ?? null,
                'created_by'          => $actor->id,
            ]);

            $this->auditService->log('ap_invoice.created', $invoice, null, $invoice->toArray(), $invoice->proyek_id, $actor);

            return $invoice;
        });
    }

    public function recordApPayment(ApInvoice $invoice, array $data, User $actor): ApPayment
    {
        return DB::transaction(function () use ($invoice, $data, $actor) {
            $locked = ApInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ApInvoice::STATUS_VOID || $locked->status === ApInvoice::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'status' => "Invoice {$locked->no_invoice} berstatus {$locked->status} dan tidak dapat dibayar lagi.",
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            $remaining = $locked->remainingAmount();

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => "Nominal pembayaran (Rp {$amount}) melebihi sisa hutang (Rp {$remaining}).",
                ]);
            }

            $payment = ApPayment::create([
                'no_payment'     => $this->numberingService->generateUniqueCode('PAY', 'ap_payments', 'no_payment'),
                'ap_invoice_id'  => $locked->id,
                'tanggal_bayar'  => $data['tanggal_bayar'],
                'amount'         => $amount,
                'metode'         => $data['metode'],
                'referensi_bank' => $data['referensi_bank'] ?? null,
                'notes'          => $data['notes'] ?? null,
                'created_by'     => $actor->id,
            ]);

            $newPaid = round((float) $locked->paid_amount + $amount, 2);
            $newStatus = $newPaid >= (float) $locked->total_amount ? ApInvoice::STATUS_PAID : ApInvoice::STATUS_PARTIAL;

            $locked->update([
                'paid_amount' => $newPaid,
                'status'      => $newStatus,
            ]);

            $this->auditService->log('ap_payment.recorded', $payment, null, $payment->toArray(), $locked->proyek_id, $actor);

            return $payment;
        });
    }

    public function createArBilling(array $data, User $actor): ArBilling
    {
        if (! empty($data['progress_verification_id'])) {
            $pv = ProgressVerification::findOrFail($data['progress_verification_id']);
            if ($pv->status !== ProgressVerification::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'progress_verification_id' => 'Termin proyek hanya dapat ditagihkan dari pengukuran progres yang sudah approved.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $actor) {
            $bruto = round((float) $data['nilai_bruto'], 2);
            $retensi = isset($data['retensi_amount']) ? round((float) $data['retensi_amount'], 2) : 0.0;
            if ($retensi == 0.0 && ! empty($data['proyek_id'])) {
                $proyek = Proyek::find($data['proyek_id']);
                if ($proyek && (float) $proyek->retensi_persen > 0) {
                    $retensi = round($bruto * ((float) $proyek->retensi_persen / 100), 2);
                }
            }
            $tax = round((float) ($data['tax_amount'] ?? 0), 2);
            $netto = max(0.0, round($bruto - $retensi + $tax, 2));

            $billing = ArBilling::create([
                'no_tagihan'               => ! empty($data['no_tagihan']) ? $data['no_tagihan'] : $this->numberingService->generateUniqueCode('INV', 'ar_billings', 'no_tagihan'),
                'proyek_id'                => $data['proyek_id'] ?? null,
                'progress_verification_id' => $data['progress_verification_id'] ?? null,
                'equipment_rental_id'      => $data['equipment_rental_id'] ?? null,
                'client_name'              => $data['client_name'],
                'tanggal'                  => $data['tanggal'],
                'jatuh_tempo'              => $data['jatuh_tempo'],
                'nilai_bruto'              => $bruto,
                'retensi_amount'           => $retensi,
                'tax_amount'               => $tax,
                'nilai_netto'              => $netto,
                'received_amount'          => 0,
                'status'                   => ArBilling::STATUS_UNPAID,
                'notes'                    => $data['notes'] ?? null,
                'created_by'               => $actor->id,
            ]);

            $this->auditService->log('ar_billing.created', $billing, null, $billing->toArray(), $billing->proyek_id, $actor);

            return $billing;
        });
    }

    public function recordArReceipt(ArBilling $billing, array $data, User $actor): ArReceipt
    {
        return DB::transaction(function () use ($billing, $data, $actor) {
            $locked = ArBilling::whereKey($billing->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ArBilling::STATUS_VOID || $locked->status === ArBilling::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'status' => "Tagihan {$locked->no_tagihan} berstatus {$locked->status}.",
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            $remaining = $locked->remainingAmount();

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => "Nominal penerimaan (Rp {$amount}) melebihi sisa tagihan (Rp {$remaining}).",
                ]);
            }

            $receipt = ArReceipt::create([
                'no_receipt'     => $this->numberingService->generateUniqueCode('RCV', 'ar_receipts', 'no_receipt'),
                'ar_billing_id'  => $locked->id,
                'tanggal_terima' => $data['tanggal_terima'],
                'amount'         => $amount,
                'metode'         => $data['metode'],
                'referensi_bank' => $data['referensi_bank'] ?? null,
                'notes'          => $data['notes'] ?? null,
                'created_by'     => $actor->id,
            ]);

            $newReceived = round((float) $locked->received_amount + $amount, 2);
            $newStatus = $newReceived >= (float) $locked->nilai_netto ? ArBilling::STATUS_PAID : ArBilling::STATUS_PARTIAL;

            $locked->update([
                'received_amount' => $newReceived,
                'status'          => $newStatus,
            ]);

            $this->auditService->log('ar_receipt.recorded', $receipt, null, $receipt->toArray(), $locked->proyek_id, $actor);

            return $receipt;
        });
    }
}
