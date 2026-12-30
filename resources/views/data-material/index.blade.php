@extends('layouts.admin')

@section('title', 'Data Material')
@section('subtitle', 'Kelola daftar katalog material logistik & konstruksi')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Data Material', 'url' => route('data-material.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('master.material.view') || auth()->user()?->hasPermission('master.material.manage')],
    ['label' => 'Kategori Material', 'url' => route('kategori-material.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('master.category.view') || auth()->user()?->hasPermission('master.category.manage')],
    ['label' => 'Supplier / Vendor', 'url' => route('data-supplier.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('master.supplier.view') || auth()->user()?->hasPermission('master.supplier.manage')],
]])
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <form method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full sm:w-auto">
        <div class="flex items-center gap-2 bg-white border-2 border-[#E2E8F0] focus-within:border-[#DC2626] rounded-xl px-3.5 py-2 w-full sm:w-64 shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
            @include('partials.icon', ['name'=>'search','class'=>'w-4 h-4 text-[#DC2626]'])
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama material…" class="bg-transparent text-xs font-semibold outline-none w-full placeholder:text-[#A89C94] text-[#0F172A]">
        </div>
        <select name="kategori_id" onchange="this.form.submit()" class="form-select w-full sm:w-48 text-xs font-semibold shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
            <option value="">Semua Kategori</option>
            @foreach($kategoris as $kategori)
                <option value="{{ $kategori->id }}" @selected(request('kategori_id') == $kategori->id)>{{ $kategori->nama }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('data-material.create') }}" class="sm:ml-auto btn-primary text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl flex items-center justify-center gap-2 shrink-0">
        @include('partials.icon', ['name'=>'plus','class'=>'w-4 h-4'])
        Tambah Material Baru
    </a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Material</th>
                <th>Kategori</th>
                <th>Stok Gudang</th>
                <th>Estimasi Harga</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($materials as $material)
                <tr>
                    <td class="font-bold text-[#64748B]">{{ $material->kode_material }}</td>
                    <td class="font-bold">
                        <a href="{{ route('data-material.show', $material) }}" class="text-[#0F172A] hover:text-[#DC2626] transition flex items-center gap-1.5">
                            <span>🧱</span>
                            <span>{{ $material->nama }}</span>
                        </a>
                    </td>
                    <td>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#64748B]">
                            {{ $material->kategori->nama }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $material->is_menipis ? 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]' : 'bg-[#ECFDF5] text-[#065F46] border-[#A7F3D0]' }}">
                            {{ $material->stok }} {{ $material->satuan }}
                        </span>
                    </td>
                    <td class="font-semibold text-xs text-[#0F172A]">Rp {{ number_format($material->harga, 0, ',', '.') }}</td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('data-material.edit', $material) }}" class="btn-outline !py-1.5 !px-3 text-xs">Ubah</a>
                            <form method="POST" action="{{ route('data-material.destroy', $material) }}" onsubmit="return confirm('Hapus material {{ $material->nama }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-outline !py-1.5 !px-3 text-xs hover:!text-[#DC2626] hover:!border-[#DC2626]/40">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-[#64748B] py-8">
                        <span class="text-2xl block mb-1">📦</span>
                        Belum ada data material terdaftar.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination-wrap mt-4">
    {{ $materials->links() }}
</div>
@endsection
