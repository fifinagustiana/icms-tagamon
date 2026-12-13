<?php

namespace App\Http\Controllers\Equipment;

use App\Domain\Core\Services\AuditService;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function index(Request $request)
    {
        $equipments = Equipment::with('category')
            ->when($request->q, function ($q) use ($request) {
                $q->where('nama', 'like', "%{$request->q}%")
                    ->orWhere('kode_alat', 'like', "%{$request->q}%");
            })
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderBy('kode_alat')
            ->paginate(12)
            ->withQueryString();

        $categories = EquipmentCategory::orderBy('nama')->get();

        return view('equipment.index', compact('equipments', 'categories'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'nama'      => ['required', 'string', 'max:120', 'unique:equipment_categories,nama'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $cat = EquipmentCategory::create($data);
        $this->auditService->log('equipment_category.created', $cat, null, $cat->toArray(), null, $request->user());

        return redirect()->route('equipment.index')
            ->with('success', "Kategori alat {$cat->nama} berhasil ditambahkan.");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_alat'             => ['required', 'string', 'max:50', 'unique:equipments,kode_alat'],
            'nama'                  => ['required', 'string', 'max:160'],
            'equipment_category_id' => ['required', 'exists:equipment_categories,id'],
            'merk'                  => ['nullable', 'string', 'max:80'],
            'model'                 => ['nullable', 'string', 'max:80'],
            'tahun_buat'            => ['nullable', 'integer', 'min:1980', 'max:2100'],
            'no_polisi_serial'      => ['nullable', 'string', 'max:80'],
            'ownership_type'        => ['required', 'in:owned,vendor_rented'],
            'hourly_rate'           => ['required', 'numeric', 'min:0'],
            'daily_rate'            => ['required', 'numeric', 'min:0'],
            'hour_meter_current'    => ['required', 'numeric', 'min:0'],
        ]);

        $equipment = Equipment::create($data + ['status' => Equipment::STATUS_AVAILABLE]);
        $this->auditService->log('equipment.created', $equipment, null, $equipment->toArray(), null, $request->user());

        return redirect()->route('equipment.index')
            ->with('success', "Unit alat berat {$equipment->kode_alat} berhasil ditambahkan.");
    }
}
