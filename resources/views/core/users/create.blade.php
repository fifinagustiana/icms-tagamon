@extends('layouts.admin')

@section('title', 'Tambah User Baru')
@section('subtitle', 'Buat akun karyawan dan tetapkan role serta proyek yang diizinkan')

@section('content')
<div class="card p-6 sm:p-7 max-w-3xl bg-white">
    <form method="POST" action="{{ route('core.users.store') }}" class="space-y-5">
        @csrf

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-input" required>
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-input" required>
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Jabatan</label>
                <input type="text" name="jabatan" value="{{ old('jabatan') }}" class="form-input" placeholder="cth. Site Engineer">
                @error('jabatan') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">No. Telepon</label>
                <input type="text" name="telepon" value="{{ old('telepon') }}" class="form-input" placeholder="0812...">
                @error('telepon') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" required>
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" class="form-input" required>
            </div>
        </div>

        <div>
            <label class="form-label">Status Akun</label>
            <select name="is_active" class="form-select max-w-xs">
                <option value="1" @selected(old('is_active', '1') == '1')>Aktif</option>
                <option value="0" @selected(old('is_active') == '0')>Non-Aktif</option>
            </select>
        </div>

        <div>
            <label class="form-label">Role RBAC (Minimal 1)</label>
            <div class="grid sm:grid-cols-2 gap-2.5">
                @foreach($roles as $role)
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="mt-1" @checked(in_array($role->id, old('roles', [])))>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $role->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $role->description }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('roles') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Akses Proyek (PBAC — Opsional untuk non-global)</label>
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($proyeks as $p)
                    <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 text-xs font-semibold cursor-pointer">
                        <input type="checkbox" name="proyek_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, old('proyek_ids', [])))>
                        <span>{{ $p->nama }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="btn-primary text-xs sm:text-sm">Simpan User</button>
            <a href="{{ route('core.users.index') }}" class="btn-outline text-xs sm:text-sm">Batal</a>
        </div>
    </form>
</div>
@endsection
