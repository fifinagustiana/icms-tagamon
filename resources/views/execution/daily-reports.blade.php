@extends('layouts.admin')

@section('title', 'Daily Project Report')
@section('subtitle', 'Laporan harian lapangan yang harus diverifikasi sebelum menjadi dasar progres resmi')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Daily Report', 'url' => route('execution.daily-reports.index'), 'active' => true, 'visible' => true],
    ['label' => 'Verifikasi Progres Fisik', 'url' => route('execution.progress.index'), 'active' => false, 'visible' => true],
    ['label' => 'Inspeksi K3 / HSE', 'url' => route('execution.hse-ncr.index'), 'active' => false, 'visible' => true],
]])
<div class="grid lg:grid-cols-3 gap-6">
    @if(auth()->user()?->hasPermission('execution.manage'))
        <div class="card p-5 bg-white h-fit">
            <h3 class="font-display font-bold text-base text-slate-900 mb-3">Catat Laporan Harian</h3>
            <form method="POST" action="{{ route('execution.daily-reports.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="form-label text-xs">Proyek</label>
                    <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                        @foreach($proyeks as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label text-xs">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                    </div>
                    <div>
                        <label class="form-label text-xs">Cuaca</label>
                        <select name="cuaca" class="form-select !py-1.5 text-xs" required>
                            <option value="cerah">Cerah</option>
                            <option value="berawan">Berawan</option>
                            <option value="hujan_ringan">Hujan Ringan</option>
                            <option value="hujan_lebat">Hujan Lebat</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label text-xs">Jumlah Tenaga Kerja</label>
                    <input type="number" min="0" name="tenaga_kerja_count" value="12" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Ringkasan Pekerjaan</label>
                    <textarea name="ringkasan_pekerjaan" rows="3" class="form-textarea text-xs" required></textarea>
                </div>
                <div>
                    <label class="form-label text-xs">Aktivitas WBS (Opsional)</label>
                    <select name="wbs_item_id" class="form-select !py-1.5 text-xs mb-2">
                        <option value="">-- Pilih WBS --</option>
                        @foreach($wbsItems as $w)
                            <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="uraian_aktivitas" placeholder="Uraian aktivitas harian" class="form-input !py-1.5 text-xs mb-2">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="0.001" min="0" name="volume_harian" placeholder="Volume" class="form-input !py-1.5 text-xs">
                        <input type="text" name="satuan" placeholder="Satuan (m3/m2)" class="form-input !py-1.5 text-xs">
                    </div>
                </div>
                <button type="submit" class="btn-primary w-full text-xs">Simpan Draft Laporan</button>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()?->hasPermission('execution.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Report &amp; Proyek</th>
                    <th>Cuaca &amp; Pekerja</th>
                    <th>Ringkasan</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $r)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold">{{ $r->no_report }}</div>
                            <div class="text-slate-600 font-bold">{{ $r->proyek->nama }}</div>
                            <div class="text-slate-400">{{ $r->tanggal->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div>{{ ucfirst(str_replace('_', ' ', $r->cuaca)) }}</div>
                            <div class="text-slate-500">{{ $r->tenaga_kerja_count }} orang</div>
                        </td>
                        <td class="text-xs text-slate-700 max-w-xs">{{ $r->ringkasan_pekerjaan }}</td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($r->status) }}</span></td>
                        <td class="text-right">
                            @if($r->status === 'draft' && auth()->user()?->hasPermission('execution.manage'))
                                <form method="POST" action="{{ route('execution.daily-reports.submit', $r) }}">
                                    @csrf
                                    <button type="submit" class="btn-dark !py-1 !px-2.5 text-xs">Submit</button>
                                </form>
                            @elseif($r->status === 'submitted' && auth()->user()?->hasPermission('execution.verify'))
                                <form method="POST" action="{{ route('execution.daily-reports.verify', $r) }}" class="flex justify-end gap-1">
                                    @csrf
                                    <button type="submit" name="decision" value="verified" class="btn-mint !py-1 !px-2.5 text-xs">Verifikasi</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada Daily Project Report.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $reports->links() }}</div>
    </div>
</div>
@endsection
