@extends('layouts.admin')

@section('title', 'Data Supplier')
@section('subtitle', 'Kelola daftar vendor dan pemasok material konstruksi')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Data Material', 'url' => route('data-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('master.material.view') || auth()->user()?->hasPermission('master.material.manage')],
    ['label' => 'Kategori Material', 'url' => route('kategori-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('master.category.view') || auth()->user()?->hasPermission('master.category.manage')],
    ['label' => 'Supplier / Vendor', 'url' => route('data-supplier.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('master.supplier.view') || auth()->user()?->hasPermission('master.supplier.manage')],
]])
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <form method="GET" class="flex items-center gap-2 bg-white border-2 border-[#E2E8F0] focus-within:border-[#DC2626] rounded-xl px-3.5 py-2 w-full sm:w-72 shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
        @include('partials.icon', ['name'=>'search','class'=>'w-4 h-4 text-[#DC2626]'])
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama supplier / kontak…" class="bg-transparent text-xs font-semibold outline-none w-full placeholder:text-[#A89C94] text-[#0F172A]">
    </form>
    <a href="{{ route('data-supplier.create') }}" class="sm:ml-auto btn-primary text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl flex items-center justify-center gap-2">
        @include('partials.icon', ['name'=>'plus','class'=>'w-4 h-4'])
        Tambah Supplier Baru
    </a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Nama Perusahaan / Supplier</th>
                <th>Kontak Person</th>
                <th>Nomor Telepon</th>
                <th>Email Kantor</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($suppliers as $supplier)
                <tr>
                    <td class="font-bold">
                        <a href="{{ route('data-supplier.show', $supplier) }}" class="text-[#0F172A] hover:text-[#DC2626] transition flex items-center gap-1.5">
                            <span>🚚</span>
                            <span>{{ $supplier->nama }}</span>
                        </a>
                    </td>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $supplier->kontak_person ?: '—' }}</td>
                    <td class="text-xs font-bold text-[#0F172A]">{{ $supplier->telepon ?: '—' }}</td>
                    <td class="text-xs text-[#2563EB]">{{ $supplier->email ?: '—' }}</td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('data-supplier.edit', $supplier) }}" class="btn-outline !py-1.5 !px-3 text-xs">Ubah</a>
                            <form method="POST" action="{{ route('data-supplier.destroy', $supplier) }}" onsubmit="return confirm('Hapus supplier {{ $supplier->nama }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-outline !py-1.5 !px-3 text-xs hover:!text-[#DC2626] hover:!border-[#DC2626]/40">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-[#64748B] py-8">
                        <span class="text-2xl block mb-1">🚚</span>
                        Belum ada data supplier yang terdaftar.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination-wrap mt-4">
    {{ $suppliers->links() }}
</div>
@endsection
