@extends('layouts.admin')

@section('title', 'Laporan Arus Material')
@section('subtitle', 'Rekapitulasi keluar masuk material logistik')

@section('content')
<div class="card p-5 sm:p-6 mb-6 bg-white border-2 border-[#E2E8F0]">
    <form method="GET" class="flex flex-col sm:flex-row sm:items-end gap-3.5">
        <div>
            <label class="form-label text-xs">Dari Tanggal</label>
            <input type="date" name="tanggal_dari" value="{{ $dari }}" class="form-input text-xs font-semibold">
        </div>
        <div>
            <label class="form-label text-xs">Sampai Tanggal</label>
            <input type="date" name="tanggal_sampai" value="{{ $sampai }}" class="form-input text-xs font-semibold">
        </div>
        <div class="flex-1 min-w-[180px]">
            <label class="form-label text-xs">Filter Material (opsional)</label>
            <select name="material_id" class="form-select text-xs font-semibold">
                <option value="">Semua material</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" @selected(request('material_id') == $material->id)>{{ $material->nama }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary text-white text-xs sm:text-sm font-bold px-5 py-2.5 rounded-xl shadow-[3px_3px_0px_#0F172A]">
            Terapkan Filter
        </button>
    </form>
</div>

<!-- 3 SUMMARY CARDS -->
<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <div class="card p-5 bg-[#ECFDF5] border-2 border-[#A7F3D0]">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#065F46] font-bold">Total Material Masuk</p>
                <p class="font-display font-bold text-3xl text-[#065F46] mt-1">+{{ number_format($ringkasan['total_masuk'], 0, ',', '.') }}</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#D1FAE5] border border-[#10B981] flex items-center justify-center text-[#059669]">
                @include('partials.icon', ['name'=>'truck', 'class'=>'w-5 h-5'])
            </div>
        </div>
    </div>
    <div class="card p-5 bg-[#FFF1F2] border-2 border-[#FECDD3]">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#9F1239] font-bold">Total Material Keluar</p>
                <p class="font-display font-bold text-3xl text-[#9F1239] mt-1">-{{ number_format($ringkasan['total_keluar'], 0, ',', '.') }}</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#FFE4E6] border border-[#F43F5E] flex items-center justify-center text-[#E11D48]">
                @include('partials.icon', ['name'=>'crane', 'class'=>'w-5 h-5'])
            </div>
        </div>
    </div>
    <div class="card p-5 bg-[#FFFBEB] border-2 border-[#FDE68A]">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#92400E] font-bold">Frekuensi Transaksi</p>
                <p class="font-display font-bold text-3xl text-[#0F172A] mt-1">{{ $ringkasan['transaksi'] }} kali</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#FEF3C7] border border-[#F59E0B] flex items-center justify-center text-[#B45309]">
                @include('partials.icon', ['name'=>'file-text', 'class'=>'w-5 h-5'])
            </div>
        </div>
    </div>
</div>

<!-- EXPORT BUTTONS -->
<div class="flex justify-end gap-2.5 mb-5">
    <a href="{{ route('laporan.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn-outline text-xs font-bold flex items-center gap-2 hover:bg-[#FFE8DF] hover:border-[#DC2626]">
        @include('partials.icon', ['name'=>'download','class'=>'w-4 h-4 text-[#DC2626]'])
        Unduh Dokumen PDF
    </a>
    <a href="{{ route('laporan.export', array_merge(request()->query(), ['format' => 'excel'])) }}" class="btn-outline text-xs font-bold flex items-center gap-2 hover:bg-[#D1FAE5] hover:border-[#10B981]">
        @include('partials.icon', ['name'=>'download','class'=>'w-4 h-4 text-[#10B981]'])
        Ekspor Lembar Excel
    </a>
</div>

<!-- TABLE MASUK -->
<div class="card table-wrap overflow-x-auto mb-6 bg-white">
    <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
        <span class="text-lg">📥</span>
        <h3 class="font-display font-bold text-[#0F172A] text-base">Tabel Material Masuk ({{ $dari }} s/d {{ $sampai }})</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Referensi</th>
                <th>Material</th>
                <th>Jumlah</th>
                <th>Supplier / Vendor</th>
                <th>Alokasi Proyek</th>
            </tr>
        </thead>
        <tbody>
            @forelse($masuk as $row)
                <tr>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $row->tanggal->format('d M Y') }}</td>
                    <td class="font-bold text-[#2563EB]">{{ $row->no_referensi }}</td>
                    <td class="font-bold text-[#0F172A]">{{ $row->material->nama }}</td>
                    <td>
                        <span class="badge bg-[#D1FAE5] text-[#065F46] border border-[#6EE7B7] font-bold">
                            +{{ $row->jumlah }} {{ $row->material->satuan }}
                        </span>
                    </td>
                    <td class="text-xs font-semibold text-[#0F172A]">{{ $row->supplier->nama }}</td>
                    <td class="text-xs text-[#64748B]">{{ optional($row->proyek)->nama ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-[#64748B] py-8">Tidak ada data material masuk pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- TABLE KELUAR -->
<div class="card table-wrap overflow-x-auto bg-white">
    <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
        <span class="text-lg">📤</span>
        <h3 class="font-display font-bold text-[#0F172A] text-base">Tabel Material Keluar ({{ $dari }} s/d {{ $sampai }})</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Referensi</th>
                <th>Material</th>
                <th>Jumlah</th>
                <th>Proyek Penerima</th>
            </tr>
        </thead>
        <tbody>
            @forelse($keluar as $row)
                <tr>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $row->tanggal->format('d M Y') }}</td>
                    <td class="font-bold text-[#2563EB]">{{ $row->no_referensi }}</td>
                    <td class="font-bold text-[#0F172A]">{{ $row->material->nama }}</td>
                    <td>
                        <span class="badge bg-[#FFE4E6] text-[#9F1239] border border-[#FDA4AF] font-bold">
                            -{{ $row->jumlah }} {{ $row->material->satuan }}
                        </span>
                    </td>
                    <td class="font-bold text-xs text-[#0F172A]">{{ $row->proyek->nama }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-[#64748B] py-8">Tidak ada data material keluar pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
