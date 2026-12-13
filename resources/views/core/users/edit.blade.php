@extends('layouts.admin')

@section('title', 'Kelola Akses User')
@section('subtitle', $user->name . ' (' . $user->email . ')')

@section('content')
<div class="grid lg:grid-cols-2 gap-6">
    <!-- FORM PROFIL & ROLE -->
    <div class="card p-6 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-4">Profil Akun & Role (RBAC)</h3>
        <form method="POST" action="{{ route('core.users.update', $user) }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-input" required>
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-input" required>
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="form-label">Jabatan</label>
                    <input type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Telepon</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}" class="form-input">
                </div>
            </div>
            <div>
                <label class="form-label">Status Akun</label>
                <select name="is_active" class="form-select">
                    <option value="1" @selected(old('is_active', $user->is_active ? '1' : '0') == '1')>Aktif</option>
                    <option value="0" @selected(old('is_active', $user->is_active ? '1' : '0') == '0')>Non-Aktif</option>
                </select>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="form-label">Password Baru (Opsional)</label>
                    <input type="password" name="password" class="form-input" placeholder="Kosongkan jika tidak diubah">
                    @error('password') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" class="form-input">
                </div>
            </div>

            <div>
                <label class="form-label">Role RBAC</label>
                @php $assignedRoleIds = old('roles', $user->roles->pluck('id')->all()); @endphp
                <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                    @foreach($roles as $role)
                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="mt-1" @checked(in_array($role->id, $assignedRoleIds))>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $role->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $role->description }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('roles') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
                <a href="{{ route('core.users.index') }}" class="btn-outline text-xs">Kembali</a>
            </div>
        </form>
    </div>

    <!-- PROJECT ACCESS (PBAC) -->
    <div class="card p-6 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-1">Akses Proyek (PBAC)</h3>
        <p class="text-xs text-slate-500 mb-4">
            @if($user->hasGlobalProjectAccess())
                Role user ini memiliki akses global ke seluruh proyek. Penugasan di bawah tetap dicatat sebagai keanggotaan tim.
            @else
                User hanya dapat melihat dan bertransaksi pada proyek yang terdaftar di bawah ini.
            @endif
        </p>

        <form method="POST" action="{{ route('core.users.assign-project', $user) }}" class="grid sm:grid-cols-3 gap-2.5 mb-5">
            @csrf
            <select name="proyek_id" class="form-select text-xs sm:col-span-2" required>
                <option value="">-- Pilih Proyek --</option>
                @foreach($proyeks as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <input type="text" name="project_role" value="{{ $user->jabatan ?: 'Site Member' }}" class="form-input text-xs" placeholder="Peran proyek" required>
                <button type="submit" class="btn-dark text-xs shrink-0">Assign</button>
            </div>
        </form>

        <div class="table-wrap overflow-x-auto border border-slate-200 rounded-xl">
            <table>
                <thead>
                    <tr>
                        <th>Proyek</th>
                        <th>Peran Proyek</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($user->projectMemberships as $membership)
                        <tr>
                            <td class="text-xs font-bold text-slate-900">{{ $membership->proyek->nama }}</td>
                            <td class="text-xs text-slate-600">{{ $membership->project_role }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('core.users.remove-project', [$user, $membership->proyek_id]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-outline !py-1 !px-2.5 text-xs text-red-600">Cabut</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-xs text-slate-400 py-6">Belum ada proyek ditugaskan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
