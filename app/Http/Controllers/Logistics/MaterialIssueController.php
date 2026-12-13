<?php

namespace App\Http\Controllers\Logistics;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Logistics\Models\MaterialIssue;
use App\Domain\Logistics\Models\StockReservation;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Proyek;
use Illuminate\Http\Request;

class MaterialIssueController extends Controller
{
    public function __construct(
        private readonly WarehouseLedgerService $warehouseLedgerService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $issues = MaterialIssue::with(['warehouse', 'proyek', 'wbsItem', 'items.material'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();
        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();
        $wbsItems = WbsItem::whereIn('proyek_id', $proyeks->pluck('id'))->orderBy('kode_wbs')->get();
        $activeReservations = StockReservation::with(['material', 'proyek'])
            ->whereIn('status', [StockReservation::STATUS_ACTIVE, StockReservation::STATUS_PARTIAL])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->get();

        return view('logistics.issues.index', compact(
            'issues',
            'warehouses',
            'materials',
            'proyeks',
            'wbsItems',
            'activeReservations'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warehouse_id'         => ['required', 'exists:warehouses,id'],
            'proyek_id'            => ['required', 'exists:proyeks,id'],
            'wbs_item_id'          => ['nullable', 'exists:wbs_items,id'],
            'tanggal'              => ['required', 'date'],
            'issued_to'            => ['nullable', 'string', 'max:120'],
            'notes'                => ['nullable', 'string'],
            'material_id'          => ['required', 'exists:materials,id'],
            'stock_reservation_id' => ['nullable', 'exists:stock_reservations,id'],
            'qty'                  => ['required', 'numeric', 'gt:0'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $this->warehouseLedgerService->createAndPostIssue(
            [
                'warehouse_id' => $data['warehouse_id'],
                'proyek_id'    => $data['proyek_id'],
                'wbs_item_id'  => $data['wbs_item_id'] ?? null,
                'tanggal'      => $data['tanggal'],
                'issued_to'    => $data['issued_to'] ?? null,
                'notes'        => $data['notes'] ?? null,
            ],
            [
                [
                    'material_id'          => $data['material_id'],
                    'stock_reservation_id' => $data['stock_reservation_id'] ?? null,
                    'qty'                  => $data['qty'],
                ],
            ],
            $request->user()
        );

        return redirect()->route('logistics.issues.index')
            ->with('success', 'Material Issue berhasil diposting ke ledger gudang.');
    }
}
