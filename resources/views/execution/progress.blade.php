@extends('layouts.admin')

@section('title', 'Verifikasi Progres Fisik Proyek')
@section('subtitle', 'Pengukuran opname fisik resmi berbasis WBS/BOQ & Daily Report terverifikasi')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Daily Report', 'url' => route('execution.daily-reports.index'), 'active' => false, 'visible' => true],
    ['label' => 'Verifikasi Progres Fisik', 'url' => route('execution.progress.index'), 'active' => true, 'visible' => true],
    ['label' => 'Inspeksi K3 / HSE', 'url' => route('execution.hse-ncr.index'), 'active' => false, 'visible' => true],
]])
<div class="grid lg:grid-cols-3 gap-6">
    @if(auth()->user()?->hasPermission('execution.manage'))
        <div class="card p-5 bg-white h-fit">
            <h3 class="font-display font-bold text-base text-slate-900 mb-3">Ajukan Opname Progres Fisik</h3>
            <form method="POST" action="{{ route('execution.progress.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="form-label text-xs">Proyek</label>
                    <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                        @foreach($proyeks as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->officialPhysicalProgress() }}%)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">WBS Item</label>
                    <select name="wbs_item_id" class="form-select !py-1.5 text-xs" required>
                        @foreach($wbsItems as $w)
                            <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }} (Bobot {{ $w->bobot_persen }}%)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Ref. BOQ (Opsional)</label>
                    <select name="boq_item_id" class="form-select !py-1.5 text-xs">
                        <option value="">-- Hitung Manual % --</option>
                        @foreach($boqItems as $b)
                            <option value="{{ $b->id }}">{{ $b->kode_item }} — {{ $b->uraian }} (Vol: {{ $b->volume_kontrak }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Ref. Daily Report Terverifikasi (Opsional)</label>
                    <select name="daily_report_id" class="form-select !py-1.5 text-xs">
                        <option value="">-- Tanpa Ref Daily Report --</option>
                        @foreach($verifiedReports as $vr)
                            <option value="{{ $vr->id }}">{{ $vr->no_report }} ({{ $vr->tanggal->format('d/m/Y') }})</option>
                        @endforeach
                    </select>
                    @error('daily_report_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label text-xs">Volume Periode</label>
                        <input type="number" step="0.001" min="0.001" name="volume_periode" class="form-input !py-1.5 text-xs" required>
                    </div>
                    <div>
                        <label class="form-label text-xs">Progres Item (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="persen_progres_item" placeholder="Otomatis jika BOQ" class="form-input !py-1.5 text-xs">
                    </div>
                </div>
                <div>
                    <label class="form-label text-xs">Periode Akhir</label>
                    <input type="date" name="periode_akhir" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
                <button type="submit" class="btn-primary w-full text-xs">Ajukan Verifikasi Progres</button>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()?->hasPermission('execution.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Opname &amp; Proyek</th>
                    <th>WBS &amp; Volume</th>
                    <th>Progres Item</th>
                    <th>Status</th>
                    <th class="text-right">Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($verifications as $pv)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold">{{ $pv->no_opname_progres }}</div>
                            <div class="font-bold text-slate-900">{{ $pv->proyek->nama }}</div>
                            <div class="text-slate-400">{{ $pv->periode_akhir->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div class="font-bold">{{ $pv->wbsItem->kode_wbs }} — {{ $pv->wbsItem->nama }}</div>
                            <div class="text-slate-500">Periode: {{ $pv->volume_periode }} • Kumulatif: {{ $pv->volume_kumulatif }}</div>
                        </td>
                        <td class="text-xs font-bold text-emerald-700">{{ $pv->persen_progres_item }}%</td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($pv->status) }}</span></td>
                        <td class="text-right">
                            @if($pv->status === 'submitted' && auth()->user()?->hasPermission('execution.verify'))
                                <form method="POST" action="{{ route('execution.progress.approve', $pv) }}" class="flex justify-end gap-1">
                                    @csrf
                                    <button type="submit" name="decision" value="approved" class="btn-mint !py-1 !px-2.5 text-xs">Approve</button>
                                    <button type="submit" name="decision" value="rejected" class="btn-outline !py-1 !px-2.5 text-xs text-red-600">Tolak</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada verifikasi progres fisik.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $verifications->links() }}</div>
    </div>
</div>
@endsection
