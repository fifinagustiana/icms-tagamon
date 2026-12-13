@extends('layouts.admin')

@section('title', 'Pusat Persetujuan (Approval Queue)')
@section('subtitle', 'Daftar pengajuan persetujuan lintas modul beserta riwayat keputusan auditable')

@section('content')
<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('core.approvals.index') }}" class="btn-outline !py-1.5 text-xs {{ !request('status') ? '!bg-slate-900 !text-white' : '' }}">Semua</a>
    <a href="{{ route('core.approvals.index', ['status' => 'pending']) }}" class="btn-outline !py-1.5 text-xs {{ request('status') === 'pending' ? '!bg-amber-600 !text-white' : '' }}">Pending</a>
    <a href="{{ route('core.approvals.index', ['status' => 'approved']) }}" class="btn-outline !py-1.5 text-xs {{ request('status') === 'approved' ? '!bg-emerald-600 !text-white' : '' }}">Disetujui</a>
    <a href="{{ route('core.approvals.index', ['status' => 'rejected']) }}" class="btn-outline !py-1.5 text-xs {{ request('status') === 'rejected' ? '!bg-red-600 !text-white' : '' }}">Ditolak</a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Workflow & Dokumen</th>
                <th>Proyek</th>
                <th>Pengaju</th>
                <th>Nilai</th>
                <th>Step Saat Ini</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($requests as $req)
                @php $step = $req->currentStepDefinition(); @endphp
                <tr>
                    <td>
                        <div class="font-bold text-slate-900">{{ $req->workflow->name }}</div>
                        <div class="text-xs text-slate-500">{{ class_basename($req->approvable_type) }} #{{ $req->approvable_id }}</div>
                    </td>
                    <td class="text-xs text-slate-700">{{ $req->proyek->nama ?? 'Global / Umum' }}</td>
                    <td class="text-xs font-semibold">{{ $req->requester->name ?? '-' }}</td>
                    <td class="text-xs font-bold">Rp {{ number_format($req->amount, 0, ',', '.') }}</td>
                    <td class="text-xs text-slate-600">
                        @if($req->status === 'pending' && $step)
                            Step {{ $step->step_order }}: {{ $step->step_name }} ({{ $step->role->name }})
                        @else
                            Selesai
                        @endif
                    </td>
                    <td>
                        @if($req->status === 'pending')
                            <span class="badge bg-amber-50 text-amber-700 border border-amber-200 text-[10px]">Pending</span>
                        @elseif($req->status === 'approved')
                            <span class="badge bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px]">Approved</span>
                        @elseif($req->status === 'rejected')
                            <span class="badge bg-red-50 text-red-700 border border-red-200 text-[10px]">Rejected</span>
                        @else
                            <span class="badge bg-slate-100 text-slate-600 border border-slate-200 text-[10px]">{{ ucfirst($req->status) }}</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('core.approvals.show', $req) }}" class="btn-outline !py-1.5 !px-3 text-xs">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-8 text-slate-500">Belum ada permintaan persetujuan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $requests->links() }}</div>
@endsection
