<?php

namespace App\Domain\Logistics\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Domain\Logistics\Models\InventoryLedger;
use App\Domain\Logistics\Models\MaterialIssue;
use App\Domain\Logistics\Models\MaterialIssueItem;
use App\Domain\Logistics\Models\MaterialReturn;
use App\Domain\Logistics\Models\MaterialReturnItem;
use App\Domain\Logistics\Models\StockOpname;
use App\Domain\Logistics\Models\StockOpnameItem;
use App\Domain\Logistics\Models\StockReservation;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Models\WarehouseStock;
use App\Models\Material;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseLedgerService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly AuditService $auditService
    ) {
    }

    public function ensureDefaultWarehouse(): Warehouse
    {
        return Warehouse::firstOrCreate(
            ['kode' => 'WH-BDG-01'],
            [
                'nama'      => 'Gudang Pusat Bandung',
                'tipe'      => Warehouse::TYPE_CENTRAL,
                'lokasi'    => 'Bandung, Jawa Barat',
                'pic_name'  => 'Admin Logistik',
                'is_active' => true,
            ]
        );
    }

    public function lockStockRow(int $warehouseId, int $materialId): WarehouseStock
    {
        $stock = WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('material_id', $materialId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            $material = Material::findOrFail($materialId);
            $stock = WarehouseStock::create([
                'warehouse_id'   => $warehouseId,
                'material_id'    => $materialId,
                'qty_on_hand'    => 0,
                'qty_reserved'   => 0,
                'qty_quarantine' => 0,
                'stok_minimum'   => $material->stok_minimum ?? 0,
            ]);

            $stock = WarehouseStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
        }

        return $stock;
    }

    public function syncMaterialAggregateStock(int $materialId): void
    {
        $stocks = WarehouseStock::where('material_id', $materialId)
            ->whereHas('warehouse', fn ($q) => $q->where('is_active', true))
            ->get();

        $totalAvailable = $stocks->sum(fn (WarehouseStock $s) => $s->availableQty());

        Material::whereKey($materialId)->update([
            'stok' => round($totalAvailable, 3),
        ]);
    }

    public function initializeMaterialStock(Material $material, ?int $userId = null): void
    {
        DB::transaction(function () use ($material, $userId) {
            $wh = $this->ensureDefaultWarehouse();
            $stock = $this->lockStockRow($wh->id, $material->id);

            if ((float) $material->stok > 0 && (float) $stock->qty_on_hand <= 0) {
                $qty = (float) $material->stok;
                $stock->update([
                    'qty_on_hand'  => $qty,
                    'stok_minimum' => $material->stok_minimum,
                ]);

                InventoryLedger::create([
                    'warehouse_id'   => $wh->id,
                    'material_id'    => $material->id,
                    'trx_type'       => 'initial_balance',
                    'qty_in'         => $qty,
                    'qty_out'        => 0,
                    'balance_after'  => $qty,
                    'unit_cost'      => $material->harga,
                    'total_cost'     => round($qty * (float) $material->harga, 2),
                    'reference_type' => Material::class,
                    'reference_id'   => $material->id,
                    'no_referensi'   => 'INIT-' . $material->kode_material,
                    'notes'          => 'Saldo awal pendaftaran material',
                    'created_by'     => $userId,
                    'created_at'     => now(),
                ]);
            }
        });
    }

    public function postInbound(
        int $warehouseId,
        int $materialId,
        float $qty,
        float $unitCost,
        ?int $proyekId,
        string $trxType,
        Model $reference,
        string $noReferensi,
        ?string $notes,
        ?int $userId
    ): InventoryLedger {
        $stock = $this->lockStockRow($warehouseId, $materialId);
        $newOnHand = round((float) $stock->qty_on_hand + $qty, 3);
        $stock->update(['qty_on_hand' => $newOnHand]);

        $ledger = InventoryLedger::create([
            'warehouse_id'   => $warehouseId,
            'material_id'    => $materialId,
            'proyek_id'      => $proyekId,
            'trx_type'       => $trxType,
            'qty_in'         => $qty,
            'qty_out'        => 0,
            'balance_after'  => $newOnHand,
            'unit_cost'      => $unitCost,
            'total_cost'     => round($qty * $unitCost, 2),
            'reference_type' => $reference->getMorphClass(),
            'reference_id'   => $reference->getKey(),
            'no_referensi'   => $noReferensi,
            'notes'          => $notes,
            'created_by'     => $userId,
            'created_at'     => now(),
        ]);

        $this->syncMaterialAggregateStock($materialId);

        return $ledger;
    }

    public function postOutbound(
        int $warehouseId,
        int $materialId,
        float $qty,
        float $unitCost,
        ?int $proyekId,
        string $trxType,
        Model $reference,
        string $noReferensi,
        ?string $notes,
        ?int $userId,
        ?StockReservation $reservation = null
    ): InventoryLedger {
        $stock = $this->lockStockRow($warehouseId, $materialId);
        $material = Material::findOrFail($materialId);

        if ($reservation) {
            $lockedRes = StockReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($lockedRes->warehouse_id !== $warehouseId || $lockedRes->material_id !== $materialId) {
                throw ValidationException::withMessages([
                    'stock_reservation_id' => 'Reservasi tidak sesuai dengan gudang/material yang dipilih.',
                ]);
            }

            if ($lockedRes->remainingQty() < $qty) {
                throw ValidationException::withMessages([
                    'qty' => "Sisa qty reservasi tidak mencukupi (tersisa {$lockedRes->remainingQty()}).",
                ]);
            }

            if ((float) $stock->qty_reserved < $qty || (float) $stock->qty_on_hand < $qty) {
                throw ValidationException::withMessages([
                    'qty' => 'Saldo tereservasi di gudang tidak mencukupi.',
                ]);
            }

            $newOnHand = round((float) $stock->qty_on_hand - $qty, 3);
            $newReserved = round((float) $stock->qty_reserved - $qty, 3);
            $stock->update([
                'qty_on_hand'  => $newOnHand,
                'qty_reserved' => $newReserved,
            ]);

            $newUsed = round((float) $lockedRes->qty_used + $qty, 3);
            $lockedRes->update([
                'qty_used' => $newUsed,
                'status'   => $newUsed >= (float) $lockedRes->qty_reserved
                    ? StockReservation::STATUS_FULFILLED
                    : StockReservation::STATUS_PARTIAL,
            ]);
        } else {
            $available = $stock->availableQty();
            if ($available < $qty) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok tidak mencukupi. Sisa stok {$material->nama} saat ini: {$available} {$material->satuan}.",
                ]);
            }

            $newOnHand = round((float) $stock->qty_on_hand - $qty, 3);
            $stock->update(['qty_on_hand' => $newOnHand]);
        }

        $ledger = InventoryLedger::create([
            'warehouse_id'   => $warehouseId,
            'material_id'    => $materialId,
            'proyek_id'      => $proyekId,
            'trx_type'       => $trxType,
            'qty_in'         => 0,
            'qty_out'        => $qty,
            'balance_after'  => $newOnHand,
            'unit_cost'      => $unitCost,
            'total_cost'     => round($qty * $unitCost, 2),
            'reference_type' => $reference->getMorphClass(),
            'reference_id'   => $reference->getKey(),
            'no_referensi'   => $noReferensi,
            'notes'          => $notes,
            'created_by'     => $userId,
            'created_at'     => now(),
        ]);

        $this->syncMaterialAggregateStock($materialId);

        return $ledger;
    }

    public function reserveStock(
        int $warehouseId,
        int $materialId,
        int $proyekId,
        ?int $wbsItemId,
        float $qty,
        ?string $neededDate,
        ?string $notes,
        User $actor
    ): StockReservation {
        return DB::transaction(function () use ($warehouseId, $materialId, $proyekId, $wbsItemId, $qty, $neededDate, $notes, $actor) {
            $stock = $this->lockStockRow($warehouseId, $materialId);
            $material = Material::findOrFail($materialId);
            $available = $stock->availableQty();

            if ($available < $qty) {
                throw ValidationException::withMessages([
                    'qty_reserved' => "Stok tersedia di gudang tidak cukup untuk reservasi. Tersedia: {$available} {$material->satuan}.",
                ]);
            }

            $stock->update([
                'qty_reserved' => round((float) $stock->qty_reserved + $qty, 3),
            ]);

            $noRef = $this->numberingService->generateUniqueCode('RSV', 'stock_reservations', 'no_referensi');
            $reservation = StockReservation::create([
                'no_referensi' => $noRef,
                'warehouse_id' => $warehouseId,
                'material_id'  => $materialId,
                'proyek_id'    => $proyekId,
                'wbs_item_id'  => $wbsItemId,
                'qty_reserved' => $qty,
                'qty_used'     => 0,
                'status'       => StockReservation::STATUS_ACTIVE,
                'needed_date'  => $neededDate,
                'notes'        => $notes,
                'created_by'   => $actor->id,
            ]);

            InventoryLedger::create([
                'warehouse_id'   => $warehouseId,
                'material_id'    => $materialId,
                'proyek_id'      => $proyekId,
                'trx_type'       => 'reserve',
                'qty_in'         => 0,
                'qty_out'        => 0,
                'balance_after'  => $stock->qty_on_hand,
                'unit_cost'      => $material->harga,
                'total_cost'     => 0,
                'reference_type' => $reservation->getMorphClass(),
                'reference_id'   => $reservation->id,
                'no_referensi'   => $noRef,
                'notes'          => "Reservasi {$qty} {$material->satuan}",
                'created_by'     => $actor->id,
                'created_at'     => now(),
            ]);

            $this->syncMaterialAggregateStock($materialId);
            $this->auditService->log('stock.reserved', $reservation, null, $reservation->toArray(), $proyekId, $actor);

            return $reservation;
        });
    }

    public function releaseReservation(StockReservation $reservation, User $actor): StockReservation
    {
        return DB::transaction(function () use ($reservation, $actor) {
            $locked = StockReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [StockReservation::STATUS_ACTIVE, StockReservation::STATUS_PARTIAL], true)) {
                throw ValidationException::withMessages([
                    'status' => "Reservasi sudah berstatus {$locked->status}.",
                ]);
            }

            $remaining = $locked->remainingQty();
            $stock = $this->lockStockRow($locked->warehouse_id, $locked->material_id);

            $stock->update([
                'qty_reserved' => max(0, round((float) $stock->qty_reserved - $remaining, 3)),
            ]);

            $locked->update(['status' => StockReservation::STATUS_RELEASED]);

            InventoryLedger::create([
                'warehouse_id'   => $locked->warehouse_id,
                'material_id'    => $locked->material_id,
                'proyek_id'      => $locked->proyek_id,
                'trx_type'       => 'release_reserve',
                'qty_in'         => 0,
                'qty_out'        => 0,
                'balance_after'  => $stock->qty_on_hand,
                'unit_cost'      => $locked->material->harga ?? 0,
                'total_cost'     => 0,
                'reference_type' => $locked->getMorphClass(),
                'reference_id'   => $locked->id,
                'no_referensi'   => $locked->no_referensi,
                'notes'          => "Pelepasan sisa reservasi {$remaining}",
                'created_by'     => $actor->id,
                'created_at'     => now(),
            ]);

            $this->syncMaterialAggregateStock($locked->material_id);
            $this->auditService->log('stock.reservation_released', $locked, null, ['released_qty' => $remaining], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }

    public function createAndPostIssue(array $header, array $items, User $actor): MaterialIssue
    {
        return DB::transaction(function () use ($header, $items, $actor) {
            $noRef = $this->numberingService->generateUniqueCode('ISS', 'material_issues', 'no_referensi');

            $issue = MaterialIssue::create([
                'no_referensi' => $noRef,
                'warehouse_id' => $header['warehouse_id'],
                'proyek_id'    => $header['proyek_id'],
                'wbs_item_id'  => $header['wbs_item_id'] ?? null,
                'tanggal'      => $header['tanggal'],
                'status'       => 'posted',
                'issued_to'    => $header['issued_to'] ?? null,
                'notes'        => $header['notes'] ?? null,
                'created_by'   => $actor->id,
            ]);

            foreach ($items as $line) {
                $material = Material::findOrFail($line['material_id']);
                $unitCost = (float) $material->harga;
                $qty = (float) $line['qty'];
                $reservation = ! empty($line['stock_reservation_id'])
                    ? StockReservation::findOrFail($line['stock_reservation_id'])
                    : null;

                MaterialIssueItem::create([
                    'material_issue_id'    => $issue->id,
                    'material_id'          => $material->id,
                    'stock_reservation_id' => $reservation?->id,
                    'qty'                  => $qty,
                    'unit_cost'            => $unitCost,
                    'total_cost'           => round($qty * $unitCost, 2),
                ]);

                $this->postOutbound(
                    (int) $header['warehouse_id'],
                    $material->id,
                    $qty,
                    $unitCost,
                    (int) $header['proyek_id'],
                    'issue',
                    $issue,
                    $noRef,
                    $header['notes'] ?? null,
                    $actor->id,
                    $reservation
                );
            }

            $this->auditService->log('material_issue.posted', $issue, null, $issue->toArray(), $issue->proyek_id, $actor);

            return $issue->load('items.material');
        });
    }

    public function createAndPostReturn(array $header, array $items, User $actor): MaterialReturn
    {
        return DB::transaction(function () use ($header, $items, $actor) {
            $noRef = $this->numberingService->generateUniqueCode('RET', 'material_returns', 'no_referensi');

            $returnDoc = MaterialReturn::create([
                'no_referensi' => $noRef,
                'warehouse_id' => $header['warehouse_id'],
                'proyek_id'    => $header['proyek_id'],
                'tanggal'      => $header['tanggal'],
                'status'       => 'posted',
                'returned_by'  => $header['returned_by'] ?? null,
                'notes'        => $header['notes'] ?? null,
                'created_by'   => $actor->id,
            ]);

            foreach ($items as $line) {
                $material = Material::findOrFail($line['material_id']);
                $unitCost = (float) $material->harga;
                $qty = (float) $line['qty'];
                $condition = $line['condition_status'] ?? 'good';

                MaterialReturnItem::create([
                    'material_return_id' => $returnDoc->id,
                    'material_id'        => $material->id,
                    'qty'                => $qty,
                    'condition_status'   => $condition,
                    'unit_cost'          => $unitCost,
                    'total_cost'         => round($qty * $unitCost, 2),
                ]);

                if ($condition === 'good') {
                    $this->postInbound(
                        (int) $header['warehouse_id'],
                        $material->id,
                        $qty,
                        $unitCost,
                        (int) $header['proyek_id'],
                        'return',
                        $returnDoc,
                        $noRef,
                        'Retur material kondisi baik dari proyek',
                        $actor->id
                    );
                } else {
                    // Damaged/rejected returns go to quarantine, never usable on-hand stock (Rule #6)
                    $stock = $this->lockStockRow((int) $header['warehouse_id'], $material->id);
                    $stock->update([
                        'qty_quarantine' => round((float) $stock->qty_quarantine + $qty, 3),
                    ]);
                }
            }

            $this->auditService->log('material_return.posted', $returnDoc, null, $returnDoc->toArray(), $returnDoc->proyek_id, $actor);

            return $returnDoc->load('items.material');
        });
    }

    public function createOpnameDraft(int $warehouseId, string $tanggal, array $counts, ?string $notes, User $actor): StockOpname
    {
        return DB::transaction(function () use ($warehouseId, $tanggal, $counts, $notes, $actor) {
            $noOpname = $this->numberingService->generateUniqueCode('OPN', 'stock_opnames', 'no_opname');

            $opname = StockOpname::create([
                'no_opname'    => $noOpname,
                'warehouse_id' => $warehouseId,
                'tanggal'      => $tanggal,
                'status'       => StockOpname::STATUS_DRAFT,
                'notes'        => $notes,
                'created_by'   => $actor->id,
            ]);

            foreach ($counts as $row) {
                $material = Material::findOrFail($row['material_id']);
                $stock = $this->lockStockRow($warehouseId, $material->id);
                $systemQty = (float) $stock->qty_on_hand;
                $physicalQty = (float) $row['physical_qty'];

                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'material_id'     => $material->id,
                    'system_qty'      => $systemQty,
                    'physical_qty'    => $physicalQty,
                    'variance_qty'    => round($physicalQty - $systemQty, 3),
                    'unit_cost'       => $material->harga,
                    'notes'           => $row['notes'] ?? null,
                ]);
            }

            $this->auditService->log('stock_opname.created', $opname, null, $opname->toArray(), null, $actor);

            return $opname->load('items.material');
        });
    }

    public function postOpname(StockOpname $opname, User $actor): StockOpname
    {
        return DB::transaction(function () use ($opname, $actor) {
            $lockedOpname = StockOpname::with('items.material')->whereKey($opname->id)->lockForUpdate()->firstOrFail();

            if ($lockedOpname->status !== StockOpname::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Stock opname ini sudah diposting.',
                ]);
            }

            foreach ($lockedOpname->items as $item) {
                $stock = $this->lockStockRow($lockedOpname->warehouse_id, $item->material_id);

                if ((float) $item->physical_qty < (float) $stock->qty_reserved) {
                    throw ValidationException::withMessages([
                        'physical_qty' => "Qty fisik {$item->material->nama} ({$item->physical_qty}) lebih kecil dari stok tereservasi ({$stock->qty_reserved}).",
                    ]);
                }

                $currentOnHand = (float) $stock->qty_on_hand;
                $diff = round((float) $item->physical_qty - $currentOnHand, 3);

                if ($diff == 0.0) {
                    continue;
                }

                $newOnHand = (float) $item->physical_qty;
                $stock->update(['qty_on_hand' => $newOnHand]);

                InventoryLedger::create([
                    'warehouse_id'   => $lockedOpname->warehouse_id,
                    'material_id'    => $item->material_id,
                    'trx_type'       => 'opname_adj',
                    'qty_in'         => $diff > 0 ? $diff : 0,
                    'qty_out'        => $diff < 0 ? abs($diff) : 0,
                    'balance_after'  => $newOnHand,
                    'unit_cost'      => $item->unit_cost,
                    'total_cost'     => round(abs($diff) * (float) $item->unit_cost, 2),
                    'reference_type' => $lockedOpname->getMorphClass(),
                    'reference_id'   => $lockedOpname->id,
                    'no_referensi'   => $lockedOpname->no_opname,
                    'notes'          => "Penyesuaian stock opname (sistem: {$currentOnHand}, fisik: {$newOnHand})",
                    'created_by'     => $actor->id,
                    'created_at'     => now(),
                ]);

                $this->syncMaterialAggregateStock($item->material_id);
            }

            $lockedOpname->update([
                'status'    => StockOpname::STATUS_POSTED,
                'posted_by' => $actor->id,
                'posted_at' => now(),
            ]);

            $this->auditService->log('stock_opname.posted', $lockedOpname, ['status' => 'draft'], ['status' => 'posted'], null, $actor);

            return $lockedOpname->fresh('items.material');
        });
    }
}
