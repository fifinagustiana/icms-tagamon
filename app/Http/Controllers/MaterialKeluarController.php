<?php

namespace App\Http\Controllers;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\StockMutationService;
use App\Http\Requests\StoreMaterialKeluarRequest;
use App\Models\Material;
use App\Models\MaterialKeluar;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MaterialKeluarController extends Controller
{
    public function __construct(
        private readonly StockMutationService $stockMutationService,
        private readonly AccessControlService $accessControlService,
        private readonly AuditService $auditService
    ) {
    }
    public function index(Request $request)
    {
        Gate::authorize('viewAny', MaterialKeluar::class);

        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $items = MaterialKeluar::with(['material', 'proyek', 'warehouse'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->when($request->q, fn ($q) => $q->where('no_referensi', 'like', "%{$request->q}%"))
            ->when($request->material_id, fn ($q) => $q->where('material_id', $request->material_id))
            ->when($request->proyek_id, fn ($q) => $q->where('proyek_id', $request->proyek_id))
            ->when($request->tanggal_dari, fn ($q) => $q->whereDate('tanggal', '>=', $request->tanggal_dari))
            ->when($request->tanggal_sampai, fn ($q) => $q->whereDate('tanggal', '<=', $request->tanggal_sampai))
            ->latest('tanggal')
            ->paginate(10)
            ->withQueryString();

        return view('material-keluar.index', compact('items'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', MaterialKeluar::class);

        $materials = Material::orderBy('nama')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        return view('material-keluar.create', compact('materials', 'proyeks', 'warehouses'));
    }

    public function store(StoreMaterialKeluarRequest $request)
    {
        Gate::authorize('create', MaterialKeluar::class);

        $validated = $request->validated();
        if (! $request->user()->canAccessProyek((int) $validated['proyek_id'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengeluarkan material ke proyek ini.');
        }

        $outbound = $this->stockMutationService->recordOutbound(
            $validated,
            $request->user()?->id
        );

        $this->auditService->log(
            'material_keluar.created',
            $outbound,
            null,
            $outbound->toArray(),
            $outbound->proyek_id,
            $request->user()
        );

        return redirect()->route('material-keluar.index')
            ->with('success', 'Material keluar berhasil dicatat dan stok telah diperbarui.');
    }

    public function show(MaterialKeluar $material_keluar)
    {
        Gate::authorize('view', $material_keluar);

        $material_keluar->load(['material', 'proyek', 'user']);

        return view('material-keluar.show', ['item' => $material_keluar]);
    }

    public function edit(MaterialKeluar $material_keluar)
    {
        Gate::authorize('update', $material_keluar);

        $materials = Material::orderBy('nama')->get();
        $proyeks   = Proyek::orderBy('nama')->get();

        return view('material-keluar.edit', ['item' => $material_keluar] + compact('materials', 'proyeks'));
    }

    public function update(Request $request, MaterialKeluar $material_keluar)
    {
        Gate::authorize('update', $material_keluar);

        return redirect()->route('material-keluar.index');
    }

    public function destroy(MaterialKeluar $material_keluar)
    {
        Gate::authorize('delete', $material_keluar);

        return redirect()->route('material-keluar.index');
    }

    public function reverse(Request $request, MaterialKeluar $material_keluar)
    {
        if (! $request->user()->hasPermission('logistics.reverse')) {
            abort(403, 'Anda tidak memiliki izin membatalkan/reversal transaksi.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->stockMutationService->reverseOutbound($material_keluar, $data['reason'], $request->user());

        return redirect()->route('material-keluar.show', $material_keluar)
            ->with('success', "Transaksi {$material_keluar->no_referensi} berhasil di-reverse dan stok dikembalikan.");
    }
}
