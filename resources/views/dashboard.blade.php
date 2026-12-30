@extends('layouts.admin')

@section('title', 'Dashboard')
@section('subtitle', 'Monitoring logistik material — ' . now()->translatedFormat('l, d F Y'))

@section('content')
@php
    $stats = $stats ?? [
        'total_material'   => 0,
        'masuk_hari_ini'   => 0,
        'keluar_hari_ini'  => 0,
        'stok_menipis'     => 0,
    ];
    $chartLabels = $chartLabels ?? [];
    $chartMasuk  = $chartMasuk  ?? [];
    $chartKeluar = $chartKeluar ?? [];
    $lowStock    = $lowStock    ?? [];
    $proyekAktif = $proyekAktif ?? [];
    $riwayat     = $riwayat     ?? [];
@endphp

<!-- WELCOME BANNER (MODERN ARCHITECTURAL & LOGISTICS PRECISION) -->
<div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-r from-white via-slate-50 to-red-50/20 p-6 sm:p-7 mb-7 shadow-xs">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative z-10">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-bold text-slate-800 mb-2.5 shadow-2xs">
                <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                <span>Pusat Logistik &amp; Material Kontraktor</span>
                <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span>
            </div>
            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 tracking-tight flex items-center gap-2.5">
                <span>Halo, Semangat Membangun Hari Ini!</span>
                <img src="{{ asset('images/tagamon-logo.png') }}" alt="Logo Tagamon Artha" class="w-7 h-7 inline-block object-contain">
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 font-medium mt-1 max-w-xl">
                Pantau pengadaan material, stok semen &amp; besi proyek, armada supplier, serta alokasi ke lapangan secara akurat dan tepat waktu.
            </p>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ url('/material-masuk/create') }}" class="btn-primary text-xs sm:text-sm flex items-center gap-2">
                @include('partials.icon', ['name'=>'truck','class'=>'w-4 h-4 text-white'])
                Catat Masuk
            </a>
            <a href="{{ url('/material-keluar/create') }}" class="btn-dark text-xs sm:text-sm flex items-center gap-2">
                @include('partials.icon', ['name'=>'crane','class'=>'w-4 h-4 text-white'])
                Catat Keluar
            </a>
        </div>
    </div>
</div>

<!-- 4 MODERN INDUSTRIAL METRIC CARDS -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-7">

    <!-- Card 1: Total Material (Warm Amber Spec) -->
    <div class="card p-5 relative overflow-hidden bg-white border border-slate-200 hover:border-amber-300">
        <div class="flex items-start justify-between">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold uppercase tracking-wider mb-2">
                    📦 SPEC-MAT-01 • Total Ragam
                </span>
                <p class="font-display font-extrabold text-3xl sm:text-4xl text-slate-900 mt-1">{{ $stats['total_material'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700 text-xl shadow-xs">
                🧱
            </div>
        </div>
        <div class="spec-divider mt-4 pt-3 flex items-center justify-between text-xs font-semibold text-slate-500">
            <span class="flex items-center gap-1.5">
                <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                <span>Varian material gudang</span>
            </span>
            <span class="text-amber-700 font-bold">Aktif</span>
        </div>
    </div>

    <!-- Card 2: Masuk Hari Ini (Receiving Green Spec) -->
    <div class="card p-5 relative overflow-hidden bg-white border border-slate-200 hover:border-emerald-300">
        <div class="flex items-start justify-between">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold uppercase tracking-wider mb-2">
                    📥 DISPATCH-IN • Masuk Hari Ini
                </span>
                <p class="font-display font-extrabold text-3xl sm:text-4xl text-emerald-700 mt-1">{{ $stats['masuk_hari_ini'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700 text-xl shadow-xs">
                🚚
            </div>
        </div>
        <div class="spec-divider mt-4 pt-3 flex items-center justify-between text-xs font-semibold text-slate-500">
            <span class="flex items-center gap-1.5">
                <span class="text-emerald-600 font-bold">▪</span>
                <span>Penerimaan armada vendor</span>
            </span>
            <span class="text-emerald-700 font-bold">Tervalidasi</span>
        </div>
    </div>

    <!-- Card 3: Keluar Hari Ini (Outflow Rose Spec) -->
    <div class="card p-5 relative overflow-hidden bg-white border border-slate-200 hover:border-red-300">
        <div class="flex items-start justify-between">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-md bg-red-50 border border-red-200 text-red-800 text-[10px] font-bold uppercase tracking-wider mb-2">
                    📤 DISPATCH-OUT • Keluar Hari Ini
                </span>
                <p class="font-display font-extrabold text-3xl sm:text-4xl text-red-600 mt-1">{{ $stats['keluar_hari_ini'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-red-50 border border-red-200 flex items-center justify-center text-red-600 text-xl shadow-xs">
                🏗️
            </div>
        </div>
        <div class="spec-divider mt-4 pt-3 flex items-center justify-between text-xs font-semibold text-slate-500">
            <span class="flex items-center gap-1.5">
                <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                <span>Distribusi ke site proyek</span>
            </span>
            <span class="text-red-600 font-bold">Terkirim</span>
        </div>
    </div>

    <!-- Card 4: Stok Menipis (Safety Warning Spec) -->
    <div class="card p-5 relative overflow-hidden bg-white border border-slate-200 hover:border-amber-400">
        <div class="flex items-start justify-between">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-md bg-amber-50 border border-amber-300 text-amber-900 text-[10px] font-bold uppercase tracking-wider mb-2">
                    ⚠️ STOCK-ALERT • Stok Menipis
                </span>
                <p class="font-display font-extrabold text-3xl sm:text-4xl text-amber-600 mt-1">{{ $stats['stok_menipis'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-300 flex items-center justify-center text-amber-700 text-xl shadow-xs">
                🚧
            </div>
        </div>
        <div class="spec-divider mt-4 pt-3 flex items-center justify-between text-xs font-semibold text-slate-500">
            <span class="flex items-center gap-1.5">
                <span class="text-amber-500 font-bold">▪</span>
                <span>Batas minimum inventaris</span>
            </span>
            <span class="text-amber-700 font-bold">Segera PO</span>
        </div>
    </div>

</div>

@if(session('demo_sprint') === '2')
<!-- SPRINT 2 DEMO SCOPE BANNER -->
<div class="card p-5 bg-white border-2 border-amber-200 mb-7">
    <div class="flex items-center justify-between flex-wrap gap-3 mb-4 pb-3 border-b border-slate-100">
        <div>
            <span class="badge bg-amber-100 text-amber-900 border border-amber-300 text-[10px] mb-1">PRESENTASI PROGRESS SPRINT 2 — KELOMPOK 22</span>
            <h3 class="font-display font-extrabold text-sm sm:text-base text-slate-900">Ringkasan Modul Sprint 1 &amp; Sprint 2 (Proyek, RAB, Pengadaan &amp; Multi-Gudang)</h3>
            <p class="text-xs text-slate-500">Fokus demo: Autentikasi RBAC/PBAC, Kontrak Proyek, WBS/BOQ/RAB/Gantt, Alur MR &rarr; PO &rarr; GRN/QC, serta Mutasi Stok &amp; Reversal</p>
        </div>
        <a href="{{ url('/dashboard?demo_sprint=all') }}" class="btn-outline !py-1.5 !px-3 text-xs">Tampilkan Semua Fitur</a>
    </div>
    @if(isset($executive))
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
            <span class="text-[10px] font-bold uppercase text-slate-500 block">Proyek Aktif</span>
            <strong class="text-slate-900 text-sm">{{ $executive['active_projects_count'] }} Proyek</strong>
        </div>
        <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-200">
            <span class="text-[10px] font-bold uppercase text-blue-700 block">RAB Approved</span>
            <strong class="text-blue-900 text-sm">Rp {{ number_format($executive['total_budget'], 0, ',', '.') }}</strong>
        </div>
        <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200">
            <span class="text-[10px] font-bold uppercase text-amber-700 block">Open Commitment PO</span>
            <strong class="text-amber-900 text-sm">Rp {{ number_format($executive['total_commitment'], 0, ',', '.') }}</strong>
        </div>
        <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
            <span class="text-[10px] font-bold uppercase text-emerald-700 block">Antrean Approval</span>
            <strong class="text-emerald-900 text-sm">{{ $executive['pending_approvals'] }} Dokumen Pending</strong>
        </div>
    </div>
    @endif
</div>
@elseif(isset($executive))
<!-- EXECUTIVE CROSS-DOMAIN ICMS SUMMARY -->
<div class="card p-5 bg-white border border-slate-200 mb-7">
    <div class="flex items-center justify-between flex-wrap gap-2 mb-4 pb-3 border-b border-slate-100">
        <div>
            <h3 class="font-display font-extrabold text-sm sm:text-base text-slate-900">Ringkasan Eksekutif ICMS (Real-Time Database)</h3>
            <p class="text-xs text-slate-500">Integrasi proyek, anggaran RAB, komitmen PO, alat berat, persetujuan, dan K3/NCR</p>
        </div>
        <span class="badge bg-slate-100 text-slate-700 text-[11px]">{{ $executive['active_projects_count'] }} Proyek Aktif</span>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3 text-xs">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
            <span class="text-[10px] font-bold uppercase text-slate-500 block">Nilai Kontrak</span>
            <strong class="text-slate-900 text-sm">Rp {{ number_format($executive['total_contract_value'], 0, ',', '.') }}</strong>
        </div>
        <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-200">
            <span class="text-[10px] font-bold uppercase text-blue-700 block">RAB Approved</span>
            <strong class="text-blue-900 text-sm">Rp {{ number_format($executive['total_budget'], 0, ',', '.') }}</strong>
        </div>
        <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200">
            <span class="text-[10px] font-bold uppercase text-amber-700 block">Open Commitment</span>
            <strong class="text-amber-900 text-sm">Rp {{ number_format($executive['total_commitment'], 0, ',', '.') }}</strong>
        </div>
        <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
            <span class="text-[10px] font-bold uppercase text-emerald-700 block">Biaya Aktual</span>
            <strong class="text-emerald-900 text-sm">Rp {{ number_format($executive['total_actual_cost'], 0, ',', '.') }}</strong>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
            <span class="text-[10px] font-bold uppercase text-slate-500 block">Alat Berat Aktif</span>
            <strong class="text-slate-900 text-sm">{{ $executive['assigned_equipments'] }} / {{ $executive['total_equipments'] }} Unit</strong>
        </div>
        <div class="p-3 rounded-xl bg-red-50/60 border border-red-200">
            <span class="text-[10px] font-bold uppercase text-red-700 block">Approval &amp; NCR</span>
            <strong class="text-red-900 text-sm">{{ $executive['pending_approvals'] }} Approval • {{ $executive['open_ncrs'] }} NCR</strong>
        </div>
    </div>
</div>
@endif

<!-- CHART + LOW STOCK -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-7">

    <!-- WEEKLY FLOW CHART -->
    <div class="card p-5 sm:p-6 xl:col-span-2 bg-[#FFFFFF]">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-3 border-b border-[#E2E8F0]">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-lg">📊</span>
                    <h3 class="font-display font-extrabold text-[#0F172A] text-base sm:text-lg">Arus Material Mingguan</h3>
                </div>
                <p class="text-xs font-semibold text-[#64748B] mt-0.5">Perbandingan material masuk vs keluar 7 hari terakhir</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-bold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[#065F46]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    Masuk
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FEF2F2] border border-[#FECACA] text-[#991B1B]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#DC2626]"></span>
                    Keluar
                </span>
            </div>
        </div>
        <div class="relative">
            <canvas id="flowChart" height="135"></canvas>
        </div>
    </div>

    <!-- LOW STOCK LIST -->
    <div class="card p-5 sm:p-6 bg-[#FFFFFF]">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2E8F0]">
            <div class="flex items-center gap-2">
                <span class="text-lg">🚨</span>
                <h3 class="font-display font-extrabold text-[#0F172A] text-base">Peringatan Stok</h3>
            </div>
            <a href="{{ url('/stok-material?status=menipis') }}" class="text-xs font-bold text-[#DC2626] hover:underline flex items-center gap-1">
                Semua @include('partials.icon', ['name'=>'chevron-right','class'=>'w-3.5 h-3.5'])
            </a>
        </div>

        <div class="space-y-3.5">
            @forelse($lowStock as $item)
                @php $pct = min(100, round(($item['sisa'] / max($item['min'],1)) * 100)); @endphp
                <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
                    <div class="flex justify-between items-center text-xs mb-1.5">
                        <span class="font-bold text-[#0F172A]">{{ $item['nama'] }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 font-extrabold text-[11px]">
                            {{ $item['sisa'] }} / {{ $item['min'] }} {{ $item['satuan'] }}
                        </span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                        <div class="h-full rounded-full bg-[#F59E0B]" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <div class="text-center py-6">
                    <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-10 h-10 mx-auto block mb-2 object-contain opacity-80">
                    <p class="text-xs font-extrabold text-[#10B981]">Semua stok material dalam kondisi aman!</p>
                    <p class="text-[11px] font-semibold text-[#64748B] mt-1">Tidak ada material yang menyentuh batas kritis.</p>
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- RECENT TRANSACTIONS + ACTIVE PROJECTS -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-7">

    <!-- RECENT TRANSACTIONS TABLE -->
    <div class="card p-5 sm:p-6 xl:col-span-2 bg-[#FFFFFF]">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2E8F0]">
            <div class="flex items-center gap-2">
                <span class="text-lg">📋</span>
                <h3 class="font-display font-extrabold text-[#0F172A] text-base sm:text-lg">Riwayat Mutasi Terkini</h3>
            </div>
            <a href="{{ url('/laporan') }}" class="text-xs font-bold text-[#DC2626] hover:underline flex items-center gap-1">
                Buka Laporan @include('partials.icon', ['name'=>'chevron-right','class'=>'w-3.5 h-3.5'])
            </a>
        </div>

        <div class="overflow-x-auto -mx-5 sm:-mx-6 table-wrap">
            <table class="w-full text-sm min-w-[560px]">
                <thead>
                    <tr>
                        <th>Tipe</th>
                        <th>Material</th>
                        <th>Jumlah</th>
                        <th>Proyek / Rekanan</th>
                        <th class="text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $row)
                        <tr>
                            <td>
                                @if($row['tipe'] === 'masuk')
                                    <span class="inline-flex items-center gap-1.5 text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-md text-xs font-bold">
                                        @include('partials.icon', ['name'=>'arrow-down-circle','class'=>'w-3.5 h-3.5 text-emerald-600']) Masuk
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-red-800 bg-red-50 border border-red-200 px-2.5 py-0.5 rounded-md text-xs font-bold">
                                        @include('partials.icon', ['name'=>'arrow-up-circle','class'=>'w-3.5 h-3.5 text-red-600']) Keluar
                                    </span>
                                @endif
                            </td>
                            <td class="font-bold text-[#0F172A]">{{ $row['material'] }}</td>
                            <td><span class="px-2.5 py-0.5 rounded-md bg-slate-50 border border-slate-200 font-bold text-xs text-[#0F172A]">{{ $row['jumlah'] }}</span></td>
                            <td class="font-semibold text-[#475569]">{{ $row['proyek'] }}</td>
                            <td class="font-medium text-xs text-[#64748B] text-right">{{ $row['waktu'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center">
                                <span class="text-2xl block mb-1">📦</span>
                                <p class="text-xs font-bold text-[#64748B]">Belum ada data mutasi material yang tercatat.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ACTIVE PROJECTS PROGRESS -->
    <div class="card p-5 sm:p-6 bg-[#FFFFFF]">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2E8F0]">
            <div class="flex items-center gap-2">
                <span class="text-lg">🏗️</span>
                <h3 class="font-display font-extrabold text-[#0F172A] text-base">Proyek Aktif</h3>
            </div>
            <a href="{{ url('/data-proyek') }}" class="text-xs font-bold text-[#DC2626] hover:underline flex items-center gap-1">
                Kelola @include('partials.icon', ['name'=>'chevron-right','class'=>'w-3.5 h-3.5'])
            </a>
        </div>

        <div class="space-y-3.5">
            @forelse($proyekAktif as $p)
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex justify-between items-center text-xs mb-1.5">
                        <span class="font-bold text-slate-800 truncate max-w-[160px]">{{ $p['nama'] }}</span>
                        <span class="font-extrabold text-xs text-emerald-700">{{ $p['progress'] }}%</span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                        <div class="h-full rounded-full bg-[#10B981]" style="width: {{ $p['progress'] }}%"></div>
                    </div>
                </div>
            @empty
                <div class="text-center py-6">
                    <span class="text-3xl block mb-2">🏖️</span>
                    <p class="text-xs font-bold text-[#64748B]">Belum ada proyek berstatus aktif.</p>
                    <a href="{{ url('/data-proyek/create') }}" class="inline-block mt-2 text-xs font-extrabold text-[#DC2626] hover:underline">+ Tambah Proyek Baru</a>
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- 6 MODERN QUICK ACCESS MODULE TILES -->
<div class="card p-5 sm:p-6 bg-[#FFFFFF] mb-4">
    <div class="flex items-center gap-2 mb-4">
        <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-4 h-4 object-contain">
        <h3 class="font-display font-extrabold text-[#0F172A] text-base">Akses Cepat Modul Logistik</h3>
        <span class="text-[#DC2626]">▪</span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        @foreach([
            ['icon'=>'brick', 'label'=>'Data Material', 'url'=>'/data-material', 'bg'=>'#FEFCE8', 'border'=>'#FEF08A', 'color'=>'#854D0E'],
            ['icon'=>'tag', 'label'=>'Kategori', 'url'=>'/kategori-material', 'bg'=>'#FDF2F8', 'border'=>'#FBCFE8', 'color'=>'#9D174D'],
            ['icon'=>'truck', 'label'=>'Supplier', 'url'=>'/data-supplier', 'bg'=>'#F0FDF4', 'border'=>'#BBF7D0', 'color'=>'#166534'],
            ['icon'=>'crane', 'label'=>'Data Proyek', 'url'=>'/data-proyek', 'bg'=>'#EFF6FF', 'border'=>'#BFDBFE', 'color'=>'#1E40AF'],
            ['icon'=>'layers', 'label'=>'Stok Material', 'url'=>'/stok-material', 'bg'=>'#F5F3FF', 'border'=>'#DDD6FE', 'color'=>'#5B21B6'],
            ['icon'=>'file-text', 'label'=>'Laporan', 'url'=>'/laporan', 'bg'=>'#FFF1F2', 'border'=>'#FECDD3', 'color'=>'#9F1239'],
        ] as $tile)
            <a href="{{ url($tile['url']) }}" class="flex flex-col items-center gap-2.5 p-4 rounded-xl border transition hover:-translate-y-1 hover:shadow-md text-center" style="background-color: {{ $tile['bg'] }}; border-color: {{ $tile['border'] }};">
                <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 flex items-center justify-center shadow-2xs" style="color: {{ $tile['color'] }};">
                    @include('partials.icon', ['name'=>$tile['icon'], 'class'=>'w-5 h-5'])
                </div>
                <span class="text-xs font-bold text-[#0F172A]">{{ $tile['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>

<!-- CHART SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('flowChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'Masuk',
                    data: @json($chartMasuk),
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    tension: 0.35,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: '#10B981',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    borderWidth: 2.5,
                },
                {
                    label: 'Keluar',
                    data: @json($chartKeluar),
                    borderColor: '#DC2626',
                    backgroundColor: 'rgba(220, 38, 38, 0.08)',
                    tension: 0.35,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: '#DC2626',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    borderWidth: 2.5,
                },
            ]
        },
        options: {
            responsive: true,
            plugins: { 
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    titleFont: { family: 'Helvetica, Arial, sans-serif', size: 12, weight: 'bold' },
                    bodyFont: { family: 'Helvetica, Arial, sans-serif', size: 12 },
                    padding: 10,
                    cornerRadius: 8,
                }
            },
            scales: {
                x: { 
                    grid: { display: false }, 
                    ticks: { color: '#64748B', font: { family: 'Helvetica, Arial, sans-serif', weight: '600', size: 11 } } 
                },
                y: { 
                    grid: { color: 'rgba(226, 232, 240, 0.8)' }, 
                    ticks: { color: '#64748B', font: { family: 'Helvetica, Arial, sans-serif', weight: '600', size: 11 } }, 
                    beginAtZero: true 
                }
            }
        }
    });
});
</script>
@endsection
