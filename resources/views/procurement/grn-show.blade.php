@extends('layouts.admin')

@section('title', 'Detail GRN & QC Inspection: ' . $grn->no_grn)
@section('subtitle', 'PO: ' . $grn->purchaseOrder->no_po . ' • ' . $grn->purchaseOrder->supplier->nama)

@section('content')
<div class="card p-5 bg-white mb-6 flex items-center justify-between flex-wrap gap-3">
    <div class="text-xs space-y-1">
        <div>Gudang: <strong>{{ $grn->warehouse->nama }}</strong> • Tanggal GRN: <strong>{{ $grn->tanggal->format('d M Y') }}</strong> • Surat Jalan: <strong>{{ $grn->surat_jalan_no ?: '—' }}</strong></div>
        <div>Status: <span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($grn->status) }}</span></div>
    </div>
    <a href="{{ route('procurement.po.show', $grn->purchaseOrder) }}" class="btn-outline text-xs">Lihat PO Terkait</a>
</div>

@if($grn->status === 'pending_qc' && auth()->user()?->hasPermission('procurement.qc.inspect'))
    <div class="card p-5 bg-white mb-6">
        <h3 class="font-display font-bold text-base text-slate-900 mb-1">Form Quality Control (QC) Inspection</h3>
        <p class="text-xs text-slate-500 mb-4">Hanya kuantitas <strong>Lulus QC (Accepted)</strong> yang masuk ke stok usable gudang. Material <strong>Ditolak (Rejected)</strong> otomatis masuk karantina dan tidak dapat dipakai.</p>

        <form method="POST" action="{{ route('procurement.grn.qc', $grn) }}">
            @csrf
            <div class="table-wrap overflow-x-auto border border-slate-200 rounded-xl mb-4">
                <table>
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Qty Diterima (Raw)</th>
                            <th>Qty Lulus QC</th>
                            <th>Qty Ditolak (Reject)</th>
                            <th>Catatan QC</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($grn->items as $it)
                            <tr>
                                <td class="text-xs font-bold">{{ $it->material->nama }} ({{ $it->material->satuan }})</td>
                                <td class="text-xs font-bold">{{ $it->qty_received_raw }}</td>
                                <td>
                                    <input type="number" step="0.001" min="0" max="{{ $it->qty_received_raw }}" name="results[{{ $it->id }}][qty_accepted]" value="{{ $it->qty_received_raw }}" class="form-input !py-1 text-xs w-28" required>
                                </td>
                                <td>
                                    <input type="number" step="0.001" min="0" max="{{ $it->qty_received_raw }}" name="results[{{ $it->id }}][qty_rejected]" value="0" class="form-input !py-1 text-xs w-28" required>
                                </td>
                                <td>
                                    <input type="text" name="results[{{ $it->id }}][finding_notes]" placeholder="Temuan mutu..." class="form-input !py-1 text-xs">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="form-label text-xs">Tanggal Inspeksi QC</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Catatan Umum QC</label>
                    <input type="text" name="notes" class="form-input !py-1.5 text-xs">
                </div>
                <button type="submit" class="btn-mint text-xs">Posting Hasil QC Inspection</button>
            </div>
        </form>
    </div>
@elseif($grn->qcInspection)
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">
            Hasil QC: {{ $grn->qcInspection->no_qc }} ({{ strtoupper($grn->qcInspection->status) }})
        </h3>
        <p class="text-xs text-slate-500 mb-3">Inspektor: {{ $grn->qcInspection->inspector->name ?? '-' }} • Tanggal: {{ $grn->qcInspection->tanggal->format('d M Y') }}</p>
        <div class="table-wrap overflow-x-auto border border-slate-200 rounded-xl">
            <table>
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Qty Diperiksa</th>
                        <th>Lulus QC (Masuk Stok)</th>
                        <th>Ditolak (Karantina)</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($grn->qcInspection->items as $qci)
                        <tr>
                            <td class="text-xs font-bold">{{ $qci->material->nama }}</td>
                            <td class="text-xs">{{ $qci->qty_inspected }}</td>
                            <td class="text-xs font-bold text-emerald-700">{{ $qci->qty_accepted }}</td>
                            <td class="text-xs font-bold text-red-600">{{ $qci->qty_rejected }}</td>
                            <td class="text-xs text-slate-600">{{ $qci->finding_notes ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
