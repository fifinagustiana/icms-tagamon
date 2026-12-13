@extends('layouts.admin')

@section('title', 'Tambah Proyek Konstruksi')
@section('subtitle', 'Daftarkan proyek baru beserta informasi kontrak dan penanggung jawab')

@section('content')
<div class="card p-6 max-w-3xl bg-white">
    <form method="POST" action="{{ route('data-proyek.store') }}" class="space-y-5">
        @csrf

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label">Kode Proyek (Opsional)</label>
                <input type="text" name="kode_proyek" value="{{ old('kode_proyek') }}" class="form-input" placeholder="Otomatis jika kosong">
                @error('kode_proyek') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="form-label">Nama Proyek</label>
                <input type="text" name="nama" value="{{ old('nama') }}" class="form-input" required>
                @error('nama') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="form-label">Klien / Owner Proyek</label>
                <input type="text" name="klien" value="{{ old('klien') }}" class="form-input" placeholder="mis. Dinas Bina Marga Jawa Barat">
                @error('klien') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Bidang Pekerjaan</label>
                <select name="jenis_pekerjaan" class="form-select">
                    <option value="">-- Pilih Bidang --</option>
                    @foreach($jenisPekerjaan as $key => $label)
                        <option value="{{ $key }}" @selected(old('jenis_pekerjaan') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('jenis_pekerjaan') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="form-label">Lokasi Site</label>
            <input type="text" name="lokasi" value="{{ old('lokasi') }}" class="form-input" placeholder="mis. Bandung Barat, Jawa Barat">
            @error('lokasi') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label">Estimasi Nilai Kontrak (Rp)</label>
                <input type="number" step="0.01" min="0" name="nilai_kontrak" value="{{ old('nilai_kontrak', 0) }}" class="form-input">
                @error('nilai_kontrak') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Retensi (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="retensi_persen" value="{{ old('retensi_persen', 5) }}" class="form-input">
                @error('retensi_persen') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Project Manager</label>
                <select name="project_manager_id" class="form-select">
                    <option value="">-- Pilih PM --</option>
                    @foreach($managers as $m)
                        <option value="{{ $m->id }}" @selected(old('project_manager_id') == $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
                @error('project_manager_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" class="form-input">
                @error('tanggal_mulai') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Tanggal Selesai (Estimasi)</label>
                <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" class="form-input">
                @error('tanggal_selesai') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <option value="aktif" @selected(old('status', 'aktif')==='aktif')>Aktif</option>
                    <option value="selesai" @selected(old('status')==='selesai')>Selesai</option>
                    <option value="ditunda" @selected(old('status')==='ditunda')>Ditunda</option>
                </select>
                @error('status') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="form-label">Deskripsi Ruang Lingkup Pekerjaan</label>
            <textarea name="deskripsi" rows="3" class="form-textarea">{{ old('deskripsi') }}</textarea>
            @error('deskripsi') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary text-white text-sm font-semibold px-5 py-2.5 rounded-lg">Simpan Proyek</button>
            <a href="{{ route('data-proyek.index') }}" class="btn-outline text-sm">Batal</a>
        </div>
    </form>
</div>
@endsection
