@extends('layouts.admin')

@section('title', 'Stok Material')
@section('subtitle', 'Pantau ketersediaan stok seluruh material gudang')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Monitoring Stok', 'url' => route('stok-material.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
    ['label' => 'Multi-Gudang', 'url' => route('logistics.warehouses.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.warehouse.manage')],
    ['label' => 'Stock Opname', 'url' => route('logistics.opnames.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.opname.manage')],
    ['label' => 'Inventory Ledger', 'url' => route('logistics.ledger.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('logistics.stock.view')],
]])
<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <div class="card p-5 bg-[#FFFBEB] border-2 border-[#FDE68A]">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#92400E] font-bold">Total Jenis Material</p>
                <p class="font-display font-bold text-3xl text-[#0F172A] mt-1">{{ $ringkasan['total_item'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#FEF3C7] border border-[#F59E0B] flex items-center justify-center text-[#B45309]">
                @include('partials.icon', ['name'=>'brick', 'class'=>'w-5 h-5'])
            </div>
        </div>
    </div>
    <div class="card p-5 bg-[#ECFDF5] border-2 border-[#A7F3D0]">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#065F46] font-bold">Total Unit Stok Fisik</p>
                <p class="font-display font-bold text-3xl text-[#065F46] mt-1">{{ number_format($ringkasan['total_stok'], 0, ',', '.') }}</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#D1FAE5] border border-[#10B981] flex items-center justify-center text-[#059669]">
                @include('partials.icon', ['name'=>'layers', 'class'=>'w-5 h-5'])
            </div>
        </div>
    </div>
    <div class="card p-5 bg-[#FEF3C7] border-2 border-[#FDE047]">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#854D0E] font-bold">Stok Menipis / Kritis</p>
                <p class="font-display font-bold text-3xl text-[#854D0E] mt-1">{{ $ringkasan['stok_menipis'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-[#FFFBEB] border border-[#F59E0B] flex items-center justify-center text-[#D97706]">
                @include('partials.icon', ['name'=>'cone', 'class'=>'w-5 h-5'])
            </div>
        </div>
    </div>
</div>

<form method="GET" class="flex flex-col sm:flex-row gap-2.5 mb-5">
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
    <select name="status" onchange="this.form.submit()" class="form-select w-full sm:w-48 text-xs font-semibold shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
        <option value="">Semua Status</option>
        <option value="menipis" @selected(request('status')==='menipis')>⚠️ Stok Menipis Saja</option>
    </select>
</form>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Material</th>
                <th>Kategori</th>
                <th>Stok Aktual</th>
                <th>Batas Min.</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($materials as $material)
                <tr>
                    <td class="font-bold text-[#64748B]">{{ $material->kode_material }}</td>
                    <td class="font-bold text-[#0F172A]">{{ $material->nama }}</td>
                    <td>
                        <span class="px-2 py-0.5 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#64748B]">
                            {{ $material->kategori->nama }}
                        </span>
                    </td>
                    <td>
                        <span class="font-extrabold text-[#0F172A] text-sm">{{ $material->stok }}</span>
                        <span class="text-xs text-[#64748B]">{{ $material->satuan }}</span>
                    </td>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $material->stok_minimum }} {{ $material->satuan }}</td>
                    <td>
                        @if($material->is_menipis)
                            <span class="badge bg-[#FEF3C7] text-[#92400E] border border-[#FDE68A]">
                                @include('partials.icon', ['name'=>'cone','class'=>'w-3.5 h-3.5 text-[#D97706]'])
                                Menipis
                            </span>
                        @else
                            <span class="badge bg-[#ECFDF5] text-[#065F46] border border-[#A7F3D0]">
                                @include('partials.icon', ['name'=>'sparkle','class'=>'w-3 h-3 text-[#10B981]'])
                                Aman
                            </span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-[#64748B] py-8">
                        <span class="text-2xl block mb-1">🔍</span>
                        Tidak ada material yang cocok dengan filter ini.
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
