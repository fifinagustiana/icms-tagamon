<?php

namespace App\Http\Controllers\Engineering;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Engineering\Services\EngineeringService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBoqRequest;
use App\Http\Requests\StoreWbsRequest;
use App\Models\Material;
use App\Models\Proyek;
use Illuminate\Http\Request;

class EngineeringController extends Controller
{
    public function __construct(
        private readonly EngineeringService $engineeringService,
        private readonly AccessControlService $accessControlService,
        private readonly AuditService $auditService
    ) {
    }

    public function index(Request $request)
    {
        $query = Proyek::withCount(['wbsItems', 'boqItems', 'budgetVersions', 'tasks'])
            ->latest();

        $this->accessControlService->scopeProyeksQuery($query, $request->user());
        $proyeks = $query->paginate(10)->withQueryString();

        return view('engineering.index', compact('proyeks'));
    }

    public function wbsBoq(Request $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403, 'Anda tidak memiliki akses ke proyek ini.');
        }

        $wbsItems = $proyek->wbsItems()->with('parent')->get();
        $boqItems = $proyek->boqItems()->with(['wbsItem', 'material'])->get();
        $materials = Material::orderBy('nama')->get(['id', 'kode_material', 'nama', 'satuan', 'harga']);
        $totalBoq = (float) $boqItems->sum('subtotal');

        return view('engineering.wbs-boq', compact('proyek', 'wbsItems', 'boqItems', 'materials', 'totalBoq'));
    }

    public function storeWbs(StoreWbsRequest $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $this->engineeringService->createWbs($proyek, $request->validated(), $request->user());

        return redirect()->route('engineering.wbs-boq', $proyek)
            ->with('success', 'Item WBS berhasil ditambahkan.');
    }

    public function destroyWbs(Request $request, WbsItem $wbs)
    {
        if (! $request->user()->canAccessProyek($wbs->proyek_id)) {
            abort(403);
        }

        if ($wbs->boqItems()->exists() || $wbs->rabItems()->exists() || $wbs->children()->exists()) {
            return back()->with('error', 'WBS tidak dapat dihapus karena memiliki sub-WBS, BOQ, atau RAB.');
        }

        $old = $wbs->toArray();
        $proyekId = $wbs->proyek_id;
        $wbs->delete();

        $this->auditService->log('wbs.deleted', null, $old, null, $proyekId, $request->user());

        return redirect()->route('engineering.wbs-boq', $proyekId)
            ->with('success', 'Item WBS berhasil dihapus.');
    }

    public function storeBoq(StoreBoqRequest $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $this->engineeringService->createBoqItem($proyek, $request->validated(), $request->user());

        return redirect()->route('engineering.wbs-boq', $proyek)
            ->with('success', 'Item BOQ berhasil ditambahkan.');
    }

    public function destroyBoq(Request $request, BoqItem $boq)
    {
        if (! $request->user()->canAccessProyek($boq->proyek_id)) {
            abort(403);
        }

        $old = $boq->toArray();
        $proyekId = $boq->proyek_id;
        $boq->delete();

        $this->auditService->log('boq.deleted', null, $old, null, $proyekId, $request->user());

        return redirect()->route('engineering.wbs-boq', $proyekId)
            ->with('success', 'Item BOQ berhasil dihapus.');
    }
}
