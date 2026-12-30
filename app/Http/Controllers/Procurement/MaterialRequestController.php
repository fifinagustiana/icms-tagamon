<?php

namespace App\Http\Controllers\Procurement;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Procurement\Models\MaterialRequest;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Models\SupplierQuotation;
use App\Domain\Procurement\Services\ProcurementService;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use Illuminate\Http\Request;

class MaterialRequestController extends Controller
{
    public function __construct(
        private readonly ProcurementService $procurementService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $materialRequests = MaterialRequest::with(['proyek', 'warehouse', 'wbsItem', 'requester', 'items.material'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest()
            ->paginate(10, ['*'], 'mr_page')
            ->withQueryString();

        $purchaseRequisitions = PurchaseRequisition::with(['proyek', 'materialRequest', 'items.material', 'quotations.supplier'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest()
            ->paginate(10, ['*'], 'pr_page')
            ->withQueryString();

        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();
        $suppliers = Supplier::orderBy('nama')->get();
        $wbsItems = WbsItem::whereIn('proyek_id', $proyeks->pluck('id'))->orderBy('kode_wbs')->get();

        return view('procurement.mr-pr', compact(
            'materialRequests',
            'purchaseRequisitions',
            'proyeks',
            'warehouses',
            'materials',
            'suppliers',
            'wbsItems'
        ));
    }

    public function storeMr(Request $request)
    {
        $data = $request->validate([
            'proyek_id'     => ['required', 'exists:proyeks,id'],
            'warehouse_id'  => ['required', 'exists:warehouses,id'],
            'wbs_item_id'   => ['nullable', 'exists:wbs_items,id'],
            'needed_date'   => ['nullable', 'date'],
            'notes'         => ['nullable', 'string'],
            'material_id'   => ['required', 'exists:materials,id'],
            'qty_requested' => ['required', 'numeric', 'gt:0'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $mr = $this->procurementService->createMaterialRequest(
            [
                'proyek_id'    => $data['proyek_id'],
                'warehouse_id' => $data['warehouse_id'],
                'wbs_item_id'  => $data['wbs_item_id'] ?? null,
                'needed_date'  => $data['needed_date'] ?? null,
                'notes'        => $data['notes'] ?? null,
            ],
            [
                [
                    'material_id'   => $data['material_id'],
                    'qty_requested' => $data['qty_requested'],
                ],
            ],
            $request->user()
        );

        return redirect()->route('procurement.mr.index')
            ->with('success', "Material Request {$mr->no_mr} berhasil dibuat (Draft).");
    }

    public function submitMr(Request $request, MaterialRequest $mr)
    {
        if (! $request->user()->canAccessProyek($mr->proyek_id)) {
            abort(403);
        }

        $approval = $this->procurementService->submitMaterialRequest($mr, $request->user());

        return redirect()->route('procurement.mr.index')
            ->with('success', "MR {$mr->no_mr} diajukan ke Pusat Persetujuan (#{$approval->id}).");
    }

    public function convertMrToPr(Request $request, MaterialRequest $mr)
    {
        if (! $request->user()->canAccessProyek($mr->proyek_id)) {
            abort(403);
        }

        $pr = $this->procurementService->convertMrToPr($mr, $request->user());

        return redirect()->route('procurement.mr.index')
            ->with('success', "MR {$mr->no_mr} dikonversi menjadi Purchase Requisition {$pr->no_pr}.");
    }

    public function convertMrToPo(Request $request, MaterialRequest $mr)
    {
        if (! $request->user()->canAccessProyek($mr->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $po = $this->procurementService->convertMrToPoDirect(
            $mr,
            (int) $data['supplier_id'],
            $request->user(),
            (float) ($data['tax_percent'] ?? 11)
        );

        return redirect()->route('procurement.po.show', $po)
            ->with('success', "PO {$po->no_po} berhasil dibuat langsung dari {$mr->no_mr}.");
    }

    public function storeQuotation(Request $request, PurchaseRequisition $pr)
    {
        if (! $request->user()->canAccessProyek($pr->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'tanggal'     => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'material_id' => ['required', 'exists:materials,id'],
            'qty'         => ['required', 'numeric', 'gt:0'],
            'unit_price'  => ['required', 'numeric', 'min:0'],
            'notes'       => ['nullable', 'string'],
        ]);

        $quotation = $this->procurementService->createQuotation(
            $pr,
            [
                'supplier_id' => $data['supplier_id'],
                'tanggal'     => $data['tanggal'],
                'valid_until' => $data['valid_until'] ?? null,
                'notes'       => $data['notes'] ?? null,
            ],
            [
                [
                    'material_id' => $data['material_id'],
                    'qty'         => $data['qty'],
                    'unit_price'  => $data['unit_price'],
                ],
            ],
            $request->user()
        );

        return redirect()->route('procurement.mr.index')
            ->with('success', "Quotation {$quotation->no_quotation} berhasil ditambahkan ke {$pr->no_pr}.");
    }

    public function selectQuotation(Request $request, SupplierQuotation $quotation)
    {
        if (! $request->user()->canAccessProyek($quotation->purchaseRequisition->proyek_id)) {
            abort(403);
        }

        $this->procurementService->selectQuotation($quotation, $request->user());

        return redirect()->route('procurement.mr.index')
            ->with('success', "Quotation {$quotation->no_quotation} dipilih untuk PO.");
    }
}
