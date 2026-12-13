@extends('layouts.admin')

@section('title', 'Reservasi Stok Material')
@section('subtitle', 'Pisahkan stok yang sudah dialokasikan untuk proyek/WBS agar tidak terpakai proyek lain')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Buat Reservasi Stok</h3>
        <form method="POST" action="{{ route('logistics.reservations.store') }}" class="space-y-3">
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
                        <option value="{{ $m->id }}">{{ $m->nama }} (Tersedia: {{ $m->stok }} {{ $m->satuan }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Proyek</label>
                <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($proyeks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">WBS (Opsional)</label>
                <select name="wbs_item_id" class="form-select !py-1.5 text-xs">
                    <option value="">-- Umum Proyek --</option>
                    @foreach($wbsItems as $w)
                        <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Qty Reservasi</label>
                <input type="number" step="0.001" min="0.001" name="qty_reserved" class="form-input !py-1.5 text-xs" required>
                @error('qty_reserved') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label text-xs">Tanggal Dibutuhkan</label>
                <input type="date" name="needed_date" class="form-input !py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-primary w-full text-xs">Kunci Reservasi Stok</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Ref &amp; Material</th>
                    <th>Gudang &amp; Proyek</th>
                    <th>Reserved / Terpakai</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reservations as $res)
                    <tr>
                        <td>
                            <div class="font-mono text-xs font-bold">{{ $res->no_referensi }}</div>
                            <div class="text-xs font-bold text-slate-900">{{ $res->material->nama }}</div>
                        </td>
                        <td class="text-xs">
                            <div>{{ $res->warehouse->nama }}</div>
                            <div class="text-slate-500">{{ $res->proyek->nama }}</div>
                        </td>
                        <td class="text-xs font-bold">{{ $res->qty_reserved }} / {{ $res->qty_used }} {{ $res->material->satuan }}</td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($res->status) }}</span></td>
                        <td class="text-right">
                            @if(in_array($res->status, ['active', 'partial']))
                                <form method="POST" action="{{ route('logistics.reservations.release', $res) }}">
                                    @csrf
                                    <button type="submit" class="btn-outline !py-1 !px-2.5 text-xs">Release</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada reservasi stok.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $reservations->links() }}</div>
    </div>
</div>
@endsection
