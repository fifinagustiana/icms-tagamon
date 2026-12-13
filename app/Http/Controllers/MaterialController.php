<?php

namespace App\Http\Controllers;

use App\Domain\Core\Services\AuditService;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Models\KategoriMaterial;
use App\Models\Material;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly WarehouseLedgerService $warehouseLedgerService
    ) {
    }
    public function index(Request $request)
    {
        $materials = Material::with('kategori')
            ->when($request->q, function ($q) use ($request) {
                $q->where('nama', 'like', "%{$request->q}%")
                  ->orWhere('kode_material', 'like', "%{$request->q}%");
            })
            ->when($request->kategori_id, fn ($q) => $q->where('kategori_material_id', $request->kategori_id))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $kategoris = KategoriMaterial::orderBy('nama')->get();

        return view('data-material.index', compact('materials', 'kategoris'));
    }

    public function create()
    {
        $kategoris = KategoriMaterial::orderBy('nama')->get();

        return view('data-material.create', compact('kategoris'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_material'         => ['required', 'string', 'max:50', 'unique:materials,kode_material'],
            'nama'                  => ['required', 'string', 'max:150'],
            'kategori_material_id'  => ['required', 'exists:kategori_materials,id'],
            'satuan'                => ['required', 'string', 'max:30'],
            'stok'                  => ['required', 'numeric', 'min:0'],
            'stok_minimum'          => ['required', 'numeric', 'min:0'],
            'harga'                 => ['required', 'numeric', 'min:0'],
            'deskripsi'             => ['nullable', 'string'],
        ]);

        $material = Material::create($data);
        $this->warehouseLedgerService->initializeMaterialStock($material, $request->user()?->id);

        $this->auditService->log('material.created', $material, null, $material->toArray(), null, $request->user());

        return redirect()->route('data-material.index')
            ->with('success', 'Material berhasil ditambahkan.');
    }

    public function show(Material $data_material)
    {
        $data_material->load(['kategori', 'warehouseStocks.warehouse']);

        return view('data-material.show', ['material' => $data_material]);
    }

    public function edit(Material $data_material)
    {
        $kategoris = KategoriMaterial::orderBy('nama')->get();

        return view('data-material.edit', ['material' => $data_material, 'kategoris' => $kategoris]);
    }

    public function update(Request $request, Material $data_material)
    {
        $data = $request->validate([
            'kode_material'         => ['required', 'string', 'max:50', 'unique:materials,kode_material,' . $data_material->id],
            'nama'                  => ['required', 'string', 'max:150'],
            'kategori_material_id'  => ['required', 'exists:kategori_materials,id'],
            'satuan'                => ['required', 'string', 'max:30'],
            'stok_minimum'          => ['required', 'numeric', 'min:0'],
            'harga'                 => ['required', 'numeric', 'min:0'],
            'deskripsi'             => ['nullable', 'string'],
        ]);

        $old = $data_material->only(['kode_material', 'nama', 'kategori_material_id', 'satuan', 'stok_minimum', 'harga', 'deskripsi']);

        // Stok aktual sengaja tidak diedit langsung di sini — perubahan stok
        // harus lewat modul Material Masuk / Material Keluar agar riwayat tetap konsisten.
        $data_material->update($data);

        $this->auditService->log('material.updated', $data_material, $old, $data, null, $request->user());

        return redirect()->route('data-material.index')
            ->with('success', 'Material berhasil diperbarui.');
    }

    public function destroy(Request $request, Material $data_material)
    {
        if ($data_material->materialMasuks()->exists() || $data_material->materialKeluars()->exists()) {
            return back()->with('error', 'Material tidak bisa dihapus karena sudah memiliki riwayat transaksi.');
        }

        $old = $data_material->toArray();
        $data_material->delete();

        $this->auditService->log('material.deleted', null, $old, null, null, $request->user());

        return redirect()->route('data-material.index')
            ->with('success', 'Material berhasil dihapus.');
    }
}
