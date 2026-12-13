@extends('layouts.admin')

@section('title', 'Material Masuk')
@section('subtitle', 'Riwayat penerimaan material dari supplier & vendor pengadaan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <form method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full sm:w-auto">
        <div class="flex items-center gap-2 bg-white border-2 border-[#E2E8F0] focus-within:border-[#DC2626] rounded-xl px-3.5 py-2 w-full sm:w-56 shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
            @include('partials.icon', ['name'=>'search','class'=>'w-4 h-4 text-[#DC2626]'])
            <input type="text" name="q" value="{{ request('q') }}" placeholder="No. referensi…" class="bg-transparent text-xs font-semibold outline-none w-full placeholder:text-[#A89C94] text-[#0F172A]">
        </div>
        <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="form-input !py-1.5 w-full sm:w-auto text-xs font-semibold shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
        <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="form-input !py-1.5 w-full sm:w-auto text-xs font-semibold shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
        <button type="submit" class="btn-outline !py-2 text-xs font-bold shrink-0">Terapkan Filter</button>
    </form>
    <a href="{{ route('material-masuk.create') }}" class="sm:ml-auto btn-mint text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl flex items-center justify-center gap-2 shrink-0">
        @include('partials.icon', ['name'=>'truck','class'=>'w-4 h-4'])
        Catat Material Masuk
    </a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>No. Referensi</th>
                <th>Tanggal Masuk</th>
                <th>Material</th>
                <th>Jumlah Masuk</th>
                <th>Supplier / Vendor</th>
                <th>Alokasi Proyek</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="font-bold">
                        <a href="{{ route('material-masuk.show', $item) }}" class="text-[#2563EB] hover:underline flex items-center gap-1">
                            <span>📄</span>
                            <span>{{ $item->no_referensi }}</span>
                        </a>
                    </td>
                    <td class="text-xs font-semibold text-[#64748B]">{{ $item->tanggal->format('d M Y') }}</td>
                    <td class="font-bold text-[#0F172A]">{{ $item->material->nama }}</td>
                    <td>
                        <span class="badge bg-[#D1FAE5] text-[#065F46] border border-[#6EE7B7] font-bold">
                            +{{ $item->jumlah }} {{ $item->material->satuan }}
                        </span>
                    </td>
                    <td class="font-semibold text-xs text-[#0F172A]">{{ $item->supplier->nama }}</td>
                    <td class="text-xs text-[#64748B]">{{ optional($item->proyek)->nama ?? '—' }}</td>
                    <td class="text-right">
                        <div class="flex justify-end items-center gap-2">
                            <span class="badge bg-slate-100 text-slate-600 border border-slate-200 text-[10px]">Posted</span>
                            <a href="{{ route('material-masuk.show', $item) }}" class="btn-outline !py-1.5 !px-3 text-xs">Detail</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-[#64748B] py-8">
                        <span class="text-2xl block mb-1">🚚</span>
                        Belum ada riwayat material masuk.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination-wrap mt-4">
    {{ $items->links() }}
</div>
@endsection
