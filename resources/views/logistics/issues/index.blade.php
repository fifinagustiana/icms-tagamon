@extends('layouts.admin')

@section('title', 'Material Issue ke Proyek / WBS')
@section('subtitle', 'Pengeluaran resmi material dari gudang ke pekerjaan lapangan (bebas atau dari reservasi)')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Posting Material Issue</h3>
        <form method="POST" action="{{ route('logistics.issues.store') }}" class="space-y-3">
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
                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Ambil Dari Reservasi (Opsional)</label>
                <select name="stock_reservation_id" class="form-select !py-1.5 text-xs">
                    <option value="">-- Stok Bebas (Non-Reservasi) --</option>
                    @foreach($activeReservations as $r)
                        <option value="{{ $r->id }}">{{ $r->no_referensi }} — {{ $r->material->nama }} (Sisa {{ $r->remainingQty() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label text-xs">Qty Issue</label>
                    <input type="number" step="0.001" min="0.001" name="qty" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
            </div>
            <div>
                <label class="form-label text-xs">Penerima Lapangan / Mandor</label>
                <input type="text" name="issued_to" class="form-input !py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-primary w-full text-xs">Posting Material Issue</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Ref &amp; Tanggal</th>
                    <th>Gudang &amp; Proyek</th>
                    <th>Item Material</th>
                    <th>Penerima</th>
                </tr>
            </thead>
            <tbody>
                @forelse($issues as $iss)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold text-slate-900">{{ $iss->no_referensi }}</div>
                            <div class="text-slate-500">{{ $iss->tanggal->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div>{{ $iss->warehouse->nama }}</div>
                            <div class="font-bold text-slate-700">{{ $iss->proyek->nama }}</div>
                        </td>
                        <td class="text-xs">
                            @foreach($iss->items as $it)
                                <div>{{ $it->material->nama }}: <strong>{{ $it->qty }} {{ $it->material->satuan }}</strong></div>
                            @endforeach
                        </td>
                        <td class="text-xs">{{ $iss->issued_to ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-8 text-xs text-slate-400">Belum ada Material Issue.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $issues->links() }}</div>
    </div>
</div>
@endsection
