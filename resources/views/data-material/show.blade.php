@extends('layouts.admin')

@section('title', 'Detail Material')
@section('subtitle', $material->nama)

@section('content')
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card p-5 bg-[#FFFBEB] border-2 border-[#FDE68A]">
        <p class="text-[11px] uppercase tracking-wider text-[#92400E] font-bold">Kode Material</p>
        <p class="font-display font-bold text-xl text-[#0F172A] mt-1">{{ $material->kode_material }}</p>
    </div>
    <div class="card p-5 bg-[#FCE7F3] border-2 border-[#FBCFE8]">
        <p class="text-[11px] uppercase tracking-wider text-[#9D174D] font-bold">Kategori</p>
        <p class="font-display font-bold text-xl text-[#0F172A] mt-1">{{ $material->kategori->nama }}</p>
    </div>
    <div class="card p-5 {{ $material->is_menipis ? 'bg-[#FEF3C7] border-2 border-[#FDE047]' : 'bg-[#ECFDF5] border-2 border-[#A7F3D0]' }}">
        <p class="text-[11px] uppercase tracking-wider {{ $material->is_menipis ? 'text-[#854D0E]' : 'text-[#065F46]' }} font-bold">Stok Gudang</p>
        <p class="font-display font-bold text-xl {{ $material->is_menipis ? 'text-[#854D0E]' : 'text-[#065F46]' }} mt-1">
            {{ $material->stok }} {{ $material->satuan }}
        </p>
    </div>
    <div class="card p-5 bg-[#EFF6FF] border-2 border-[#BFDBFE]">
        <p class="text-[11px] uppercase tracking-wider text-[#1D4ED8] font-bold">Estimasi Harga Satuan</p>
        <p class="font-display font-bold text-xl text-[#0F172A] mt-1">Rp {{ number_format($material->harga, 0, ',', '.') }}</p>
    </div>
</div>

<div class="card p-6 mb-6 bg-white">
    <h3 class="font-display font-bold text-[#0F172A] text-base mb-2">Deskripsi Material</h3>
    <p class="text-sm font-medium text-[#64748B]">{{ $material->deskripsi ?: 'Tidak ada deskripsi tambahan untuk material ini.' }}</p>
    <div class="mt-4 flex gap-2">
        <a href="{{ route('data-material.edit', $material) }}" class="btn-primary text-white text-xs font-bold px-4 py-2 rounded-xl">Ubah Data Material</a>
        <a href="{{ route('data-material.index') }}" class="btn-outline text-xs font-bold">Kembali ke Daftar</a>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
            <span>📥</span>
            <h3 class="font-display font-bold text-[#0F172A] text-base">Riwayat Penerimaan (Masuk)</h3>
        </div>
        <table>
            <thead><tr><th>Tanggal</th><th>Jumlah</th><th>Supplier</th></tr></thead>
            <tbody>
                @forelse($material->materialMasuks as $item)
                    <tr>
                        <td class="text-xs font-semibold text-[#64748B]">{{ $item->tanggal->format('d M Y') }}</td>
                        <td class="font-bold text-[#065F46]">+{{ $item->jumlah }} {{ $material->satuan }}</td>
                        <td class="text-xs font-semibold text-[#0F172A]">{{ $item->supplier->nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-[#64748B] py-6 text-xs">Belum ada riwayat transaksi masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
            <span>📤</span>
            <h3 class="font-display font-bold text-[#0F172A] text-base">Riwayat Distribusi (Keluar)</h3>
        </div>
        <table>
            <thead><tr><th>Tanggal</th><th>Jumlah</th><th>Proyek</th></tr></thead>
            <tbody>
                @forelse($material->materialKeluars as $item)
                    <tr>
                        <td class="text-xs font-semibold text-[#64748B]">{{ $item->tanggal->format('d M Y') }}</td>
                        <td class="font-bold text-[#9F1239]">-{{ $item->jumlah }} {{ $material->satuan }}</td>
                        <td class="text-xs font-semibold text-[#0F172A]">{{ $item->proyek->nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-[#64748B] py-6 text-xs">Belum ada riwayat transaksi keluar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
