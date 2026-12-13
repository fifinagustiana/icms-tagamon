@extends('layouts.admin')

@section('title', 'Buat Role Baru')
@section('subtitle', 'Definisikan role baru dan pilih izin akses modul')

@section('content')
<div class="card p-6 bg-white max-w-4xl">
    <form method="POST" action="{{ route('core.roles.store') }}" class="space-y-5">
        @csrf

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label">Nama Role</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-input" required>
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Kode Role (Opsional)</label>
                <input type="text" name="code" value="{{ old('code') }}" class="form-input" placeholder="cth. quantity_surveyor">
                @error('code') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <label class="form-label">Deskripsi</label>
            <textarea name="description" rows="2" class="form-textarea">{{ old('description') }}</textarea>
        </div>

        <div>
            <label class="form-label mb-2">Matriks Permission</label>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($permissionsByModule as $module => $perms)
                    <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/50">
                        <h4 class="font-display font-bold text-xs uppercase tracking-wider text-slate-700 mb-2.5">{{ $module }}</h4>
                        <div class="space-y-1.5">
                            @foreach($perms as $perm)
                                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array($perm->id, old('permissions', [])))>
                                    <span>{{ $perm->name }} <span class="text-[10px] font-mono text-slate-400">({{ $perm->code }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary text-xs">Simpan Role</button>
            <a href="{{ route('core.roles.index') }}" class="btn-outline text-xs">Batal</a>
        </div>
    </form>
</div>
@endsection
