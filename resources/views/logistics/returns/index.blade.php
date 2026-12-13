@extends('layouts.admin')

@section('title', 'Material Return dari Proyek')
@section('subtitle', 'Pengembalian sisa material proyek (kondisi baik masuk stok usable, rusak masuk karantina)')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Catat Material Return</h3>
        <form method="POST" action="{{ route('logistics.returns.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="form-label text-xs">Gudang Tujuan Retur</label>
                <select name="warehouse_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Proyek Asal</label>
                <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($proyeks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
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
                    <label class="form-label text-xs">Qty Retur</label>
                    <input type="number" step="0.001" min="0.001" name="qty" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Kondisi</label>
                    <select name="condition_status" class="form-select !py-1.5 text-xs" required>
                        <option value="good">Baik (Masuk Stok Usable)</option>
                        <option value="damaged">Rusak (Masuk Karantina)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="form-label text-xs">Tanggal</label>
                <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
            </div>
            <div>
                <label class="form-label text-xs">Dikembalikan Oleh</label>
                <input type="text" name="returned_by" class="form-input !py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-mint w-full text-xs">Simpan Material Return</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Ref &amp; Tanggal</th>
                    <th>Gudang &amp; Proyek</th>
                    <th>Item &amp; Kondisi</th>
                    <th>Pengembali</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returns as $ret)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold">{{ $ret->no_referensi }}</div>
                            <div class="text-slate-500">{{ $ret->tanggal->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div>{{ $ret->warehouse->nama }}</div>
                            <div class="font-bold text-slate-700">{{ $ret->proyek->nama }}</div>
                        </td>
                        <td class="text-xs">
                            @foreach($ret->items as $it)
                                <div>{{ $it->material->nama }}: <strong>{{ $it->qty }}</strong> ({{ strtoupper($it->condition_status) }})</div>
                            @endforeach
                        </td>
                        <td class="text-xs">{{ $ret->returned_by ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-8 text-xs text-slate-400">Belum ada Material Return.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $returns->links() }}</div>
    </div>
</div>
@endsection
