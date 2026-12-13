@extends('layouts.admin')

@section('title', 'Detail Purchase Order: ' . $po->no_po)
@section('subtitle', $po->supplier->nama . ' • ' . $po->proyek->nama)

@section('content')
<div class="card p-6 bg-white mb-6">
    <div class="flex items-start justify-between flex-wrap gap-4">
        <div class="text-xs space-y-1">
            <div class="flex items-center gap-2">
                <span class="font-mono font-bold text-lg text-slate-900">{{ $po->no_po }}</span>
                <span class="badge bg-slate-100 text-slate-800 text-xs">{{ strtoupper($po->status) }}</span>
            </div>
            <p class="text-slate-600">Gudang Tujuan: <strong>{{ $po->warehouse->nama }}</strong> • Tanggal: {{ $po->tanggal->format('d M Y') }}</p>
            <p class="text-slate-900 font-bold text-sm">
                Subtotal: Rp {{ number_format($po->subtotal, 0, ',', '.') }} •
                PPN: Rp {{ number_format($po->tax_amount, 0, ',', '.') }} •
                Total: <span class="text-emerald-700">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</span>
            </p>
        </div>

        <div class="flex gap-2">
            @if($po->status === 'draft')
                <form method="POST" action="{{ route('procurement.po.submit', $po) }}">
                    @csrf
                    <button type="submit" class="btn-mint text-xs">Ajukan Approval PO</button>
                </form>
            @endif
            <a href="{{ route('procurement.po.index') }}" class="btn-outline text-xs">Kembali</a>
        </div>
    </div>
</div>

<!-- ITEMS & PARTIAL GRN FORM -->
<div class="card p-5 bg-white mb-6">
    <h3 class="font-display font-bold text-base text-slate-900 mb-3">Item Purchase Order &amp; Penerimaan Parsial (GRN)</h3>

    <form method="POST" action="{{ route('procurement.grn.store', $po) }}">
        @csrf
        <div class="table-wrap overflow-x-auto border border-slate-200 rounded-xl mb-4">
            <table>
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Qty Order</th>
                        <th>Sudah Diterima (QC Passed)</th>
                        <th>Sisa Terbuka</th>
                        <th>Harga Satuan</th>
                        @if($po->isReceivable())
                            <th>Terima Sekarang (Partial GRN)</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($po->items as $idx => $item)
                        <tr>
                            <td class="text-xs font-bold">{{ $item->material->nama }}</td>
                            <td class="text-xs">{{ $item->qty_ordered }} {{ $item->material->satuan }}</td>
                            <td class="text-xs font-bold text-emerald-700">{{ $item->qty_received }}</td>
                            <td class="text-xs font-bold text-amber-700">{{ $item->remainingQty() }}</td>
                            <td class="text-xs">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            @if($po->isReceivable())
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][purchase_order_item_id]" value="{{ $item->id }}">
                                    <input type="number" step="0.001" min="0" max="{{ $item->remainingQty() }}" name="items[{{ $idx }}][qty_received_raw]" value="0" class="form-input !py-1 text-xs w-32">
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($po->isReceivable())
            <div class="grid sm:grid-cols-3 gap-3 items-end bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div>
                    <label class="form-label text-xs">Tanggal Penerimaan</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">No. Surat Jalan Vendor</label>
                    <input type="text" name="surat_jalan_no" placeholder="SJ-..." class="form-input !py-1.5 text-xs">
                </div>
                <button type="submit" class="btn-dark text-xs">Buat Goods Receipt (Menunggu QC)</button>
            </div>
        @endif
    </form>
</div>

<!-- RIWAYAT GRN -->
<div class="card p-5 bg-white">
    <h3 class="font-display font-bold text-base text-slate-900 mb-3">Riwayat Goods Receipt (GRN)</h3>
    <div class="space-y-2">
        @forelse($po->goodsReceipts as $grn)
            <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                <div>
                    <span class="font-mono font-bold text-slate-900">{{ $grn->no_grn }}</span> •
                    {{ $grn->tanggal->format('d M Y') }} •
                    Status: <strong>{{ strtoupper($grn->status) }}</strong>
                    @if($grn->qcInspection)
                        • QC: <strong class="text-emerald-700">{{ $grn->qcInspection->no_qc }} ({{ strtoupper($grn->qcInspection->status) }})</strong>
                    @endif
                </div>
                <a href="{{ route('procurement.grn.show', $grn) }}" class="btn-outline !py-1 !px-3 text-xs">Detail / Inspeksi QC</a>
            </div>
        @empty
            <p class="text-xs text-slate-400">Belum ada penerimaan barang pada PO ini.</p>
        @endforelse
    </div>
</div>
@endsection
