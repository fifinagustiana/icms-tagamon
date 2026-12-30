@extends('layouts.admin')

@section('title', 'Goods Receipt (GRN) & QC Inspection')
@section('subtitle', 'Daftar penerimaan barang PO yang menunggu maupun sudah selesai inspeksi QC')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Permintaan Material (MR)', 'url' => route('procurement.mr.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('procurement.mr.manage') || auth()->user()?->hasPermission('procurement.manage')],
    ['label' => 'Purchase Order (PO)', 'url' => route('procurement.po.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('procurement.manage')],
    ['label' => 'Penerimaan & QC (GRN)', 'url' => route('procurement.grn.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('procurement.manage') || auth()->user()?->hasPermission('procurement.qc.inspect')],
]])
<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>No. GRN &amp; Tanggal</th>
                <th>No. PO &amp; Supplier</th>
                <th>Gudang</th>
                <th>Status GRN / QC</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($grns as $grn)
                <tr>
                    <td class="text-xs">
                        <div class="font-mono font-bold text-slate-900">{{ $grn->no_grn }}</div>
                        <div class="text-slate-500">{{ $grn->tanggal->format('d M Y') }}</div>
                    </td>
                    <td class="text-xs">
                        <div class="font-mono font-bold text-blue-700">{{ $grn->purchaseOrder->no_po }}</div>
                        <div class="text-slate-600">{{ $grn->purchaseOrder->supplier->nama }}</div>
                    </td>
                    <td class="text-xs">{{ $grn->warehouse->nama }}</td>
                    <td class="text-xs">
                        <span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($grn->status) }}</span>
                        @if($grn->qcInspection)
                            <span class="badge bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] ml-1">
                                QC {{ strtoupper($grn->qcInspection->status) }}
                            </span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('procurement.grn.show', $grn) }}" class="btn-outline !py-1 !px-3 text-xs">Inspeksi / Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada Goods Receipt.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $grns->links() }}</div>
@endsection
