@extends('layouts.admin')

@section('title', 'Kategori Material')
@section('subtitle', 'Kelola klasifikasi dan kelompok material')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Data Material', 'url' => route('data-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('master.material.view') || auth()->user()?->hasPermission('master.material.manage')],
    ['label' => 'Kategori Material', 'url' => route('kategori-material.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('master.category.view') || auth()->user()?->hasPermission('master.category.manage')],
    ['label' => 'Supplier / Vendor', 'url' => route('data-supplier.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('master.supplier.view') || auth()->user()?->hasPermission('master.supplier.manage')],
]])
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <form method="GET" class="w-full sm:w-auto">
        <div class="flex items-center gap-2 bg-white border-2 border-[#E2E8F0] focus-within:border-[#DC2626] rounded-xl px-3.5 py-2 w-full sm:w-64 shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
            @include('partials.icon', ['name'=>'search','class'=>'w-4 h-4 text-[#DC2626]'])
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama kategori…" class="bg-transparent text-xs font-semibold outline-none w-full placeholder:text-[#A89C94] text-[#0F172A]">
        </div>
    </form>
    <a href="{{ route('kategori-material.create') }}" class="sm:ml-auto btn-primary text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl flex items-center justify-center gap-2 shrink-0">
        @include('partials.icon', ['name'=>'plus','class'=>'w-4 h-4'])
        Tambah Kategori Baru
    </a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Nama Kategori</th>
                <th>Deskripsi</th>
                <th>Jumlah Material Terdata</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kategoris as $kategori)
                <tr>
                    <td class="font-bold">
                        <a href="{{ route('kategori-material.show', $kategori) }}" class="text-[#0F172A] hover:text-[#DC2626] transition flex items-center gap-1.5">
                            <span>🏷️</span>
                            <span>{{ $kategori->nama }}</span>
                        </a>
                    </td>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $kategori->deskripsi ?: '—' }}</td>
                    <td>
                        <span class="badge bg-[#FCE7F3] text-[#9D174D] border border-[#FBCFE8]">
                            {{ $kategori->materials_count }} material
                        </span>
                    </td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('kategori-material.edit', $kategori) }}" class="btn-outline !py-1.5 !px-3 text-xs">Ubah</a>
                            <form method="POST" action="{{ route('kategori-material.destroy', $kategori) }}" onsubmit="return confirm('Hapus kategori {{ $kategori->nama }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-outline !py-1.5 !px-3 text-xs hover:!text-[#DC2626] hover:!border-[#DC2626]/40">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-[#64748B] py-8">
                        <span class="text-2xl block mb-1">🏷️</span>
                        Belum ada kategori material yang dibuat.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination-wrap mt-4">
    {{ $kategoris->links() }}
</div>
@endsection
