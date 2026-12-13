@extends('layouts.admin')

@section('title', 'Detail Kategori')
@section('subtitle', $kategori->nama)

@section('content')
<div class="card p-6 mb-6 bg-white border-2 border-[#E2E8F0]">
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-2xl">🏷️</span>
                <h2 class="font-display font-bold text-2xl text-[#0F172A]">{{ $kategori->nama }}</h2>
            </div>
            <p class="text-xs font-semibold text-[#64748B] mt-1">{{ $kategori->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('kategori-material.edit', $kategori) }}" class="btn-primary text-white text-xs font-bold px-4 py-2 rounded-xl">Ubah Kategori</a>
            <a href="{{ route('kategori-material.index') }}" class="btn-outline text-xs font-bold">Kembali</a>
        </div>
    </div>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
        <span>🧱</span>
        <h3 class="font-display font-bold text-[#0F172A] text-base">Material dalam Kategori Ini</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Material</th>
                <th>Satuan</th>
                <th>Stok Gudang</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kategori->materials as $material)
                <tr>
                    <td class="font-bold text-[#64748B]">{{ $material->kode_material }}</td>
                    <td class="font-bold text-[#0F172A]">
                        <a href="{{ route('data-material.show', $material) }}" class="hover:text-[#DC2626]">{{ $material->nama }}</a>
                    </td>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $material->satuan }}</td>
                    <td class="font-bold text-[#065F46]">{{ $material->stok }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-[#64748B] py-8 text-xs">Belum ada material yang didaftarkan pada kategori ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
