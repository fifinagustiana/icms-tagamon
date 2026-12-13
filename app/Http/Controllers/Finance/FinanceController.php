<?php

namespace App\Http\Controllers\Finance;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Equipment\Models\EquipmentRental;
use App\Domain\Execution\Models\ProgressVerification;
use App\Domain\Finance\Models\ApInvoice;
use App\Domain\Finance\Models\ArBilling;
use App\Domain\Finance\Models\CostCode;
use App\Domain\Finance\Services\CostControlService;
use App\Domain\Finance\Services\FinanceService;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Exports\CostControlExport;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use App\Models\Supplier;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function __construct(
        private readonly CostControlService $costControlService,
        private readonly FinanceService $financeService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function costControl(Request $request)
    {
        $proyekQuery = Proyek::orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $selectedProyek = $request->proyek_id
            ? $proyeks->firstWhere('id', (int) $request->proyek_id)
            : $proyeks->first();

        if ($request->proyek_id && ! $selectedProyek) {
            abort(403, 'Anda tidak memiliki akses ke proyek ini.');
        }

        $summary = $selectedProyek ? $this->costControlService->projectSummary($selectedProyek) : null;
        $portfolio = $this->costControlService->executivePortfolioSummary($request->user()->accessibleProyekIds());
        $costCodes = CostCode::orderBy('kode')->get();

        return view('finance.cost-control', compact('proyeks', 'selectedProyek', 'summary', 'portfolio', 'costCodes'));
    }

    public function exportCostControl(Request $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $data = $request->validate([
            'format' => ['required', 'in:pdf,excel'],
        ]);

        $summary = $this->costControlService->projectSummary($proyek);
        $filename = 'cost-control-' . ($proyek->kode_proyek ?: $proyek->id) . '-' . now()->format('Ymd');

        if ($data['format'] === 'pdf') {
            $pdf = \Pdf::loadView('finance.cost-control-pdf', compact('summary'));

            return $pdf->download($filename . '.pdf');
        }

        return \Excel::download(new CostControlExport($summary), $filename . '.xlsx');
    }

    public function storeCostCode(Request $request)
    {
        $data = $request->validate([
            'kode'     => ['required', 'string', 'max:40', 'unique:cost_codes,kode'],
            'nama'     => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:material,labor,equipment,subcon,overhead'],
        ]);

        CostCode::create($data);

        return redirect()->route('finance.cost-control.index')
            ->with('success', 'Cost Code berhasil ditambahkan.');
    }

    public function apIndex(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $invoices = ApInvoice::with(['supplier', 'proyek', 'purchaseOrder', 'costCode', 'payments'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $proyekQuery = Proyek::orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $suppliers = Supplier::orderBy('nama')->get();
        $costCodes = CostCode::orderBy('kode')->get();
        $purchaseOrders = PurchaseOrder::whereIn('status', [
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIAL_RECEIVED,
            PurchaseOrder::STATUS_RECEIVED,
        ])->orderByDesc('id')->limit(30)->get();

        return view('finance.ap-index', compact('invoices', 'proyeks', 'suppliers', 'costCodes', 'purchaseOrders'));
    }

    public function storeApInvoice(Request $request)
    {
        $data = $request->validate([
            'no_invoice'        => ['nullable', 'string', 'max:80', 'unique:ap_invoices,no_invoice'],
            'supplier_id'       => ['nullable', 'exists:suppliers,id'],
            'proyek_id'         => ['nullable', 'exists:proyeks,id'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'cost_code_id'      => ['nullable', 'exists:cost_codes,id'],
            'tanggal'           => ['required', 'date'],
            'jatuh_tempo'       => ['required', 'date', 'after_or_equal:tanggal'],
            'total_amount'      => ['required', 'numeric', 'gt:0'],
            'notes'             => ['nullable', 'string'],
        ]);

        if (! empty($data['proyek_id']) && ! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $inv = $this->financeService->createApInvoice($data, $request->user());

        return redirect()->route('finance.ap.index')
            ->with('success', "AP Invoice {$inv->no_invoice} berhasil dicatat.");
    }

    public function storeApPayment(Request $request, ApInvoice $invoice)
    {
        if ($invoice->proyek_id && ! $request->user()->canAccessProyek($invoice->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'tanggal_bayar'  => ['required', 'date'],
            'amount'         => ['required', 'numeric', 'gt:0'],
            'metode'         => ['required', 'in:transfer,cash,giro'],
            'referensi_bank' => ['nullable', 'string', 'max:120'],
            'notes'          => ['nullable', 'string'],
        ]);

        $this->financeService->recordApPayment($invoice, $data, $request->user());

        return redirect()->route('finance.ap.index')
            ->with('success', "Pembayaran untuk {$invoice->no_invoice} berhasil dicatat.");
    }

    public function arIndex(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $billings = ArBilling::with(['proyek', 'progressVerification', 'equipmentRental', 'receipts'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $proyekQuery = Proyek::orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $approvedProgress = ProgressVerification::with('proyek')
            ->where('status', ProgressVerification::STATUS_APPROVED)
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest('id')
            ->limit(25)
            ->get();

        $outboundRentals = EquipmentRental::where('direction', EquipmentRental::DIRECTION_OUTBOUND_CLIENT)
            ->latest('id')
            ->limit(25)
            ->get();

        return view('finance.ar-index', compact('billings', 'proyeks', 'approvedProgress', 'outboundRentals'));
    }

    public function storeArBilling(Request $request)
    {
        $data = $request->validate([
            'no_tagihan'               => ['nullable', 'string', 'max:80', 'unique:ar_billings,no_tagihan'],
            'proyek_id'                => ['nullable', 'exists:proyeks,id'],
            'progress_verification_id' => ['nullable', 'exists:progress_verifications,id'],
            'equipment_rental_id'      => ['nullable', 'exists:equipment_rentals,id'],
            'client_name'              => ['required', 'string', 'max:150'],
            'tanggal'                  => ['required', 'date'],
            'jatuh_tempo'              => ['required', 'date', 'after_or_equal:tanggal'],
            'nilai_bruto'              => ['required', 'numeric', 'gt:0'],
            'retensi_amount'           => ['nullable', 'numeric', 'min:0'],
            'tax_amount'               => ['nullable', 'numeric', 'min:0'],
            'notes'                    => ['nullable', 'string'],
        ]);

        if (! empty($data['proyek_id']) && ! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $billing = $this->financeService->createArBilling($data, $request->user());

        return redirect()->route('finance.ar.index')
            ->with('success', "Tagihan AR {$billing->no_tagihan} berhasil dibuat.");
    }

    public function storeArReceipt(Request $request, ArBilling $billing)
    {
        if ($billing->proyek_id && ! $request->user()->canAccessProyek($billing->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'tanggal_terima' => ['required', 'date'],
            'amount'         => ['required', 'numeric', 'gt:0'],
            'metode'         => ['required', 'in:transfer,cash,giro'],
            'referensi_bank' => ['nullable', 'string', 'max:120'],
            'notes'          => ['nullable', 'string'],
        ]);

        $this->financeService->recordArReceipt($billing, $data, $request->user());

        return redirect()->route('finance.ar.index')
            ->with('success', "Penerimaan termin {$billing->no_tagihan} berhasil dicatat.");
    }
}
