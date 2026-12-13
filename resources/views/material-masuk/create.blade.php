@extends('layouts.admin')

@section('title', 'Catat Material Masuk')
@section('subtitle', 'Tambahkan penerimaan material baru')

@section('content')
<div class="card p-6 max-w-2xl">
    <form method="POST" action="{{ route('material-masuk.store') }}" class="space-y-5">
        @csrf

        <div>
            <label class="form-label">Material</label>
            <select name="material_id" id="material_id" class="form-select" required>
                <option value="">Pilih material</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" data-stok="{{ $material->stok }}" data-satuan="{{ $material->satuan }}" @selected(old('material_id') == $material->id)>
                        {{ $material->nama }} ({{ $material->kode_material }})
                    </option>
                @endforeach
            </select>
            <p id="stok_info" class="text-xs text-[var(--muted)] mt-1"></p>
            @error('material_id') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="form-label">Gudang Penerima</label>
                <select name="warehouse_id" class="form-select">
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected(old('warehouse_id') == $wh->id)>{{ $wh->kode }} — {{ $wh->nama }}</option>
                    @endforeach
                </select>
                @error('warehouse_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select" required>
                    <option value="">Pilih supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->nama }}</option>
                    @endforeach
                </select>
                @error('supplier_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Proyek (opsional)</label>
                <select name="proyek_id" class="form-select">
                    <option value="">— Tidak terkait proyek —</option>
                    @foreach($proyeks as $proyek)
                        <option value="{{ $proyek->id }}" @selected(old('proyek_id') == $proyek->id)>{{ $proyek->nama }}</option>
                    @endforeach
                </select>
                @error('proyek_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Jumlah (mendukung desimal)</label>
                <input type="number" step="0.001" min="0.001" name="jumlah" value="{{ old('jumlah') }}" class="form-input" required>
                @error('jumlah') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Harga Satuan Historis (Rp, opsional)</label>
                <input type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price') }}" class="form-input" placeholder="Default dari harga master">
                @error('unit_price') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Tanggal</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="form-input" required>
                @error('tanggal') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="form-label">Keterangan (opsional)</label>
            <textarea name="keterangan" rows="3" class="form-textarea">{{ old('keterangan') }}</textarea>
            @error('keterangan') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary text-white text-sm font-semibold px-5 py-2.5 rounded-lg">Simpan &amp; Tambah Stok</button>
            <a href="{{ route('material-masuk.index') }}" class="btn-outline text-sm">Batal</a>
        </div>
    </form>
</div>

<script>
    const materialSelect = document.getElementById('material_id');
    const stokInfo = document.getElementById('stok_info');
    function updateStokInfo() {
        const opt = materialSelect.options[materialSelect.selectedIndex];
        if (opt && opt.value) {
            stokInfo.textContent = `Stok saat ini: ${opt.dataset.stok} ${opt.dataset.satuan}`;
        } else {
            stokInfo.textContent = '';
        }
    }
    materialSelect.addEventListener('change', updateStokInfo);
    updateStokInfo();
</script>
@endsection
