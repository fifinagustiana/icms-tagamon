@extends('layouts.admin')

@section('title', 'Detail Stock Opname: ' . $opname->no_opname)
@section('subtitle', $opname->warehouse->nama . ' • ' . $opname->tanggal->format('d M Y'))

@section('content')
<div class="card p-5 bg-white mb-5 flex items-center justify-between flex-wrap gap-3">
    <div class="text-xs">
        Status: <span class="badge bg-slate-100 text-slate-800 font-bold">{{ strtoupper($opname->status) }}</span>
        @if($opname->posted_at)
            • Diposting {{ $opname->posted_at->format('d M Y H:i') }} oleh {{ $opname->poster->name ?? '-' }}
        @endif
    </div>
    <div class="flex gap-2">
        @if($opname->status === 'draft')
            <form method="POST" action="{{ route('logistics.opnames.post', $opname) }}">
                @csrf
                <button type="submit" class="btn-mint text-xs">Posting Penyesuaian Stok</button>
            </form>
        @endif
        <a href="{{ route('logistics.opnames.index') }}" class="btn-outline text-xs">Kembali</a>
    </div>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Material</th>
                <th>Qty Sistem</th>
                <th>Qty Fisik</th>
                <th>Selisih (Variance)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($opname->items as $it)
                <tr>
                    <td class="text-xs font-bold">{{ $it->material->nama }}</td>
                    <td class="text-xs">{{ $it->system_qty }} {{ $it->material->satuan }}</td>
                    <td class="text-xs font-bold">{{ $it->physical_qty }} {{ $it->material->satuan }}</td>
                    <td class="text-xs font-bold {{ $it->variance_qty >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                        {{ $it->variance_qty >= 0 ? '+' : '' }}{{ $it->variance_qty }} {{ $it->material->satuan }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
