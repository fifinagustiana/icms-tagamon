@extends('layouts.admin')

@section('title', 'Manajemen Multi-Gudang')
@section('subtitle', 'Gudang Pusat & Gudang Site Proyek PT Tagamon Artha Selaras')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Monitoring Stok', 'url' => route('stok-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
    ['label' => 'Multi-Gudang', 'url' => route('logistics.warehouses.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('logistics.warehouse.manage')],
    ['label' => 'Stock Opname', 'url' => route('logistics.opnames.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.opname.manage')],
    ['label' => 'Inventory Ledger', 'url' => route('logistics.ledger.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Tambah Gudang Baru</h3>
        <form method="POST" action="{{ route('logistics.warehouses.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="form-label text-xs">Kode Gudang</label>
                <input type="text" name="kode" placeholder="cth. WH-SITE-01" class="form-input !py-1.5 text-xs" required>
                @error('kode') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label text-xs">Nama Gudang</label>
                <input type="text" name="nama" placeholder="cth. Gudang Site Soreang" class="form-input !py-1.5 text-xs" required>
            </div>
            <div>
                <label class="form-label text-xs">Tipe Gudang</label>
                <select name="tipe" class="form-select !py-1.5 text-xs" required>
                    <option value="central">Central Warehouse (Pusat)</option>
                    <option value="site">Site Warehouse (Lapangan Proyek)</option>
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Proyek Terkait (Jika Site)</label>
                <select name="proyek_id" class="form-select !py-1.5 text-xs">
                    <option value="">-- Gudang Umum --</option>
                    @foreach($proyeks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Lokasi</label>
                <input type="text" name="lokasi" class="form-input !py-1.5 text-xs">
            </div>
            <div>
                <label class="form-label text-xs">PIC / Kepala Gudang</label>
                <input type="text" name="pic_name" class="form-input !py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-primary w-full text-xs">+ Simpan Gudang</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>Kode &amp; Nama Gudang</th>
                    <th>Tipe &amp; Proyek</th>
                    <th>PIC</th>
                    <th>Varian Stok</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($warehouses as $wh)
                    <tr>
                        <td>
                            <div class="font-bold text-slate-900">{{ $wh->nama }}</div>
                            <div class="text-xs font-mono text-slate-500">{{ $wh->kode }} • {{ $wh->lokasi ?: '—' }}</div>
                        </td>
                        <td class="text-xs">
                            <span class="badge bg-slate-100 text-slate-700 text-[10px]">{{ strtoupper($wh->tipe) }}</span>
                            <div class="text-slate-600 mt-0.5">{{ $wh->proyek->nama ?? 'Gudang Pusat' }}</div>
                        </td>
                        <td class="text-xs">{{ $wh->pic_name ?: '—' }}</td>
                        <td class="text-xs font-bold">{{ $wh->stocks_count }} item</td>
                        <td class="text-right">
                            <a href="{{ route('logistics.warehouses.show', $wh) }}" class="btn-outline !py-1 !px-3 text-xs">Lihat Saldo</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
