<?php

namespace App\Http\Controllers\Procurement;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Models\SupplierQuotation;
use App\Domain\Procurement\Services\ProcurementService;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly ProcurementService $procurementService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $purchaseOrders = PurchaseOrder::with(['proyek', 'supplier', 'warehouse', 'creator'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $suppliers = Supplier::orderBy('nama')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('nama')->get();
        $materials = Material::orderBy('nama')->get();
        $openPrs = PurchaseRequisition::with(['items.material', 'quotations' => fn ($q) => $q->where('is_selected', true)])
            ->where('status', PurchaseRequisition::STATUS_APPROVED)
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->get();

        return view('procurement.po-index', compact(
            'purchaseOrders',
            'proyeks',
            'suppliers',
            'warehouses',
            'materials',
            'openPrs'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'proyek_id'               => ['required', 'exists:proyeks,id'],
            'supplier_id'             => ['required', 'exists:suppliers,id'],
            'warehouse_id'            => ['required', 'exists:warehouses,id'],
            'purchase_requisition_id' => ['nullable', 'exists:purchase_requisitions,id'],
            'supplier_quotation_id'   => ['nullable', 'exists:supplier_quotations,id'],
            'tanggal'                 => ['required', 'date'],
            'expected_date'           => ['nullable', 'date'],
            'tax_percent'             => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes'                   => ['nullable', 'string'],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.material_id'     => ['required', 'exists:materials,id'],
            'items.*.qty_ordered'     => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price'      => ['required', 'numeric', 'min:0'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $po = $this->procurementService->createPurchaseOrder($data, $data['items'], $request->user());

        return redirect()->route('procurement.po.show', $po)
            ->with('success', "Purchase Order {$po->no_po} berhasil dibuat (Draft).");
    }

    public function createFromQuotation(Request $request, SupplierQuotation $quotation)
    {
        $pr = $quotation->purchaseRequisition;
        if (! $request->user()->canAccessProyek($pr->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'tax_percent'  => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $items = $quotation->items->map(fn ($it) => [
            'material_id' => $it->material_id,
            'qty_ordered' => $it->qty,
            'unit_price'  => $it->unit_price,
        ])->all();

        $po = $this->procurementService->createPurchaseOrder(
            [
                'proyek_id'               => $pr->proyek_id,
                'supplier_id'             => $quotation->supplier_id,
                'warehouse_id'            => $data['warehouse_id'],
                'purchase_requisition_id' => $pr->id,
                'supplier_quotation_id'   => $quotation->id,
                'tanggal'                 => now()->toDateString(),
                'tax_percent'             => $data['tax_percent'] ?? 11,
                'notes'                   => "Dibuat dari Quotation {$quotation->no_quotation}",
            ],
            $items,
            $request->user()
        );

        return redirect()->route('procurement.po.show', $po)
            ->with('success', "PO {$po->no_po} berhasil dibuat dari quotation {$quotation->no_quotation}.");
    }

    public function show(Request $request, PurchaseOrder $po)
    {
        if (! $request->user()->canAccessProyek($po->proyek_id)) {
            abort(403);
        }

        $po->load([
            'proyek',
            'supplier',
            'warehouse',
            'items.material',
            'goodsReceipts.qcInspection',
            'creator',
            'approver',
        ]);

        return view('procurement.po-show', compact('po'));
    }

    public function submit(Request $request, PurchaseOrder $po)
    {
        if (! $request->user()->canAccessProyek($po->proyek_id)) {
            abort(403);
        }

        $approval = $this->procurementService->submitPoForApproval($po, $request->user());

        return redirect()->route('procurement.po.show', $po)
            ->with('success', "PO {$po->no_po} diajukan ke Pusat Persetujuan (#{$approval->id}).");
    }
}
