@extends('layouts.admin')

@section('title', 'Profil Mandor & Admin')
@section('subtitle', 'Kelola informasi identitas akun dan keamanan kata sandi')

@section('content')
<div class="card p-6 sm:p-7 max-w-xl bg-white border-2 border-[#E2E8F0]">
    <div class="flex items-center gap-4 mb-6 pb-4 border-b-2 border-[#F3ECE1]">
        <div class="w-14 h-14 rounded-2xl bg-[#FFEADB] border-2 border-[#DC2626] flex items-center justify-center font-display font-bold text-[#DC2626] text-xl shadow-[3px_3px_0px_#0F172A]">
            {{ strtoupper(substr($user->name, 0, 2)) }}
        </div>
        <div>
            <p class="font-display font-bold text-[#0F172A] text-lg leading-tight">{{ $user->name }}</p>
            <p class="text-xs font-semibold text-[#64748B]">{{ $user->email }}</p>
            <div class="flex flex-wrap gap-1 mt-1.5">
                @forelse($user->roles as $role)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#DC2626] bg-[#FFE8DF] px-2 py-0.5 rounded-full">
                        🦺 {{ $role->name }}
                    </span>
                @empty
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full">
                        {{ $user->jabatan ?: 'User ICMS' }}
                    </span>
                @endforelse
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('profil.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="form-label text-xs">Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-input text-xs font-semibold" required>
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label text-xs">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-input text-xs font-semibold" required>
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label text-xs">No. Telepon</label>
                <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}" class="form-input text-xs font-semibold">
                @error('telepon') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="ticket-notch h-4 -mx-6 border-t-2 border-dashed border-[#E2E8F0]"></div>

        <div class="bg-[#FFFBEB] border-2 border-[#FDE68A] p-3 rounded-xl">
            <p class="text-xs font-bold text-[#92400E] flex items-center gap-1.5">
                <span>🔐</span>
                <span>Ganti Kata Sandi (Opsional)</span>
            </p>
            <p class="text-[11px] text-[#64748B] mt-0.5">Biarkan kolom sandi kosong jika tidak ingin mengubah password.</p>
        </div>

        <div>
            <label class="form-label text-xs">Password Saat Ini</label>
            <input type="password" name="current_password" class="form-input text-xs font-semibold" autocomplete="current-password" placeholder="••••••••">
            @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label text-xs">Password Baru</label>
                <input type="password" name="password" class="form-input text-xs font-semibold" autocomplete="new-password" placeholder="Minimal 8 karakter">
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label text-xs">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirmation" class="form-input text-xs font-semibold" autocomplete="new-password" placeholder="Ulangi password baru">
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary text-white text-xs sm:text-sm font-bold px-6 py-2.5 rounded-xl shadow-[3px_3px_0px_#0F172A]">
                Simpan Perubahan Akun
            </button>
        </div>
    </form>
</div>
@endsection
