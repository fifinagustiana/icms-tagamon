@extends('layouts.admin')

@section('title', 'Saldo Gudang: ' . $warehouse->nama)
@section('subtitle', $warehouse->kode . ' • ' . ($warehouse->proyek->nama ?? 'Central Warehouse'))

@section('content')
<div class="mb-4">
    <a href="{{ route('logistics.warehouses.index') }}" class="btn-outline text-xs">Kembali ke Daftar Gudang</a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Kode &amp; Material</th>
                <th>On Hand</th>
                <th>Reserved</th>
                <th>Available (Usable)</th>
                <th>Karantina / Reject</th>
            </tr>
        </thead>
        <tbody>
            @forelse($warehouse->stocks as $stock)
                <tr>
                    <td>
                        <div class="font-bold text-slate-900">{{ $stock->material->nama }}</div>
                        <div class="text-xs text-slate-500 font-mono">{{ $stock->material->kode_material }}</div>
                    </td>
                    <td class="text-xs font-bold">{{ $stock->qty_on_hand }} {{ $stock->material->satuan }}</td>
                    <td class="text-xs font-bold text-amber-700">{{ $stock->qty_reserved }} {{ $stock->material->satuan }}</td>
                    <td class="text-xs font-bold text-emerald-700">{{ $stock->availableQty() }} {{ $stock->material->satuan }}</td>
                    <td class="text-xs font-bold text-red-600">{{ $stock->qty_quarantine }} {{ $stock->material->satuan }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada saldo material di gudang ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
