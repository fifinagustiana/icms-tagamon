<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Services\ApprovalService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\GoodsReceiptItem;
use App\Domain\Procurement\Models\MaterialRequest;
use App\Domain\Procurement\Models\MaterialRequestItem;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Models\PurchaseRequisitionItem;
use App\Domain\Procurement\Models\QcInspection;
use App\Domain\Procurement\Models\QcInspectionItem;
use App\Domain\Procurement\Models\SupplierQuotation;
use App\Domain\Procurement\Models\SupplierQuotationItem;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcurementService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly ApprovalService $approvalService,
        private readonly WarehouseLedgerService $warehouseLedgerService,
        private readonly AuditService $auditService
    ) {
    }

    public function createMaterialRequest(array $header, array $items, User $actor): MaterialRequest
    {
        return DB::transaction(function () use ($header, $items, $actor) {
            $mr = MaterialRequest::create([
                'no_mr'        => $this->numberingService->generateUniqueCode('MR', 'material_requests', 'no_mr'),
                'proyek_id'    => $header['proyek_id'],
                'wbs_item_id'  => $header['wbs_item_id'] ?? null,
                'warehouse_id' => $header['warehouse_id'],
                'requested_by' => $actor->id,
                'needed_date'  => $header['needed_date'] ?? null,
                'status'       => MaterialRequest::STATUS_DRAFT,
                'notes'        => $header['notes'] ?? null,
            ]);

            foreach ($items as $line) {
                MaterialRequestItem::create([
                    'material_request_id' => $mr->id,
                    'material_id'         => $line['material_id'],
                    'qty_requested'       => $line['qty_requested'],
                    'notes'               => $line['notes'] ?? null,
                ]);
            }

            $this->auditService->log('material_request.created', $mr, null, $mr->toArray(), $mr->proyek_id, $actor);

            return $mr->load('items.material');
        });
    }

    public function submitMaterialRequest(MaterialRequest $mr, User $actor): ApprovalRequest
    {
        if ($mr->status !== MaterialRequest::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Hanya Material Request berstatus draft yang dapat diajukan.',
            ]);
        }

        return DB::transaction(function () use ($mr, $actor) {
            $mr->update(['status' => MaterialRequest::STATUS_SUBMITTED]);

            $approval = $this->approvalService->submit(
                $mr,
                'material_request_approval',
                $actor,
                0,
                $mr->proyek_id,
                "Material Request {$mr->no_mr}"
            );

            $this->auditService->log('material_request.submitted', $mr, ['status' => 'draft'], ['status' => 'submitted'], $mr->proyek_id, $actor);

            return $approval;
        });
    }

    public function convertMrToPr(MaterialRequest $mr, User $actor): PurchaseRequisition
    {
        if ($mr->status !== MaterialRequest::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya Material Request yang sudah approved yang dapat dikonversi menjadi PR.',
            ]);
        }

        return DB::transaction(function () use ($mr, $actor) {
            $pr = PurchaseRequisition::create([
                'no_pr'               => $this->numberingService->generateUniqueCode('PR', 'purchase_requisitions', 'no_pr'),
                'material_request_id' => $mr->id,
                'proyek_id'           => $mr->proyek_id,
                'requested_by'        => $actor->id,
                'tanggal'             => now()->toDateString(),
                'status'              => PurchaseRequisition::STATUS_APPROVED,
                'notes'               => "Konversi dari {$mr->no_mr}",
            ]);

            foreach ($mr->items as $item) {
                $material = Material::findOrFail($item->material_id);
                PurchaseRequisitionItem::create([
                    'purchase_requisition_id' => $pr->id,
                    'material_id'             => $material->id,
                    'qty'                     => $item->qty_requested,
                    'estimated_unit_price'    => $material->harga,
                ]);
            }

            $mr->update(['status' => MaterialRequest::STATUS_CONVERTED]);
            $this->auditService->log('purchase_requisition.converted_from_mr', $pr, null, $pr->toArray(), $pr->proyek_id, $actor);

            return $pr->load('items.material');
        });
    }

    /**
     * Direct shortcut: convert an approved Material Request straight into a Draft Purchase Order.
     */
    public function convertMrToPoDirect(MaterialRequest $mr, int $supplierId, User $actor, float $taxPercent = 11.0): PurchaseOrder
    {
        if ($mr->status !== MaterialRequest::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya Material Request yang sudah approved yang dapat dibuatkan PO.',
            ]);
        }

        $mr->loadMissing('items.material');
        if ($mr->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Material Request tidak memiliki item untuk dijadikan PO.',
            ]);
        }

        return DB::transaction(function () use ($mr, $supplierId, $actor, $taxPercent) {
            $items = $mr->items->map(function (MaterialRequestItem $item) {
                $material = Material::findOrFail($item->material_id);

                return [
                    'material_id' => $material->id,
                    'qty_ordered' => $item->qty_requested,
                    'unit_price'  => (float) $material->harga,
                ];
            })->all();

            $po = $this->createPurchaseOrder(
                [
                    'proyek_id'    => $mr->proyek_id,
                    'supplier_id'  => $supplierId,
                    'warehouse_id' => $mr->warehouse_id,
                    'tanggal'      => now()->toDateString(),
                    'expected_date' => $mr->needed_date?->toDateString(),
                    'tax_percent'  => $taxPercent,
                    'notes'        => "Konversi langsung dari {$mr->no_mr}",
                ],
                $items,
                $actor
            );

            $mr->update(['status' => MaterialRequest::STATUS_CONVERTED]);
            $this->auditService->log('purchase_order.converted_directly_from_mr', $po, null, ['mr_id' => $mr->id], $po->proyek_id, $actor);

            return $po;
        });
    }

    public function createQuotation(PurchaseRequisition $pr, array $header, array $items, User $actor): SupplierQuotation
    {
        return DB::transaction(function () use ($pr, $header, $items, $actor) {
            $quotation = SupplierQuotation::create([
                'no_quotation'            => $this->numberingService->generateUniqueCode('QUO', 'supplier_quotations', 'no_quotation'),
                'purchase_requisition_id' => $pr->id,
                'supplier_id'             => $header['supplier_id'],
                'tanggal'                 => $header['tanggal'],
                'valid_until'             => $header['valid_until'] ?? null,
                'total_amount'            => 0,
                'is_selected'             => false,
                'notes'                   => $header['notes'] ?? null,
            ]);

            $total = 0;
            foreach ($items as $line) {
                $subtotal = round((float) $line['qty'] * (float) $line['unit_price'], 2);
                $total += $subtotal;

                SupplierQuotationItem::create([
                    'supplier_quotation_id' => $quotation->id,
                    'material_id'           => $line['material_id'],
                    'qty'                   => $line['qty'],
                    'unit_price'            => $line['unit_price'],
                    'subtotal'              => $subtotal,
                ]);
            }

            $quotation->update(['total_amount' => round($total, 2)]);
            $this->auditService->log('quotation.created', $quotation, null, $quotation->toArray(), $pr->proyek_id, $actor);

            return $quotation->load('items.material');
        });
    }

    public function selectQuotation(SupplierQuotation $quotation, User $actor): SupplierQuotation
    {
        return DB::transaction(function () use ($quotation, $actor) {
            SupplierQuotation::where('purchase_requisition_id', $quotation->purchase_requisition_id)
                ->update(['is_selected' => false]);

            $quotation->update(['is_selected' => true]);

            $this->auditService->log('quotation.selected', $quotation, null, ['is_selected' => true], $quotation->purchaseRequisition->proyek_id, $actor);

            return $quotation->fresh();
        });
    }

    public function createPurchaseOrder(array $header, array $items, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($header, $items, $actor) {
            $po = PurchaseOrder::create([
                'no_po'                   => $this->numberingService->generateUniqueCode('PO', 'purchase_orders', 'no_po'),
                'proyek_id'               => $header['proyek_id'],
                'supplier_id'             => $header['supplier_id'],
                'warehouse_id'            => $header['warehouse_id'],
                'purchase_requisition_id' => $header['purchase_requisition_id'] ?? null,
                'supplier_quotation_id'   => $header['supplier_quotation_id'] ?? null,
                'tanggal'                 => $header['tanggal'],
                'expected_date'           => $header['expected_date'] ?? null,
                'status'                  => PurchaseOrder::STATUS_DRAFT,
                'created_by'              => $actor->id,
                'notes'                   => $header['notes'] ?? null,
            ]);

            $subtotalSum = 0;
            foreach ($items as $line) {
                $lineSubtotal = round((float) $line['qty_ordered'] * (float) $line['unit_price'], 2);
                $subtotalSum += $lineSubtotal;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'material_id'       => $line['material_id'],
                    'qty_ordered'       => $line['qty_ordered'],
                    'qty_received'      => 0,
                    'unit_price'        => $line['unit_price'],
                    'subtotal'          => $lineSubtotal,
                ]);
            }

            $taxRate = (float) ($header['tax_percent'] ?? 0);
            $taxAmount = round($subtotalSum * ($taxRate / 100), 2);
            $totalAmount = round($subtotalSum + $taxAmount, 2);

            $po->update([
                'subtotal'     => round($subtotalSum, 2),
                'tax_amount'   => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            if (! empty($header['purchase_requisition_id'])) {
                PurchaseRequisition::whereKey($header['purchase_requisition_id'])
                    ->update(['status' => PurchaseRequisition::STATUS_ORDERED]);
            }

            $this->auditService->log('purchase_order.created', $po, null, $po->toArray(), $po->proyek_id, $actor);

            return $po->load('items.material');
        });
    }

    public function submitPoForApproval(PurchaseOrder $po, User $actor): ApprovalRequest
    {
        if ($po->status !== PurchaseOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Hanya Purchase Order berstatus draft yang dapat diajukan.',
            ]);
        }

        return DB::transaction(function () use ($po, $actor) {
            $po->update(['status' => PurchaseOrder::STATUS_SUBMITTED]);

            $approval = $this->approvalService->submit(
                $po,
                'po_approval',
                $actor,
                (float) $po->total_amount,
                $po->proyek_id,
                "Purchase Order {$po->no_po}"
            );

            $this->auditService->log('purchase_order.submitted', $po, ['status' => 'draft'], ['status' => 'submitted'], $po->proyek_id, $actor);

            return $approval;
        });
    }

    /**
     * Record a partial or full Goods Receipt against an approved PO.
     * Stock is NOT added to usable warehouse inventory until QC Inspection passes (Rule #6).
     */
    public function receiveGoods(PurchaseOrder $po, array $header, array $items, User $actor): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $header, $items, $actor) {
            $lockedPo = PurchaseOrder::with('items')->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (! $lockedPo->isReceivable()) {
                throw ValidationException::withMessages([
                    'status' => "PO {$lockedPo->no_po} berstatus {$lockedPo->status} dan belum siap menerima barang.",
                ]);
            }

            $grn = GoodsReceipt::create([
                'no_grn'            => $this->numberingService->generateUniqueCode('GRN', 'goods_receipts', 'no_grn'),
                'purchase_order_id' => $lockedPo->id,
                'warehouse_id'      => $lockedPo->warehouse_id,
                'tanggal'           => $header['tanggal'],
                'surat_jalan_no'    => $header['surat_jalan_no'] ?? null,
                'status'            => GoodsReceipt::STATUS_PENDING_QC,
                'received_by'       => $actor->id,
                'notes'             => $header['notes'] ?? null,
            ]);

            $hasLines = false;
            foreach ($items as $line) {
                $qtyRaw = (float) ($line['qty_received_raw'] ?? 0);
                if ($qtyRaw <= 0) {
                    continue;
                }

                $poItem = PurchaseOrderItem::where('purchase_order_id', $lockedPo->id)
                    ->whereKey($line['purchase_order_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $pendingPendingQc = (float) GoodsReceiptItem::where('purchase_order_item_id', $poItem->id)
                    ->where('qc_status', 'pending')
                    ->sum('qty_received_raw');

                $maxReceivable = max(0.0, round($poItem->remainingQty() - $pendingPendingQc, 3));

                if ($qtyRaw > $maxReceivable) {
                    throw ValidationException::withMessages([
                        'qty' => "Qty terima {$poItem->material->nama} ({$qtyRaw}) melebihi sisa order PO ({$maxReceivable}).",
                    ]);
                }

                GoodsReceiptItem::create([
                    'goods_receipt_id'       => $grn->id,
                    'purchase_order_item_id' => $poItem->id,
                    'material_id'            => $poItem->material_id,
                    'qty_received_raw'       => $qtyRaw,
                    'qty_accepted'           => 0,
                    'qty_rejected'           => 0,
                    'qc_status'              => 'pending',
                ]);

                $hasLines = true;
            }

            if (! $hasLines) {
                throw ValidationException::withMessages([
                    'items' => 'Minimal harus ada 1 item dengan kuantitas diterima > 0.',
                ]);
            }

            $this->auditService->log('goods_receipt.created', $grn, null, $grn->toArray(), $lockedPo->proyek_id, $actor);

            return $grn->load('items.material');
        });
    }

    /**
     * Post QC Inspection for a GRN:
     * - Accepted qty enters usable warehouse stock & ledger using PO historical unit price (Rules #6, #17)
     * - Rejected qty goes into quarantine ONLY, never usable stock (Rule #6)
     */
    public function postQcInspection(GoodsReceipt $grn, array $header, array $itemResults, User $actor): QcInspection
    {
        return DB::transaction(function () use ($grn, $header, $itemResults, $actor) {
            $lockedGrn = GoodsReceipt::with(['items.purchaseOrderItem', 'purchaseOrder.items'])
                ->whereKey($grn->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedGrn->status !== GoodsReceipt::STATUS_PENDING_QC) {
                throw ValidationException::withMessages([
                    'status' => 'GRN ini sudah selesai diinspeksi QC.',
                ]);
            }

            $po = PurchaseOrder::whereKey($lockedGrn->purchase_order_id)->lockForUpdate()->firstOrFail();

            $totalAcceptedAll = 0.0;
            $totalRejectedAll = 0.0;

            $qc = QcInspection::create([
                'no_qc'            => $this->numberingService->generateUniqueCode('QC', 'qc_inspections', 'no_qc'),
                'goods_receipt_id' => $lockedGrn->id,
                'inspector_id'     => $actor->id,
                'tanggal'          => $header['tanggal'],
                'status'           => 'passed', // Updated below after item checks
                'notes'            => $header['notes'] ?? null,
            ]);

            foreach ($lockedGrn->items as $grnItem) {
                $res = $itemResults[$grnItem->id] ?? null;
                if (! $res) {
                    throw ValidationException::withMessages([
                        'items' => "Hasil QC untuk item {$grnItem->material->nama} wajib diisi.",
                    ]);
                }

                $accepted = round((float) $res['qty_accepted'], 3);
                $rejected = round((float) $res['qty_rejected'], 3);
                $raw = round((float) $grnItem->qty_received_raw, 3);

                if ($accepted < 0 || $rejected < 0 || abs(($accepted + $rejected) - $raw) > 0.001) {
                    throw ValidationException::withMessages([
                        'qty' => "Total diterima + ditolak ({$accepted} + {$rejected}) harus sama dengan qty GRN ({$raw}).",
                    ]);
                }

                $itemStatus = $rejected == 0.0 ? 'passed' : ($accepted == 0.0 ? 'rejected' : 'partial');

                $grnItem->update([
                    'qty_accepted' => $accepted,
                    'qty_rejected' => $rejected,
                    'qc_status'    => $itemStatus,
                ]);

                QcInspectionItem::create([
                    'qc_inspection_id'      => $qc->id,
                    'goods_receipt_item_id' => $grnItem->id,
                    'material_id'           => $grnItem->material_id,
                    'qty_inspected'         => $raw,
                    'qty_accepted'          => $accepted,
                    'qty_rejected'          => $rejected,
                    'finding_notes'         => $res['finding_notes'] ?? null,
                ]);

                $poItem = $grnItem->purchaseOrderItem;

                if ($accepted > 0) {
                    $poItem->increment('qty_received', $accepted);

                    $this->warehouseLedgerService->postInbound(
                        $lockedGrn->warehouse_id,
                        $grnItem->material_id,
                        $accepted,
                        (float) $poItem->unit_price,
                        $po->proyek_id,
                        'inbound',
                        $lockedGrn,
                        $lockedGrn->no_grn,
                        "Penerimaan PO {$po->no_po} (QC {$qc->no_qc})",
                        $actor->id
                    );
                }

                if ($rejected > 0) {
                    // Rejected material MUST NOT enter usable stock (Rule #6)
                    $stock = $this->warehouseLedgerService->lockStockRow($lockedGrn->warehouse_id, $grnItem->material_id);
                    $stock->update([
                        'qty_quarantine' => round((float) $stock->qty_quarantine + $rejected, 3),
                    ]);
                }

                $totalAcceptedAll += $accepted;
                $totalRejectedAll += $rejected;
            }

            $qcStatus = $totalRejectedAll == 0.0 ? 'passed' : ($totalAcceptedAll == 0.0 ? 'rejected' : 'partial');
            $qc->update(['status' => $qcStatus]);

            $lockedGrn->update(['status' => GoodsReceipt::STATUS_COMPLETED]);

            // Update PO status based on remaining ordered qty
            $po->load('items');
            $anyRemaining = $po->items->contains(fn (PurchaseOrderItem $item) => $item->remainingQty() > 0);
            $anyReceived = $po->items->contains(fn (PurchaseOrderItem $item) => (float) $item->qty_received > 0);

            if (! $anyRemaining) {
                $po->update(['status' => PurchaseOrder::STATUS_RECEIVED]);
            } elseif ($anyReceived) {
                $po->update(['status' => PurchaseOrder::STATUS_PARTIAL_RECEIVED]);
            }

            $this->auditService->log('qc_inspection.posted', $qc, null, [
                'grn'      => $lockedGrn->no_grn,
                'status'   => $qcStatus,
                'accepted' => $totalAcceptedAll,
                'rejected' => $totalRejectedAll,
            ], $po->proyek_id, $actor);

            return $qc->load('items.material');
        });
    }
}
