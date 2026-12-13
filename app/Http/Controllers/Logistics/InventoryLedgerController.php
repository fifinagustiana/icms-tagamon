<?php

namespace App\Http\Controllers\Logistics;

use App\Domain\Logistics\Models\InventoryLedger;
use App\Domain\Logistics\Models\Warehouse;
use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;

class InventoryLedgerController extends Controller
{
    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $ledgers = InventoryLedger::with(['warehouse', 'material', 'proyek', 'creator'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->material_id, fn ($q) => $q->where('material_id', $request->material_id))
            ->when($request->trx_type, fn ($q) => $q->where('trx_type', $request->trx_type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $warehouses = Warehouse::orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();

        return view('logistics.ledger.index', compact('ledgers', 'warehouses', 'materials'));
    }
}
