@extends('layouts.admin')

@section('title', 'Detail Material Keluar')
@section('subtitle', $item->no_referensi)

@section('content')
<div class="card p-6 sm:p-7 max-w-xl bg-white border-2 border-[#E2E8F0]">
    <div class="flex items-center justify-between mb-5 pb-3 border-b-2 border-[#F3ECE1]">
        <span class="badge bg-[#FFE4E6] text-[#9F1239] border border-[#FDA4AF] font-bold">
            @include('partials.icon', ['name'=>'crane','class'=>'w-4 h-4 text-[#F43F5E]'])
            Pengeluaran Material
        </span>
        <span class="text-xs font-bold text-[#2563EB] bg-[#EFF6FF] px-2.5 py-1 rounded-full border border-[#BFDBFE]">
            {{ $item->no_referensi }}
        </span>
    </div>

    <dl class="space-y-3.5 text-xs font-semibold">
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Nama Material</dt><dd class="font-bold text-[#0F172A] text-sm">{{ $item->material->nama }}</dd></div>
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Jumlah Keluar</dt><dd class="font-bold text-[#9F1239] text-sm">-{{ $item->jumlah }} {{ $item->material->satuan }}</dd></div>
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Proyek Penerima</dt><dd class="font-bold text-[#0F172A]">{{ $item->proyek->nama }}</dd></div>
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Tanggal Keluar</dt><dd class="font-bold text-[#0F172A]">{{ $item->tanggal->format('d M Y') }}</dd></div>
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Gudang Asal</dt><dd class="font-bold text-[#0F172A]">{{ $item->warehouse->nama ?? 'Gudang Pusat Bandung' }}</dd></div>
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Harga Satuan (Snapshot)</dt><dd class="font-bold text-[#0F172A]">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</dd></div>
        <div class="flex justify-between py-1 border-b border-[#F9F5EE]"><dt class="text-[#64748B]">Status Dokumen</dt><dd class="font-bold text-[#0F172A]">{{ strtoupper($item->status ?? 'POSTED') }}</dd></div>
        <div class="flex justify-between py-1"><dt class="text-[#64748B]">Operator Pencatat</dt><dd class="font-bold text-[#0F172A]">{{ optional($item->user)->name ?? 'Admin' }}</dd></div>
    </dl>

    @if($item->keterangan)
        <div class="ticket-notch h-4 -mx-6 mt-4 border-t-2 border-dashed border-[#E2E8F0]"></div>
        <div class="pt-3">
            <span class="text-[10px] uppercase font-bold text-[#A89C94] tracking-wider block mb-1">Catatan Pengeluaran / Mandor</span>
            <p class="text-xs font-medium text-[#0F172A] bg-[#F8FAFC] p-3 rounded-xl border border-[#E2E8F0]">{{ $item->keterangan }}</p>
        </div>
    @endif

    @if(($item->status ?? 'posted') === 'posted' && auth()->user()?->hasPermission('logistics.reverse'))
        <form method="POST" action="{{ route('material-keluar.reverse', $item) }}" class="mt-5 pt-4 border-t border-slate-200 flex gap-2">
            @csrf
            <input type="text" name="reason" placeholder="Alasan reversal / pembatalan..." class="form-input !py-1.5 text-xs" required>
            <button type="submit" class="btn-primary !py-1.5 !px-3 text-xs shrink-0" onclick="return confirm('Lakukan transaksi pembalik (Reversal)?')">Reverse</button>
        </form>
    @endif

    <div class="mt-6 flex items-center gap-2">
        <span class="badge bg-slate-100 text-slate-700 border border-slate-200 text-xs">Terkunci ({{ strtoupper($item->status ?? 'POSTED') }})</span>
        <a href="{{ route('material-keluar.index') }}" class="btn-outline text-xs font-bold">Kembali ke Daftar</a>
    </div>
</div>
@endsection
