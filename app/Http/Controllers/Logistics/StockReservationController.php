<?php

namespace App\Http\Controllers\Logistics;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Logistics\Models\StockReservation;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Proyek;
use Illuminate\Http\Request;

class StockReservationController extends Controller
{
    public function __construct(
        private readonly WarehouseLedgerService $warehouseLedgerService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $reservations = StockReservation::with(['warehouse', 'material', 'proyek', 'wbsItem', 'creator'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();
        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();
        $wbsItems = WbsItem::whereIn('proyek_id', $proyeks->pluck('id'))->orderBy('kode_wbs')->get();

        return view('logistics.reservations.index', compact('reservations', 'warehouses', 'materials', 'proyeks', 'wbsItems'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'material_id'  => ['required', 'exists:materials,id'],
            'proyek_id'    => ['required', 'exists:proyeks,id'],
            'wbs_item_id'  => ['nullable', 'exists:wbs_items,id'],
            'qty_reserved' => ['required', 'numeric', 'gt:0'],
            'needed_date'  => ['nullable', 'date'],
            'notes'        => ['nullable', 'string'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403, 'Anda tidak memiliki akses ke proyek ini.');
        }

        $this->warehouseLedgerService->reserveStock(
            (int) $data['warehouse_id'],
            (int) $data['material_id'],
            (int) $data['proyek_id'],
            ! empty($data['wbs_item_id']) ? (int) $data['wbs_item_id'] : null,
            (float) $data['qty_reserved'],
            $data['needed_date'] ?? null,
            $data['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('logistics.reservations.index')
            ->with('success', 'Reservasi stok material berhasil dibuat.');
    }

    public function release(Request $request, StockReservation $reservation)
    {
        if (! $request->user()->canAccessProyek($reservation->proyek_id)) {
            abort(403);
        }

        $this->warehouseLedgerService->releaseReservation($reservation, $request->user());

        return redirect()->route('logistics.reservations.index')
            ->with('success', "Sisa reservasi {$reservation->no_referensi} berhasil dilepas ke stok tersedia.");
    }
}
