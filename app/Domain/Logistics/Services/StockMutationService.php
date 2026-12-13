<?php

namespace App\Domain\Logistics\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Models\Material;
use App\Models\MaterialKeluar;
use App\Models\MaterialMasuk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMutationService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly WarehouseLedgerService $warehouseLedgerService,
        private readonly AuditService $auditService
    ) {
    }

    /**
     * Record an inbound material transaction atomically with pessimistic row locking
     * and historical unit price snapshot.
     */
    public function recordInbound(array $data, ?int $userId = null): MaterialMasuk
    {
        return DB::transaction(function () use ($data, $userId) {
            $material = Material::whereKey($data['material_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $warehouseId = ! empty($data['warehouse_id'])
                ? (int) $data['warehouse_id']
                : $this->warehouseLedgerService->ensureDefaultWarehouse()->id;

            $qty = (float) $data['jumlah'];
            $unitPrice = isset($data['unit_price']) && $data['unit_price'] !== null
                ? (float) $data['unit_price']
                : (float) $material->harga;
            $totalPrice = round($qty * $unitPrice, 2);

            $noRef = $this->numberingService->generateUniqueCode('IN', 'material_masuks');

            $inbound = MaterialMasuk::create([
                'no_referensi' => $noRef,
                'material_id'  => $material->id,
                'supplier_id'  => $data['supplier_id'],
                'proyek_id'    => $data['proyek_id'] ?? null,
                'warehouse_id' => $warehouseId,
                'jumlah'       => $qty,
                'unit_price'   => $unitPrice,
                'total_price'  => $totalPrice,
                'tanggal'      => $data['tanggal'],
                'keterangan'   => $data['keterangan'] ?? null,
                'status'       => MaterialMasuk::STATUS_POSTED,
                'user_id'      => $userId,
            ]);

            $this->warehouseLedgerService->postInbound(
                $warehouseId,
                $material->id,
                $qty,
                $unitPrice,
                $inbound->proyek_id,
                'inbound',
                $inbound,
                $noRef,
                $inbound->keterangan,
                $userId
            );

            return $inbound;
        });
    }

    /**
     * Record an outbound material transaction atomically with pessimistic row locking
     * to prevent concurrent negative stock conditions.
     *
     * @throws ValidationException
     */
    public function recordOutbound(array $data, ?int $userId = null): MaterialKeluar
    {
        return DB::transaction(function () use ($data, $userId) {
            $material = Material::whereKey($data['material_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $warehouseId = ! empty($data['warehouse_id'])
                ? (int) $data['warehouse_id']
                : $this->warehouseLedgerService->ensureDefaultWarehouse()->id;

            $qty = (float) $data['jumlah'];
            $unitPrice = (float) $material->harga;
            $totalPrice = round($qty * $unitPrice, 2);
            $noRef = $this->numberingService->generateUniqueCode('OUT', 'material_keluars');

            $outbound = MaterialKeluar::create([
                'no_referensi' => $noRef,
                'material_id'  => $material->id,
                'proyek_id'    => $data['proyek_id'],
                'warehouse_id' => $warehouseId,
                'jumlah'       => $qty,
                'unit_price'   => $unitPrice,
                'total_price'  => $totalPrice,
                'tanggal'      => $data['tanggal'],
                'keterangan'   => $data['keterangan'] ?? null,
                'status'       => MaterialKeluar::STATUS_POSTED,
                'user_id'      => $userId,
            ]);

            $this->warehouseLedgerService->postOutbound(
                $warehouseId,
                $material->id,
                $qty,
                $unitPrice,
                $outbound->proyek_id,
                'outbound',
                $outbound,
                $noRef,
                $outbound->keterangan,
                $userId
            );

            return $outbound;
        });
    }

    /**
     * Reverse a posted inbound transaction without deleting the original record (Rules #1 & #2).
     */
    public function reverseInbound(MaterialMasuk $inbound, string $reason, User $actor): MaterialMasuk
    {
        return DB::transaction(function () use ($inbound, $reason, $actor) {
            $locked = MaterialMasuk::whereKey($inbound->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === MaterialMasuk::STATUS_REVERSED) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi masuk ini sudah pernah dibatalkan (reversed).',
                ]);
            }

            $warehouseId = $locked->warehouse_id ?? $this->warehouseLedgerService->ensureDefaultWarehouse()->id;

            $this->warehouseLedgerService->postOutbound(
                $warehouseId,
                $locked->material_id,
                (float) $locked->jumlah,
                (float) $locked->unit_price,
                $locked->proyek_id,
                'reversal',
                $locked,
                'REV-' . $locked->no_referensi,
                "Reversal masuk: {$reason}",
                $actor->id
            );

            $locked->update(['status' => MaterialMasuk::STATUS_REVERSED]);

            $this->auditService->log('material_masuk.reversed', $locked, ['status' => 'posted'], [
                'status' => 'reversed',
                'reason' => $reason,
            ], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }

    /**
     * Reverse a posted outbound transaction without deleting the original record (Rules #1 & #2).
     */
    public function reverseOutbound(MaterialKeluar $outbound, string $reason, User $actor): MaterialKeluar
    {
        return DB::transaction(function () use ($outbound, $reason, $actor) {
            $locked = MaterialKeluar::whereKey($outbound->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === MaterialKeluar::STATUS_REVERSED) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi keluar ini sudah pernah dibatalkan (reversed).',
                ]);
            }

            $warehouseId = $locked->warehouse_id ?? $this->warehouseLedgerService->ensureDefaultWarehouse()->id;

            $this->warehouseLedgerService->postInbound(
                $warehouseId,
                $locked->material_id,
                (float) $locked->jumlah,
                (float) $locked->unit_price,
                $locked->proyek_id,
                'reversal',
                $locked,
                'REV-' . $locked->no_referensi,
                "Reversal keluar: {$reason}",
                $actor->id
            );

            $locked->update(['status' => MaterialKeluar::STATUS_REVERSED]);

            $this->auditService->log('material_keluar.reversed', $locked, ['status' => 'posted'], [
                'status' => 'reversed',
                'reason' => $reason,
            ], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }
}
