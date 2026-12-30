@extends('layouts.admin')

@section('title', 'Master Armada Alat Berat')
@section('subtitle', 'Excavator, Bulldozer, Dump Truck, Vibro Roller & armada rental PT Tagamon Artha Selaras')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Master Armada Alat', 'url' => route('equipment.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('equipment.manage')],
    ['label' => 'Penugasan, Sewa & Log Operasi', 'url' => route('equipment.operations.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('equipment.manage')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    <div class="space-y-5">
        <div class="card p-5 bg-white">
            <h3 class="font-display font-bold text-base text-slate-900 mb-3">Tambah Kategori Alat</h3>
            <form method="POST" action="{{ route('equipment.categories.store') }}" class="flex gap-2">
                @csrf
                <input type="text" name="nama" placeholder="cth. Excavator / Dump Truck" class="form-input !py-1.5 text-xs" required>
                <button type="submit" class="btn-dark !py-1.5 !px-3 text-xs shrink-0">+ Kategori</button>
            </form>
        </div>

        <div class="card p-5 bg-white">
            <h3 class="font-display font-bold text-base text-slate-900 mb-3">Daftarkan Unit Alat Berat</h3>
            <form method="POST" action="{{ route('equipment.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label text-xs">Kode Alat</label>
                        <input type="text" name="kode_alat" placeholder="EXC-01" class="form-input !py-1.5 text-xs" required>
                        @error('kode_alat') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label text-xs">Kategori</label>
                        <select name="equipment_category_id" class="form-select !py-1.5 text-xs" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label text-xs">Nama Unit</label>
                    <input type="text" name="nama" placeholder="cth. Komatsu PC200-8" class="form-input !py-1.5 text-xs" required>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label text-xs">Kepemilikan</label>
                        <select name="ownership_type" class="form-select !py-1.5 text-xs" required>
                            <option value="owned">Milik Sendiri</option>
                            <option value="vendor_rented">Sewa Vendor</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label text-xs">Hour Meter Awal</label>
                        <input type="number" step="0.01" min="0" name="hour_meter_current" value="0" class="form-input !py-1.5 text-xs" required>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label text-xs">Tarif / Jam (Rp)</label>
                        <input type="number" step="0.01" min="0" name="hourly_rate" value="350000" class="form-input !py-1.5 text-xs" required>
                    </div>
                    <div>
                        <label class="form-label text-xs">Tarif / Hari (Rp)</label>
                        <input type="number" step="0.01" min="0" name="daily_rate" value="2500000" class="form-input !py-1.5 text-xs" required>
                    </div>
                </div>
                <button type="submit" class="btn-primary w-full text-xs">+ Tambah Unit Alat</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>Kode &amp; Nama Unit</th>
                    <th>Kategori</th>
                    <th>Kepemilikan</th>
                    <th>Hour Meter</th>
                    <th>Tarif Harian</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($equipments as $eq)
                    <tr>
                        <td>
                            <div class="font-bold text-slate-900">{{ $eq->nama }}</div>
                            <div class="text-xs font-mono text-slate-500">{{ $eq->kode_alat }}</div>
                        </td>
                        <td class="text-xs">{{ $eq->category->nama ?? '—' }}</td>
                        <td class="text-xs">{{ $eq->ownership_type === 'owned' ? 'Milik Internal' : 'Sewa Vendor' }}</td>
                        <td class="text-xs font-mono font-bold">{{ number_format($eq->hour_meter_current, 1) }} HM</td>
                        <td class="text-xs font-bold">Rp {{ number_format($eq->daily_rate, 0, ',', '.') }}</td>
                        <td><span class="badge bg-slate-100 text-slate-800 text-[10px]">{{ strtoupper($eq->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-8 text-xs text-slate-400">Belum ada unit alat berat terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $equipments->links() }}</div>
    </div>
</div>
@endsection
