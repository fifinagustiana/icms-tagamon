@extends('layouts.admin')

@section('title', 'Purchase Order (PO)')
@section('subtitle', 'Buat PO langsung atau dari Quotation, ajukan approval berjenjang, dan pantau penerimaan')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Permintaan Material (MR)', 'url' => route('procurement.mr.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('procurement.mr.manage') || auth()->user()?->hasPermission('procurement.manage')],
    ['label' => 'Purchase Order (PO)', 'url' => route('procurement.po.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('procurement.manage')],
    ['label' => 'Penerimaan & QC (GRN)', 'url' => route('procurement.grn.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('procurement.manage') || auth()->user()?->hasPermission('procurement.qc.inspect')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Buat Purchase Order Baru</h3>
        <form method="POST" action="{{ route('procurement.po.store') }}" class="space-y-3">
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
                <label class="form-label text-xs">Supplier</label>
                <select name="supplier_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Gudang Penerima</label>
                <select name="warehouse_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Material</label>
                <select name="items[0][material_id]" class="form-select !py-1.5 text-xs" required>
                    @foreach($materials as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->satuan }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label text-xs">Qty Order</label>
                    <input type="number" step="0.001" min="0.001" name="items[0][qty_ordered]" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Harga Satuan (Rp)</label>
                    <input type="number" step="0.01" min="0" name="items[0][unit_price]" class="form-input !py-1.5 text-xs" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label text-xs">PPN (%)</label>
                    <input type="number" step="0.01" min="0" name="tax_percent" value="11" class="form-input !py-1.5 text-xs">
                </div>
                <div>
                    <label class="form-label text-xs">Tanggal PO</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
            </div>
            <button type="submit" class="btn-primary w-full text-xs">Simpan Draft PO</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. PO &amp; Tanggal</th>
                    <th>Supplier &amp; Proyek</th>
                    <th>Total Nilai</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchaseOrders as $po)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold text-blue-700">{{ $po->no_po }}</div>
                            <div class="text-slate-500">{{ $po->tanggal->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div class="font-bold text-slate-900">{{ $po->supplier->nama }}</div>
                            <div class="text-slate-500">{{ $po->proyek->nama }}</div>
                        </td>
                        <td class="text-xs font-bold">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($po->status) }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('procurement.po.show', $po) }}" class="btn-outline !py-1 !px-3 text-xs">Detail &amp; GRN</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada Purchase Order.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $purchaseOrders->links() }}</div>
    </div>
</div>
@endsection
