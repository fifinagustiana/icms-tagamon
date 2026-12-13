<?php

namespace App\Http\Controllers\Logistics;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Logistics\Models\MaterialReturn;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Proyek;
use Illuminate\Http\Request;

class MaterialReturnController extends Controller
{
    public function __construct(
        private readonly WarehouseLedgerService $warehouseLedgerService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $returns = MaterialReturn::with(['warehouse', 'proyek', 'items.material'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();
        $proyekQuery = Proyek::orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        return view('logistics.returns.index', compact('returns', 'warehouses', 'materials', 'proyeks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warehouse_id'     => ['required', 'exists:warehouses,id'],
            'proyek_id'        => ['required', 'exists:proyeks,id'],
            'tanggal'          => ['required', 'date'],
            'returned_by'      => ['nullable', 'string', 'max:120'],
            'notes'            => ['nullable', 'string'],
            'material_id'      => ['required', 'exists:materials,id'],
            'qty'              => ['required', 'numeric', 'gt:0'],
            'condition_status' => ['required', 'in:good,damaged'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $this->warehouseLedgerService->createAndPostReturn(
            [
                'warehouse_id' => $data['warehouse_id'],
                'proyek_id'    => $data['proyek_id'],
                'tanggal'      => $data['tanggal'],
                'returned_by'  => $data['returned_by'] ?? null,
                'notes'        => $data['notes'] ?? null,
            ],
            [
                [
                    'material_id'      => $data['material_id'],
                    'qty'              => $data['qty'],
                    'condition_status' => $data['condition_status'],
                ],
            ],
            $request->user()
        );

        return redirect()->route('logistics.returns.index')
            ->with('success', 'Material Return berhasil dicatat.');
    }
}
