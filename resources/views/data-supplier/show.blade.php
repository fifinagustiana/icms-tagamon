@extends('layouts.admin')

@section('title', 'Detail Supplier')
@section('subtitle', $supplier->nama)

@section('content')
<div class="grid lg:grid-cols-3 gap-5 mb-6">
    <div class="card p-6 lg:col-span-1 bg-white border-2 border-[#E2E8F0]">
        <div class="flex items-center gap-2 mb-4">
            <span class="text-2xl">🚚</span>
            <h2 class="font-display font-bold text-xl text-[#0F172A]">{{ $supplier->nama }}</h2>
        </div>
        <dl class="space-y-3.5 text-xs font-semibold">
            <div>
                <dt class="text-[#64748B] uppercase tracking-wide text-[10px] mb-0.5">Kontak Person</dt>
                <dd class="text-[#0F172A] text-sm">{{ $supplier->kontak_person ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[#64748B] uppercase tracking-wide text-[10px] mb-0.5">Nomor Telepon</dt>
                <dd class="text-[#0F172A] text-sm">{{ $supplier->telepon ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[#64748B] uppercase tracking-wide text-[10px] mb-0.5">Alamat Email</dt>
                <dd class="text-[#2563EB] text-sm">{{ $supplier->email ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[#64748B] uppercase tracking-wide text-[10px] mb-0.5">Alamat Kantor / Gudang</dt>
                <dd class="text-[#0F172A]">{{ $supplier->alamat ?: '—' }}</dd>
            </div>
        </dl>
        <div class="mt-6 flex gap-2">
            <a href="{{ route('data-supplier.edit', $supplier) }}" class="btn-primary text-white text-xs font-bold px-4 py-2 rounded-xl">Ubah Data</a>
            <a href="{{ route('data-supplier.index') }}" class="btn-outline text-xs font-bold">Kembali</a>
        </div>
    </div>

    <div class="card table-wrap overflow-x-auto lg:col-span-2 bg-white">
        <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
            <span>📥</span>
            <h3 class="font-display font-bold text-[#0F172A] text-base">Riwayat Pasokan Material Masuk</h3>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Referensi</th>
                    <th>Material</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse($supplier->materialMasuks as $item)
                    <tr>
                        <td class="text-xs font-semibold text-[#64748B]">{{ $item->tanggal->format('d M Y') }}</td>
                        <td class="font-bold text-[#2563EB]">{{ $item->no_referensi }}</td>
                        <td class="font-bold text-[#0F172A]">{{ $item->material->nama }}</td>
                        <td class="font-bold text-[#065F46]">+{{ $item->jumlah }} {{ $item->material->satuan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-[#64748B] py-8 text-xs">Belum ada riwayat material masuk dari supplier ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
