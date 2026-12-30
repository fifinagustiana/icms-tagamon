@extends('layouts.admin')

@section('title', 'Audit Trail Sistem')
@section('subtitle', 'Rekam jejak seluruh aktivitas penting, perubahan master, mutasi, dan otorisasi')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'User & Akses Proyek', 'url' => route('core.users.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('core.users.manage')],
    ['label' => 'Dokumen Proyek', 'url' => route('core.documents.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('core.documents.view')],
    ['label' => 'Audit Trail', 'url' => route('core.audit-logs.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('core.audit.view')],
]])
<form method="GET" class="card p-4 bg-white mb-5 flex flex-wrap gap-3 items-end">
    <div>
        <label class="form-label text-xs">Cari Aksi / Entitas</label>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="cth. material_keluar, approval..." class="form-input !py-1.5 text-xs">
    </div>
    <div>
        <label class="form-label text-xs">Pengguna</label>
        <select name="user_id" class="form-select !py-1.5 text-xs">
            <option value="">Semua User</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label text-xs">Dari Tanggal</label>
        <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="form-input !py-1.5 text-xs">
    </div>
    <div>
        <label class="form-label text-xs">Sampai</label>
        <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="form-input !py-1.5 text-xs">
    </div>
    <button type="submit" class="btn-primary !py-2 text-xs">Filter Log</button>
</form>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>User</th>
                <th>Aksi</th>
                <th>Entitas</th>
                <th>Proyek</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                    <td class="text-xs font-bold text-slate-900">{{ $log->user->name ?? 'System' }}</td>
                    <td><span class="badge bg-slate-100 text-slate-800 border border-slate-200 font-mono text-[10px]">{{ $log->action }}</span></td>
                    <td class="text-xs text-slate-700">
                        @if($log->auditable_type)
                            {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-xs text-slate-600">{{ $log->proyek->nama ?? '—' }}</td>
                    <td class="text-xs font-mono text-slate-400">{{ $log->ip_address ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-8 text-slate-500">Belum ada catatan audit.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
