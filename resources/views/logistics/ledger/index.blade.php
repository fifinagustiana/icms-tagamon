@extends('layouts.admin')

@section('title', 'Inventory Ledger (Kartu Stok)')
@section('subtitle', 'Buku besar mutasi stok immutable per gudang & material lengkap dengan snapshot harga')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Monitoring Stok', 'url' => route('stok-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
    ['label' => 'Multi-Gudang', 'url' => route('logistics.warehouses.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.warehouse.manage')],
    ['label' => 'Stock Opname', 'url' => route('logistics.opnames.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.opname.manage')],
    ['label' => 'Inventory Ledger', 'url' => route('logistics.ledger.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
]])
<form method="GET" class="card p-4 bg-white mb-5 flex flex-wrap gap-3 items-end">
    <div>
        <label class="form-label text-xs">Gudang</label>
        <select name="warehouse_id" class="form-select !py-1.5 text-xs">
            <option value="">Semua Gudang</option>
            @foreach($warehouses as $wh)
                <option value="{{ $wh->id }}" @selected(request('warehouse_id') == $wh->id)>{{ $wh->nama }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label text-xs">Material</label>
        <select name="material_id" class="form-select !py-1.5 text-xs">
            <option value="">Semua Material</option>
            @foreach($materials as $m)
                <option value="{{ $m->id }}" @selected(request('material_id') == $m->id)>{{ $m->nama }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label text-xs">Tipe Mutasi</label>
        <select name="trx_type" class="form-select !py-1.5 text-xs">
            <option value="">Semua</option>
            @foreach(['inbound','outbound','reserve','release_reserve','issue','return','opname_adj','reversal','initial_balance'] as $type)
                <option value="{{ $type }}" @selected(request('trx_type') === $type)>{{ strtoupper($type) }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn-primary !py-2 text-xs">Filter Ledger</button>
</form>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Waktu &amp; Ref</th>
                <th>Gudang</th>
                <th>Material</th>
                <th>Tipe</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Saldo On-Hand</th>
                <th>Harga Satuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ledgers as $l)
                <tr>
                    <td class="text-xs">
                        <div class="font-mono font-bold text-slate-900">{{ $l->no_referensi }}</div>
                        <div class="text-slate-500">{{ $l->created_at?->format('d M Y H:i') }}</div>
                    </td>
                    <td class="text-xs">{{ $l->warehouse->nama ?? '-' }}</td>
                    <td class="text-xs font-bold text-slate-900">{{ $l->material->nama ?? '-' }}</td>
                    <td><span class="badge bg-slate-100 text-slate-800 text-[10px] font-mono">{{ strtoupper($l->trx_type) }}</span></td>
                    <td class="text-xs font-bold text-emerald-700">{{ $l->qty_in > 0 ? '+' . $l->qty_in : '—' }}</td>
                    <td class="text-xs font-bold text-red-600">{{ $l->qty_out > 0 ? '-' . $l->qty_out : '—' }}</td>
                    <td class="text-xs font-bold">{{ $l->balance_after }} {{ $l->material->satuan ?? '' }}</td>
                    <td class="text-xs">Rp {{ number_format($l->unit_cost, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-8 text-xs text-slate-400">Belum ada mutasi ledger.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $ledgers->links() }}</div>
@endsection
