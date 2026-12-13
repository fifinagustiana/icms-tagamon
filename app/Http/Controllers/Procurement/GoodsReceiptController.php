<?php

namespace App\Http\Controllers\Procurement;

use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Services\ProcurementService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GoodsReceiptController extends Controller
{
    public function __construct(
        private readonly ProcurementService $procurementService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $grns = GoodsReceipt::with(['purchaseOrder.proyek', 'purchaseOrder.supplier', 'warehouse', 'qcInspection'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->whereHas('purchaseOrder', fn ($po) => $po->whereIn('proyek_id', $accessibleProyekIds));
            })
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12);

        return view('procurement.grn-index', compact('grns'));
    }

    public function store(Request $request, PurchaseOrder $po)
    {
        if (! $request->user()->canAccessProyek($po->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'tanggal'                  => ['required', 'date'],
            'surat_jalan_no'           => ['nullable', 'string', 'max:100'],
            'notes'                    => ['nullable', 'string'],
            'items'                    => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'exists:purchase_order_items,id'],
            'items.*.qty_received_raw' => ['required', 'numeric', 'min:0'],
        ]);

        $grn = $this->procurementService->receiveGoods($po, $data, $data['items'], $request->user());

        return redirect()->route('procurement.grn.show', $grn)
            ->with('success', "GRN {$grn->no_grn} berhasil dicatat (Menunggu Inspeksi QC sebelum masuk stok usable).");
    }

    public function show(Request $request, GoodsReceipt $grn)
    {
        $grn->load(['purchaseOrder.proyek', 'purchaseOrder.supplier', 'warehouse', 'items.material', 'items.purchaseOrderItem', 'qcInspection.items.material', 'receiver']);

        if (! $request->user()->canAccessProyek($grn->purchaseOrder->proyek_id)) {
            abort(403);
        }

        return view('procurement.grn-show', compact('grn'));
    }

    public function postQc(Request $request, GoodsReceipt $grn)
    {
        $grn->load('purchaseOrder');
        if (! $request->user()->canAccessProyek($grn->purchaseOrder->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'tanggal'             => ['required', 'date'],
            'notes'               => ['nullable', 'string'],
            'results'             => ['required', 'array'],
            'results.*.qty_accepted'  => ['required', 'numeric', 'min:0'],
            'results.*.qty_rejected'  => ['required', 'numeric', 'min:0'],
            'results.*.finding_notes' => ['nullable', 'string'],
        ]);

        $qc = $this->procurementService->postQcInspection($grn, $data, $data['results'], $request->user());

        return redirect()->route('procurement.grn.show', $grn)
            ->with('success', "QC Inspection {$qc->no_qc} diposting (Status: " . strtoupper($qc->status) . ").");
    }
}
