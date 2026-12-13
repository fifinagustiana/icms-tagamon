<?php

namespace App\Http\Controllers;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\StockMutationService;
use App\Http\Requests\StoreMaterialMasukRequest;
use App\Models\Material;
use App\Models\MaterialMasuk;
use App\Models\Proyek;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MaterialMasukController extends Controller
{
    public function __construct(
        private readonly StockMutationService $stockMutationService,
        private readonly AccessControlService $accessControlService,
        private readonly AuditService $auditService
    ) {
    }
    public function index(Request $request)
    {
        Gate::authorize('viewAny', MaterialMasuk::class);

        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $items = MaterialMasuk::with(['material', 'supplier', 'proyek', 'warehouse'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->when($request->q, fn ($q) => $q->where('no_referensi', 'like', "%{$request->q}%"))
            ->when($request->material_id, fn ($q) => $q->where('material_id', $request->material_id))
            ->when($request->tanggal_dari, fn ($q) => $q->whereDate('tanggal', '>=', $request->tanggal_dari))
            ->when($request->tanggal_sampai, fn ($q) => $q->whereDate('tanggal', '<=', $request->tanggal_sampai))
            ->latest('tanggal')
            ->paginate(10)
            ->withQueryString();

        return view('material-masuk.index', compact('items'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', MaterialMasuk::class);

        $materials = Material::orderBy('nama')->get();
        $suppliers = Supplier::orderBy('nama')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $proyekQuery = Proyek::orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        return view('material-masuk.create', compact('materials', 'suppliers', 'proyeks', 'warehouses'));
    }

    public function store(StoreMaterialMasukRequest $request)
    {
        Gate::authorize('create', MaterialMasuk::class);

        $validated = $request->validated();
        if (! empty($validated['proyek_id']) && ! $request->user()->canAccessProyek((int) $validated['proyek_id'])) {
            abort(403, 'Anda tidak memiliki akses untuk mencatat transaksi ke proyek ini.');
        }

        $inbound = $this->stockMutationService->recordInbound(
            $validated,
            $request->user()?->id
        );

        $this->auditService->log(
            'material_masuk.created',
            $inbound,
            null,
            $inbound->toArray(),
            $inbound->proyek_id,
            $request->user()
        );

        return redirect()->route('material-masuk.index')
            ->with('success', 'Material masuk berhasil dicatat dan stok telah diperbarui.');
    }

    public function show(MaterialMasuk $material_masuk)
    {
        Gate::authorize('view', $material_masuk);

        $material_masuk->load(['material', 'supplier', 'proyek', 'user']);

        return view('material-masuk.show', ['item' => $material_masuk]);
    }

    public function edit(MaterialMasuk $material_masuk)
    {
        Gate::authorize('update', $material_masuk);

        $materials = Material::orderBy('nama')->get();
        $suppliers = Supplier::orderBy('nama')->get();
        $proyeks   = Proyek::orderBy('nama')->get();

        return view('material-masuk.edit', ['item' => $material_masuk] + compact('materials', 'suppliers', 'proyeks'));
    }

    public function update(Request $request, MaterialMasuk $material_masuk)
    {
        Gate::authorize('update', $material_masuk);

        return redirect()->route('material-masuk.index');
    }

    public function destroy(MaterialMasuk $material_masuk)
    {
        Gate::authorize('delete', $material_masuk);

        return redirect()->route('material-masuk.index');
    }

    public function reverse(Request $request, MaterialMasuk $material_masuk)
    {
        if (! $request->user()->hasPermission('logistics.reverse')) {
            abort(403, 'Anda tidak memiliki izin membatalkan/reversal transaksi.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->stockMutationService->reverseInbound($material_masuk, $data['reason'], $request->user());

        return redirect()->route('material-masuk.show', $material_masuk)
            ->with('success', "Transaksi {$material_masuk->no_referensi} berhasil di-reverse.");
    }
}
