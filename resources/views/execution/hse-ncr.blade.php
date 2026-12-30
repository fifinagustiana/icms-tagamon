@extends('layouts.admin')

@section('title', 'Inspeksi HSE & Non-Conformance Report (NCR)')
@section('subtitle', 'Pengawasan keselamatan kerja (K3), temuan lapangan, dan tindak lanjut ketidaksesuaian mutu')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Daily Report', 'url' => route('execution.daily-reports.index'), 'active' => false, 'visible' => true],
    ['label' => 'Verifikasi Progres Fisik', 'url' => route('execution.progress.index'), 'active' => false, 'visible' => true],
    ['label' => 'Inspeksi K3 / HSE', 'url' => route('execution.hse-ncr.index'), 'active' => true, 'visible' => true],
]])
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <!-- HSE FORM -->
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Catat Inspeksi HSE / K3</h3>
        <form method="POST" action="{{ route('execution.hse.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($proyeks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
                <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="lokasi_area" placeholder="Area Lokasi (cth. Jembatan Pier 2)" class="form-input !py-1.5 text-xs" required>
                <select name="status" class="form-select !py-1.5 text-xs" required>
                    <option value="safe">Safe (Aman)</option>
                    <option value="needs_attention">Needs Attention</option>
                    <option value="critical">Critical Hazard</option>
                </select>
            </div>
            <input type="text" name="deskripsi_temuan" placeholder="Temuan K3 (opsional, cth. Pekerja tanpa full-body harness)" class="form-input !py-1.5 text-xs">
            <div class="grid grid-cols-2 gap-2">
                <select name="tingkat_risiko" class="form-select !py-1.5 text-xs">
                    <option value="low">Risiko Low</option>
                    <option value="medium">Risiko Medium</option>
                    <option value="high">Risiko High</option>
                    <option value="critical">Risiko Critical</option>
                </select>
                <button type="submit" class="btn-dark text-xs">Simpan Inspeksi HSE</button>
            </div>
        </form>
    </div>

    <!-- NCR FORM -->
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Buka Non-Conformance Report (NCR)</h3>
        <form method="POST" action="{{ route('execution.ncr.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                    @foreach($proyeks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
                <select name="severity" class="form-select !py-1.5 text-xs" required>
                    <option value="minor">Minor</option>
                    <option value="major">Major</option>
                    <option value="critical">Critical</option>
                </select>
            </div>
            <input type="text" name="judul" placeholder="Judul Ketidaksesuaian (cth. Slump beton tidak memenuhi spek)" class="form-input !py-1.5 text-xs" required>
            <textarea name="temuan" rows="2" placeholder="Detail temuan ketidaksesuaian..." class="form-textarea text-xs" required></textarea>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="target_selesai" class="form-input !py-1.5 text-xs">
                <button type="submit" class="btn-primary text-xs">Buka NCR Baru</button>
            </div>
        </form>
    </div>
</div>

<!-- TABLES -->
<div class="grid lg:grid-cols-2 gap-6">
    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-4 border-b border-slate-200 font-display font-bold text-sm">Riwayat Inspeksi HSE</div>
        <table>
            <thead><tr><th>No. HSE &amp; Area</th><th>Status</th><th>Temuan</th></tr></thead>
            <tbody>
                @forelse($inspections as $ins)
                    <tr>
                        <td class="text-xs">
                            <strong class="font-mono">{{ $ins->no_hse }}</strong>
                            <div>{{ $ins->lokasi_area }} ({{ $ins->proyek->nama }})</div>
                        </td>
                        <td><span class="badge bg-slate-100 text-[10px]">{{ strtoupper($ins->status) }}</span></td>
                        <td class="text-xs">
                            @forelse($ins->findings as $f)
                                <div class="mb-1">
                                    {{ $f->deskripsi }}
                                    @if(!$f->is_resolved)
                                        <form method="POST" action="{{ route('execution.hse.findings.resolve', $f) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-emerald-700 font-bold hover:underline ml-1">Selesaikan</button>
                                        </form>
                                    @else
                                        <span class="text-emerald-600 font-bold">(Resolved)</span>
                                    @endif
                                </div>
                            @empty
                                <span class="text-slate-400">Tidak ada temuan</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-6 text-xs text-slate-400">Belum ada inspeksi HSE.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-4 border-b border-slate-200 font-display font-bold text-sm">Daftar Non-Conformance Report (NCR)</div>
        <table>
            <thead><tr><th>No. NCR &amp; Judul</th><th>Severity</th><th>Status &amp; Tindak Lanjut</th></tr></thead>
            <tbody>
                @forelse($ncrs as $n)
                    <tr>
                        <td class="text-xs">
                            <strong class="font-mono text-red-700">{{ $n->no_ncr }}</strong>
                            <div class="font-bold">{{ $n->judul }}</div>
                            <div class="text-slate-500">{{ $n->proyek->nama }}</div>
                        </td>
                        <td><span class="badge bg-red-50 text-red-700 text-[10px]">{{ strtoupper($n->severity) }}</span></td>
                        <td class="text-xs">
                            <form method="POST" action="{{ route('execution.ncr.status', $n) }}" class="flex items-center gap-1.5">
                                @csrf @method('PATCH')
                                <select name="status" class="form-select !py-1 !px-2 text-[11px]">
                                    <option value="open" @selected($n->status==='open')>Open</option>
                                    <option value="in_progress" @selected($n->status==='in_progress')>In Progress</option>
                                    <option value="closed" @selected($n->status==='closed')>Closed</option>
                                    @if(auth()->user()?->hasPermission('execution.verify'))
                                        <option value="verified" @selected($n->status==='verified')>Verified</option>
                                    @endif
                                </select>
                                @if($n->status !== 'verified')
                                    <button type="submit" class="btn-outline !py-1 !px-2 text-[11px]">Update</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-6 text-xs text-slate-400">Belum ada NCR.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
