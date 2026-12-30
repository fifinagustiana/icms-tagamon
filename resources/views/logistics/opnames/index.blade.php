@extends('layouts.admin')

@section('title', 'Stock Opname Gudang')
@section('subtitle', 'Audit fisik persediaan dan penyesuaian saldo resmi melalui transaksi adjustment')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Monitoring Stok', 'url' => route('stok-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
    ['label' => 'Multi-Gudang', 'url' => route('logistics.warehouses.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.warehouse.manage')],
    ['label' => 'Stock Opname', 'url' => route('logistics.opnames.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('logistics.opname.manage')],
    ['label' => 'Inventory Ledger', 'url' => route('logistics.ledger.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Buat Draft Stock Opname</h3>
        <form method="POST" action="{{ route('logistics.opnames.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="form-label text-xs">Gudang</label>
                <select name="warehouse_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Material</label>
                <select name="material_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($materials as $m)
                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label text-xs">Hasil Hitung Fisik</label>
                    <input type="number" step="0.001" min="0" name="physical_qty" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Tanggal Opname</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
            </div>
            <div>
                <label class="form-label text-xs">Catatan Selisih</label>
                <textarea name="notes" rows="2" class="form-textarea text-xs"></textarea>
            </div>
            <button type="submit" class="btn-dark w-full text-xs">Simpan Draft Opname</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Opname &amp; Tanggal</th>
                    <th>Gudang</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($opnames as $opn)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold">{{ $opn->no_opname }}</div>
                            <div class="text-slate-500">{{ $opn->tanggal->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs font-bold">{{ $opn->warehouse->nama }}</td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($opn->status) }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('logistics.opnames.show', $opn) }}" class="btn-outline !py-1 !px-3 text-xs">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-8 text-xs text-slate-400">Belum ada stock opname.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $opnames->links() }}</div>
    </div>
</div>
@endsection
