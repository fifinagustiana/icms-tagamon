<?php

namespace App\Http\Controllers\Logistics;

use App\Domain\Core\Services\AuditService;
use App\Domain\Logistics\Models\Warehouse;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function index()
    {
        $warehouses = Warehouse::with(['proyek'])
            ->withCount('stocks')
            ->orderBy('tipe')
            ->orderBy('nama')
            ->get();

        $proyeks = Proyek::where('status', 'aktif')->orderBy('nama')->get();

        return view('logistics.warehouses.index', compact('warehouses', 'proyeks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'      => ['required', 'string', 'max:40', 'unique:warehouses,kode'],
            'nama'      => ['required', 'string', 'max:150'],
            'tipe'      => ['required', 'in:central,site'],
            'proyek_id' => ['nullable', 'exists:proyeks,id'],
            'lokasi'    => ['nullable', 'string', 'max:255'],
            'pic_name'  => ['nullable', 'string', 'max:120'],
        ]);

        $wh = Warehouse::create($data + ['is_active' => true]);
        $this->auditService->log('warehouse.created', $wh, null, $wh->toArray(), $wh->proyek_id, $request->user());

        return redirect()->route('logistics.warehouses.index')
            ->with('success', "Gudang {$wh->nama} berhasil ditambahkan.");
    }

    public function show(Warehouse $warehouse)
    {
        $warehouse->load(['proyek', 'stocks.material.kategori']);

        return view('logistics.warehouses.show', compact('warehouse'));
    }
}
