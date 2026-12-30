@extends('layouts.admin')

@section('title', 'Cost Control & Ringkasan Eksekutif')
@section('subtitle', 'Budget vs Open Commitments vs Actual Cost tanpa double-counting')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Cost Control Proyek', 'url' => route('finance.cost-control.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('finance.manage')],
    ['label' => 'Hutang Vendor (AP)', 'url' => route('finance.ap.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('finance.manage')],
    ['label' => 'Piutang & Termin (AR)', 'url' => route('finance.ar.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('finance.manage')],
]])
<!-- PORTFOLIO EXECUTIVE CARDS -->
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card p-4 bg-white">
        <span class="text-[10px] font-bold uppercase text-slate-500">Total Nilai Kontrak</span>
        <div class="font-display font-extrabold text-xl text-slate-900 mt-1">Rp {{ number_format($portfolio['total_contract_value'], 0, ',', '.') }}</div>
    </div>
    <div class="card p-4 bg-white">
        <span class="text-[10px] font-bold uppercase text-slate-500">Anggaran RAB Approved</span>
        <div class="font-display font-extrabold text-xl text-blue-700 mt-1">Rp {{ number_format($portfolio['total_budget'], 0, ',', '.') }}</div>
    </div>
    <div class="card p-4 bg-white">
        <span class="text-[10px] font-bold uppercase text-slate-500">Open Commitment (PO Aktif)</span>
        <div class="font-display font-extrabold text-xl text-amber-600 mt-1">Rp {{ number_format($portfolio['total_commitment'], 0, ',', '.') }}</div>
    </div>
    <div class="card p-4 bg-white">
        <span class="text-[10px] font-bold uppercase text-slate-500">Biaya Aktual (Actual Cost)</span>
        <div class="font-display font-extrabold text-xl text-emerald-700 mt-1">Rp {{ number_format($portfolio['total_actual_cost'], 0, ',', '.') }}</div>
    </div>
</div>

<!-- FILTER PROJECT & EXPORT -->
<div class="card p-5 bg-white mb-6 flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex items-center gap-2">
        <label class="text-xs font-bold text-slate-700">Pilih Proyek:</label>
        <select name="proyek_id" onchange="this.form.submit()" class="form-select !py-1.5 text-xs">
            @foreach($proyeks as $p)
                <option value="{{ $p->id }}" @selected($selectedProyek?->id === $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
    </form>

    @if($selectedProyek)
        <div class="flex gap-2">
            <a href="{{ route('finance.cost-control.export', [$selectedProyek, 'format' => 'pdf']) }}" class="btn-primary !py-1.5 text-xs">Ekspor PDF</a>
            <a href="{{ route('finance.cost-control.export', [$selectedProyek, 'format' => 'excel']) }}" class="btn-mint !py-1.5 text-xs">Ekspor Excel</a>
        </div>
    @endif
</div>

@if($summary)
    <div class="card table-wrap overflow-x-auto bg-white mb-6">
        <div class="p-4 border-b border-slate-200 flex justify-between items-center flex-wrap gap-2">
            <div>
                <h3 class="font-display font-bold text-base text-slate-900">Cost Control: {{ $summary['proyek']->nama }}</h3>
                <p class="text-xs text-slate-500">
                    Progres Fisik Resmi: <strong>{{ $summary['physical_progress'] }}%</strong> •
                    AP Outstanding: <strong class="text-red-600">Rp {{ number_format($summary['ap_outstanding'], 0, ',', '.') }}</strong> •
                    AR Outstanding: <strong class="text-emerald-700">Rp {{ number_format($summary['ar_outstanding'], 0, ',', '.') }}</strong>
                </p>
            </div>
            <span class="badge bg-slate-100 text-slate-800 text-xs">
                Sisa Anggaran: Rp {{ number_format($summary['remaining_budget'], 0, ',', '.') }}
            </span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Kategori Biaya</th>
                    <th>Budget (RAB)</th>
                    <th>Open Commitment</th>
                    <th>Actual Cost</th>
                    <th>Variance (Sisa)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary['by_category'] as $cat => $row)
                    <tr>
                        <td class="text-xs font-bold uppercase">{{ $cat }}</td>
                        <td class="text-xs">Rp {{ number_format($row['budget'], 0, ',', '.') }}</td>
                        <td class="text-xs text-amber-700 font-semibold">Rp {{ number_format($row['commitment'], 0, ',', '.') }}</td>
                        <td class="text-xs text-blue-700 font-bold">Rp {{ number_format($row['actual'], 0, ',', '.') }}</td>
                        <td class="text-xs font-bold {{ $row['variance'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            Rp {{ number_format($row['variance'], 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
                <tr class="bg-slate-50 font-bold">
                    <td class="text-xs">TOTAL PROYEK</td>
                    <td class="text-xs">Rp {{ number_format($summary['budget_total'], 0, ',', '.') }}</td>
                    <td class="text-xs text-amber-700">Rp {{ number_format($summary['commitment_total'], 0, ',', '.') }}</td>
                    <td class="text-xs text-blue-700">Rp {{ number_format($summary['actual_total'], 0, ',', '.') }}</td>
                    <td class="text-xs {{ $summary['remaining_budget'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                        Rp {{ number_format($summary['remaining_budget'], 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
@endif

<!-- COST CODES MASTER -->
<div class="card p-5 bg-white">
    <h3 class="font-display font-bold text-sm text-slate-900 mb-3">Master Cost Code</h3>
    <form method="POST" action="{{ route('finance.cost-codes.store') }}" class="grid sm:grid-cols-4 gap-2 mb-4">
        @csrf
        <input type="text" name="kode" placeholder="Kode (cth. CC-LAB-01)" class="form-input !py-1.5 text-xs" required>
        <input type="text" name="nama" placeholder="Nama Pos Biaya" class="form-input !py-1.5 text-xs" required>
        <select name="kategori" class="form-select !py-1.5 text-xs" required>
            <option value="material">Material</option>
            <option value="labor">Labor (Tenaga Kerja)</option>
            <option value="equipment">Equipment</option>
            <option value="subcon">Subcon</option>
            <option value="overhead">Overhead</option>
        </select>
        <button type="submit" class="btn-dark text-xs">+ Tambah Cost Code</button>
    </form>
    <div class="flex flex-wrap gap-2">
        @foreach($costCodes as $cc)
            <span class="badge bg-slate-100 text-slate-700 border border-slate-200 text-xs">{{ $cc->kode }} — {{ $cc->nama }} ({{ strtoupper($cc->kategori) }})</span>
        @endforeach
    </div>
</div>
@endsection
