@extends('layouts.admin')

@section('title', 'Data Proyek & Kontrak')
@section('subtitle', 'Kelola proyek konstruksi sipil, nilai kontrak efektif, klien, dan status pekerjaan')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <form method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full sm:w-auto">
        <div class="flex items-center gap-2 bg-white border-2 border-[#E2E8F0] focus-within:border-[#DC2626] rounded-xl px-3.5 py-2 w-full sm:w-64 shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
            @include('partials.icon', ['name'=>'search','class'=>'w-4 h-4 text-[#DC2626]'])
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, klien…" class="bg-transparent text-xs font-semibold outline-none w-full placeholder:text-[#A89C94] text-[#0F172A]">
        </div>
        <select name="status" onchange="this.form.submit()" class="form-select w-full sm:w-40 text-xs font-semibold shadow-[2px_2px_0px_rgba(45,35,33,0.05)]">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status')==='aktif')>🟢 Aktif</option>
            <option value="selesai" @selected(request('status')==='selesai')>🔵 Selesai</option>
            <option value="ditunda" @selected(request('status')==='ditunda')>🟡 Ditunda</option>
        </select>
    </form>
    @if(auth()->user()?->hasPermission('projects.create'))
        <a href="{{ route('data-proyek.create') }}" class="sm:ml-auto btn-primary text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl flex items-center justify-center gap-2 shrink-0">
            @include('partials.icon', ['name'=>'plus','class'=>'w-4 h-4'])
            Tambah Proyek Baru
        </a>
    @endif
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Kode &amp; Nama Proyek</th>
                <th>Klien &amp; Bidang</th>
                <th>Project Manager</th>
                <th>Nilai Kontrak</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proyeks as $proyek)
                <tr>
                    <td>
                        <a href="{{ route('data-proyek.show', $proyek) }}" class="font-bold text-[#0F172A] hover:text-[#DC2626] transition block">
                            {{ $proyek->nama }}
                        </a>
                        <div class="text-[11px] text-[#64748B] mt-0.5">
                            @if($proyek->kode_proyek)
                                <span class="font-mono font-bold text-slate-700">{{ $proyek->kode_proyek }}</span> •
                            @endif
                            {{ $proyek->lokasi ?: 'Lokasi belum ditentukan' }}
                        </div>
                    </td>
                    <td class="text-xs">
                        <div class="font-bold text-[#0F172A]">{{ $proyek->klien ?: 'Internal / Belum diisi' }}</div>
                        <div class="text-[11px] text-[#64748B]">{{ $proyek->jenis_pekerjaan ? (\App\Models\Proyek::JENIS_PEKERJAAN[$proyek->jenis_pekerjaan] ?? $proyek->jenis_pekerjaan) : '—' }}</div>
                    </td>
                    <td class="text-xs font-semibold text-[#334155]">{{ $proyek->projectManager->name ?? '—' }}</td>
                    <td class="text-xs font-bold text-[#0F172A]">
                        Rp {{ number_format($proyek->effectiveContractValue(), 0, ',', '.') }}
                    </td>
                    <td>
                        @php
                            $statusBadge = match($proyek->status) {
                                'aktif' => 'bg-[#D1FAE5] text-[#065F46] border-[#6EE7B7]',
                                'selesai' => 'bg-[#DBEAFE] text-[#1E40AF] border-[#93C5FD]',
                                default => 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]',
                            };
                        @endphp
                        <span class="badge {{ $statusBadge }}">
                            {{ ucfirst($proyek->status) }}
                        </span>
                    </td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('data-proyek.show', $proyek) }}" class="btn-outline !py-1.5 !px-3 text-xs">Detail</a>
                            @if(auth()->user()?->hasPermission('projects.update'))
                                <a href="{{ route('data-proyek.edit', $proyek) }}" class="btn-outline !py-1.5 !px-3 text-xs">Ubah</a>
                            @endif
                            @if(auth()->user()?->hasPermission('projects.delete'))
                                <form method="POST" action="{{ route('data-proyek.destroy', $proyek) }}" onsubmit="return confirm('Hapus proyek {{ $proyek->nama }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-outline !py-1.5 !px-3 text-xs hover:!text-[#DC2626] hover:!border-[#DC2626]/40">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-[#64748B] py-8">
                        <span class="text-2xl block mb-1">🏗️</span>
                        Belum ada proyek yang terdaftar atau Anda belum memiliki akses proyek.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination-wrap mt-4">
    {{ $proyeks->links() }}
</div>
@endsection
