@extends('layouts.admin')

@section('title', 'Manajemen User & Akses Proyek')
@section('subtitle', 'Kelola akun pengguna, role RBAC, status aktif, dan penugasan proyek (PBAC)')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'User & Akses Proyek', 'url' => route('core.users.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('core.users.manage')],
    ['label' => 'Dokumen Proyek', 'url' => route('core.documents.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('core.documents.view')],
    ['label' => 'Audit Trail', 'url' => route('core.audit-logs.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('core.audit.view')],
]])
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
    <form method="GET" class="flex gap-2.5 w-full sm:w-auto">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, jabatan…" class="form-input !py-2 w-full sm:w-64 text-xs">
        <button type="submit" class="btn-outline !py-2 text-xs">Cari</button>
    </form>
    <a href="{{ route('core.users.create') }}" class="sm:ml-auto btn-primary text-xs sm:text-sm">+ Tambah User Baru</a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Nama & Jabatan</th>
                <th>Email</th>
                <th>Role (RBAC)</th>
                <th>Proyek Terotorisasi (PBAC)</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $u)
                <tr>
                    <td>
                        <div class="font-bold text-[#0F172A]">{{ $u->name }}</div>
                        <div class="text-xs text-[#64748B]">{{ $u->jabatan ?: '—' }}</div>
                    </td>
                    <td class="text-xs text-[#334155]">{{ $u->email }}</td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            @forelse($u->roles as $role)
                                <span class="badge bg-slate-100 text-slate-800 border border-slate-200 text-[10px]">{{ $role->name }}</span>
                            @empty
                                <span class="text-xs text-slate-400">Belum ada role</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="text-xs">
                        @if($u->hasGlobalProjectAccess())
                            <span class="badge bg-blue-50 text-blue-700 border border-blue-200 text-[10px]">Akses Semua Proyek</span>
                        @else
                            <span class="font-semibold text-slate-700">{{ $u->assignedProyeks->count() }} proyek</span>
                        @endif
                    </td>
                    <td>
                        @if($u->is_active)
                            <span class="badge bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px]">Aktif</span>
                        @else
                            <span class="badge bg-red-50 text-red-700 border border-red-200 text-[10px]">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('core.users.edit', $u) }}" class="btn-outline !py-1.5 !px-3 text-xs">Kelola Akses</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-8 text-slate-500">Belum ada data pengguna.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $users->links() }}</div>
@endsection
