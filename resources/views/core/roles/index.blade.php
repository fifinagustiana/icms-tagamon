@extends('layouts.admin')

@section('title', 'Role & Permission (RBAC)')
@section('subtitle', 'Konfigurasi peran pengguna dan matriks hak akses modul ICMS')

@section('content')
<div class="flex justify-end mb-5">
    <a href="{{ route('core.roles.create') }}" class="btn-primary text-xs sm:text-sm">+ Buat Role Baru</a>
</div>

<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Role</th>
                <th>Deskripsi</th>
                <th>Jumlah Permission</th>
                <th>Jumlah User</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($roles as $role)
                <tr>
                    <td class="font-mono text-xs text-slate-600">{{ $role->code }}</td>
                    <td class="font-bold text-slate-900">
                        {{ $role->name }}
                        @if($role->is_system)
                            <span class="badge bg-slate-100 text-slate-600 border border-slate-200 text-[10px] ml-1">System</span>
                        @endif
                    </td>
                    <td class="text-xs text-slate-600">{{ $role->description ?: '—' }}</td>
                    <td><span class="badge bg-blue-50 text-blue-700 border border-blue-200 text-xs">{{ $role->permissions_count }} izin</span></td>
                    <td class="text-xs font-bold">{{ $role->users_count }} user</td>
                    <td class="text-right">
                        <a href="{{ route('core.roles.edit', $role) }}" class="btn-outline !py-1.5 !px-3 text-xs">Atur Permission</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
