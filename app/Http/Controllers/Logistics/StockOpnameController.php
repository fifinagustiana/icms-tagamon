<?php

namespace App\Http\Controllers\Logistics;

use App\Domain\Logistics\Models\StockOpname;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;

class StockOpnameController extends Controller
{
    public function __construct(
        private readonly WarehouseLedgerService $warehouseLedgerService
    ) {
    }

    public function index()
    {
        $opnames = StockOpname::with(['warehouse', 'creator', 'poster'])
            ->withCount('items')
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12);

        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();

        return view('logistics.opnames.index', compact('opnames', 'warehouses', 'materials'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'tanggal'      => ['required', 'date'],
            'material_id'  => ['required', 'exists:materials,id'],
            'physical_qty' => ['required', 'numeric', 'min:0'],
            'notes'        => ['nullable', 'string'],
        ]);

        $opname = $this->warehouseLedgerService->createOpnameDraft(
            (int) $data['warehouse_id'],
            $data['tanggal'],
            [
                [
                    'material_id'  => $data['material_id'],
                    'physical_qty' => $data['physical_qty'],
                    'notes'        => $data['notes'] ?? null,
                ],
            ],
            $data['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('logistics.opnames.show', $opname)
            ->with('success', "Draft Stock Opname {$opname->no_opname} berhasil dibuat.");
    }

    public function show(StockOpname $opname)
    {
        $opname->load(['warehouse', 'items.material', 'creator', 'poster']);

        return view('logistics.opnames.show', compact('opname'));
    }

    public function post(Request $request, StockOpname $opname)
    {
        $this->warehouseLedgerService->postOpname($opname, $request->user());

        return redirect()->route('logistics.opnames.show', $opname)
            ->with('success', "Stock Opname {$opname->no_opname} berhasil diposting dan saldo gudang disesuaikan.");
    }
}
