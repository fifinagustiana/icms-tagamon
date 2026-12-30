@extends('layouts.admin')

@section('title', 'Pengadaan Material (MR -> PO -> QC)')
@section('subtitle', 'Ajukan Material Request, konversi langsung menjadi PO, atau gunakan opsi PR & Quotation')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Permintaan Material (MR)', 'url' => route('procurement.mr.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('procurement.mr.manage') || auth()->user()?->hasPermission('procurement.manage')],
    ['label' => 'Purchase Order (PO)', 'url' => route('procurement.po.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('procurement.manage')],
    ['label' => 'Penerimaan & QC (GRN)', 'url' => route('procurement.grn.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('procurement.manage') || auth()->user()?->hasPermission('procurement.qc.inspect')],
]])
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <!-- FORM MATERIAL REQUEST -->
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Buat Material Request (MR)</h3>
        <form method="POST" action="{{ route('procurement.mr.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="form-label text-xs">Proyek</label>
                <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($proyeks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Gudang Tujuan</label>
                <select name="warehouse_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">WBS (Opsional)</label>
                <select name="wbs_item_id" class="form-select !py-1.5 text-xs">
                    <option value="">-- Umum --</option>
                    @foreach($wbsItems as $w)
                        <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Material</label>
                <select name="material_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($materials as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->satuan }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label text-xs">Qty Diminta</label>
                    <input type="number" step="0.001" min="0.001" name="qty_requested" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Tgl Dibutuhkan</label>
                    <input type="date" name="needed_date" class="form-input !py-1.5 text-xs">
                </div>
            </div>
            <div>
                <label class="form-label text-xs">Catatan</label>
                <textarea name="notes" rows="2" class="form-textarea text-xs"></textarea>
            </div>
            <button type="submit" class="btn-primary w-full text-xs">Simpan Draft MR</button>
        </form>
    </div>

    <!-- DAFTAR MATERIAL REQUEST -->
    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <div class="p-4 border-b border-slate-200 font-display font-bold text-sm text-slate-900">Daftar Material Request (MR)</div>
        <table>
            <thead>
                <tr>
                    <th>No. MR &amp; Proyek</th>
                    <th>Item Diminta</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($materialRequests as $mr)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold">{{ $mr->no_mr }}</div>
                            <div class="text-slate-500">{{ $mr->proyek->nama }}</div>
                        </td>
                        <td class="text-xs">
                            @foreach($mr->items as $it)
                                <div>{{ $it->material->nama }}: <strong>{{ $it->qty_requested }} {{ $it->material->satuan }}</strong></div>
                            @endforeach
                        </td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($mr->status) }}</span></td>
                        <td class="text-right">
                            @if($mr->status === 'draft')
                                <form method="POST" action="{{ route('procurement.mr.submit', $mr) }}">
                                    @csrf
                                    <button type="submit" class="btn-dark !py-1 !px-2.5 text-xs">Ajukan</button>
                                </form>
                            @elseif($mr->status === 'approved' && auth()->user()?->hasPermission('procurement.manage'))
                                <div class="flex flex-col items-end gap-1.5">
                                    <form method="POST" action="{{ route('procurement.mr.create-po', $mr) }}" class="flex gap-1.5 items-center">
                                        @csrf
                                        <select name="supplier_id" class="form-select !py-1 !px-2 text-[11px] max-w-[150px]" required>
                                            @foreach($suppliers as $s)
                                                <option value="{{ $s->id }}">{{ $s->nama }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn-primary !py-1 !px-2.5 text-[11px] shrink-0">Buat PO Langsung</button>
                                    </form>
                                    <form method="POST" action="{{ route('procurement.mr.convert-pr', $mr) }}">
                                        @csrf
                                        <button type="submit" class="btn-outline !py-0.5 !px-2 text-[10px]">Atau ke PR/Quotation</button>
                                    </form>
                                </div>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-6 text-xs text-slate-400">Belum ada Material Request.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $materialRequests->links() }}</div>
    </div>
</div>

<!-- PURCHASE REQUISITION & QUOTATIONS (OPSI LANJUTAN) -->
<details class="card p-5 bg-white">
    <summary class="font-display font-bold text-sm text-slate-900 cursor-pointer select-none flex items-center justify-between">
        <span>Opsi Lanjutan: Purchase Requisition (PR) &amp; Perbandingan Supplier Quotation ({{ $purchaseRequisitions->total() }})</span>
        <span class="text-xs font-semibold text-slate-500">Klik untuk buka/tutup</span>
    </summary>
    <div class="space-y-4 mt-4">
        @forelse($purchaseRequisitions as $pr)
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/40">
                <div class="flex justify-between items-center flex-wrap gap-2">
                    <div class="text-xs">
                        <span class="font-mono font-bold text-blue-700">{{ $pr->no_pr }}</span> —
                        <strong>{{ $pr->proyek->nama }}</strong>
                        @foreach($pr->items as $it)
                            <span class="text-slate-600 ml-2">• {{ $it->material->nama }} ({{ $it->qty }} {{ $it->material->satuan }})</span>
                        @endforeach
                    </div>
                    <span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($pr->status) }}</span>
                </div>

                <!-- QUOTATIONS -->
                <div class="mt-3 space-y-2">
                    @foreach($pr->quotations as $q)
                        <div class="bg-white border border-slate-200 rounded-lg p-2.5 flex items-center justify-between flex-wrap gap-2 text-xs">
                            <div>
                                <span class="font-mono font-bold">{{ $q->no_quotation }}</span> •
                                <strong>{{ $q->supplier->nama }}</strong> •
                                Total: <strong class="text-emerald-700">Rp {{ number_format($q->total_amount, 0, ',', '.') }}</strong>
                                @if($q->is_selected)
                                    <span class="badge bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] ml-1">TERPILIH</span>
                                @endif
                            </div>
                            @if(auth()->user()?->hasPermission('procurement.manage'))
                                <div class="flex gap-2">
                                    @if(! $q->is_selected)
                                        <form method="POST" action="{{ route('procurement.quotations.select', $q) }}">
                                            @csrf
                                            <button type="submit" class="btn-outline !py-1 !px-2.5 text-[11px]">Pilih Penawaran</button>
                                        </form>
                                    @elseif($pr->status !== 'ordered')
                                        <form method="POST" action="{{ route('procurement.po.from-quotation', $q) }}" class="flex gap-1.5">
                                            @csrf
                                            <select name="warehouse_id" class="form-select !py-1 text-[11px]">
                                                @foreach($warehouses as $wh)
                                                    <option value="{{ $wh->id }}">{{ $wh->nama }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn-primary !py-1 !px-2.5 text-[11px] shrink-0">Buat PO</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if($pr->status !== 'ordered' && auth()->user()?->hasPermission('procurement.manage') && $pr->items->isNotEmpty())
                        @php $firstItem = $pr->items->first(); @endphp
                        <form method="POST" action="{{ route('procurement.quotations.store', $pr) }}" class="grid sm:grid-cols-5 gap-2 pt-2">
                            @csrf
                            <input type="hidden" name="material_id" value="{{ $firstItem->material_id }}">
                            <select name="supplier_id" class="form-select !py-1 text-xs sm:col-span-2" required>
                                <option value="">-- Supplier Penawar --</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->nama }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.001" name="qty" value="{{ $firstItem->qty }}" class="form-input !py-1 text-xs" required>
                            <input type="number" step="0.01" name="unit_price" placeholder="Harga Penawaran (Rp)" class="form-input !py-1 text-xs" required>
                            <div class="flex gap-1.5">
                                <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1 text-xs" required>
                                <button type="submit" class="btn-dark !py-1 !px-2.5 text-xs shrink-0">+ Quote</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-xs text-slate-400">Belum ada Purchase Requisition.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $purchaseRequisitions->links() }}</div>
</details>
@endsection
