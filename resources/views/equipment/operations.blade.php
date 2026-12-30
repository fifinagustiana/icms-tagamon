@extends('layouts.admin')

@section('title', 'Operasional Alat Berat, Sewa & Maintenance')
@section('subtitle', 'Penugasan proyek anti-bentrok jadwal, kontrak sewa, log HM harian, dan pemeliharaan')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Master Armada Alat', 'url' => route('equipment.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('equipment.manage')],
    ['label' => 'Penugasan, Sewa & Log Operasi', 'url' => route('equipment.operations.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('equipment.manage')],
]])
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <!-- ASSIGNMENT FORM -->
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Penugasan / Reservasi Alat ke Proyek</h3>
        <form method="POST" action="{{ route('equipment.assignments.store') }}" class="grid sm:grid-cols-2 gap-3">
            @csrf
            <select name="equipment_id" class="form-select !py-1.5 text-xs" required>
                <option value="">-- Pilih Alat --</option>
                @foreach($equipments as $eq)
                    <option value="{{ $eq->id }}">{{ $eq->kode_alat }} — {{ $eq->nama }}</option>
                @endforeach
            </select>
            <select name="proyek_id" class="form-select !py-1.5 text-xs" required>
                <option value="">-- Pilih Proyek --</option>
                @foreach($proyeks as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <div>
                <label class="text-[10px] font-bold text-slate-500">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-input !py-1.5 text-xs" required>
                @error('start_date') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-[10px] font-bold text-slate-500">Tanggal Selesai</label>
                <input type="date" name="end_date" class="form-input !py-1.5 text-xs" required>
            </div>
            <input type="text" name="operator_name" placeholder="Nama Operator" class="form-input !py-1.5 text-xs">
            <button type="submit" class="btn-primary text-xs">Reservasi &amp; Tugaskan Alat</button>
        </form>
    </div>

    <!-- OPERATION LOG FORM -->
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Catat Log Operasi &amp; Hour Meter (HM)</h3>
        <form method="POST" action="{{ route('equipment.logs.store') }}" class="grid sm:grid-cols-3 gap-3">
            @csrf
            <select name="equipment_id" class="form-select !py-1.5 text-xs sm:col-span-2" required>
                <option value="">-- Pilih Alat --</option>
                @foreach($equipments as $eq)
                    <option value="{{ $eq->id }}">{{ $eq->kode_alat }} — {{ $eq->nama }} (HM: {{ $eq->hour_meter_current }})</option>
                @endforeach
            </select>
            <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
            <div>
                <label class="text-[10px] font-bold text-slate-500">HM Awal</label>
                <input type="number" step="0.01" name="hm_start" class="form-input !py-1.5 text-xs" required>
                @error('hm_start') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-[10px] font-bold text-slate-500">HM Akhir</label>
                <input type="number" step="0.01" name="hm_end" class="form-input !py-1.5 text-xs" required>
                @error('hm_end') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-[10px] font-bold text-slate-500">BBM (Liter)</label>
                <input type="number" step="0.01" min="0" name="fuel_used_liter" value="0" class="form-input !py-1.5 text-xs">
            </div>
            <select name="proyek_id" class="form-select !py-1.5 text-xs sm:col-span-2">
                <option value="">-- Proyek (Opsional) --</option>
                @foreach($proyeks as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-dark text-xs">Simpan Log HM</button>
        </form>
    </div>
</div>

<!-- RENTAL & MAINTENANCE FORMS -->
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Kontrak Sewa Alat (Rental)</h3>
        <form method="POST" action="{{ route('equipment.rentals.store') }}" class="grid sm:grid-cols-3 gap-2.5">
            @csrf
            <select name="direction" class="form-select !py-1.5 text-xs" required>
                <option value="outbound_to_client">Disewakan ke Klien</option>
                <option value="inbound_from_vendor">Sewa dari Vendor</option>
            </select>
            <select name="equipment_id" class="form-select !py-1.5 text-xs sm:col-span-2" required>
                @foreach($equipments as $eq)
                    <option value="{{ $eq->id }}">{{ $eq->kode_alat }} — {{ $eq->nama }}</option>
                @endforeach
            </select>
            <input type="text" name="client_name" placeholder="Nama Klien (jika sewa keluar)" class="form-input !py-1.5 text-xs">
            <input type="date" name="start_date" class="form-input !py-1.5 text-xs" required>
            <input type="date" name="end_date" class="form-input !py-1.5 text-xs" required>
            <select name="rate_type" class="form-select !py-1.5 text-xs">
                <option value="daily">Harian</option>
                <option value="hourly">Per Jam</option>
                <option value="monthly">Bulanan</option>
            </select>
            <input type="number" step="0.01" name="rate_amount" placeholder="Tarif (Rp)" class="form-input !py-1.5 text-xs" required>
            <button type="submit" class="btn-mint text-xs">Buat Kontrak Sewa</button>
        </form>
    </div>

    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Pemeliharaan Alat (Maintenance)</h3>
        <form method="POST" action="{{ route('equipment.maintenances.store') }}" class="grid sm:grid-cols-3 gap-2.5">
            @csrf
            <select name="equipment_id" class="form-select !py-1.5 text-xs sm:col-span-2" required>
                @foreach($equipments as $eq)
                    <option value="{{ $eq->id }}">{{ $eq->kode_alat }} — {{ $eq->nama }}</option>
                @endforeach
            </select>
            <select name="tipe" class="form-select !py-1.5 text-xs" required>
                <option value="preventive">Preventive</option>
                <option value="corrective">Corrective</option>
            </select>
            <input type="date" name="tanggal_mulai" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
            <input type="number" step="0.01" min="0" name="biaya" placeholder="Biaya (Rp)" value="0" class="form-input !py-1.5 text-xs">
            <button type="submit" class="btn-dark text-xs">Catat Maintenance</button>
        </form>
    </div>
</div>

<!-- ACTIVE TABLES -->
<div class="grid lg:grid-cols-2 gap-6">
    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-4 border-b border-slate-200 font-display font-bold text-sm">Daftar Penugasan &amp; Sewa</div>
        <table>
            <thead>
                <tr><th>Ref &amp; Alat</th><th>Proyek / Klien</th><th>Periode</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @foreach($assignments as $a)
                    <tr>
                        <td class="text-xs"><strong class="font-mono">{{ $a->no_assignment }}</strong><div>{{ $a->equipment->kode_alat }}</div></td>
                        <td class="text-xs">{{ $a->proyek->nama }}</td>
                        <td class="text-xs">{{ $a->start_date->format('d/m') }}–{{ $a->end_date->format('d/m/Y') }}</td>
                        <td><span class="badge bg-slate-100 text-[10px]">{{ strtoupper($a->status) }}</span></td>
                        <td>
                            @if($a->status === 'active')
                                <form method="POST" action="{{ route('equipment.assignments.complete', $a) }}">
                                    @csrf
                                    <button type="submit" class="btn-outline !py-1 !px-2 text-[11px]">Selesai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @foreach($rentals as $r)
                    <tr>
                        <td class="text-xs"><strong class="font-mono text-blue-700">{{ $r->no_rental }}</strong><div>{{ $r->equipment->kode_alat }}</div></td>
                        <td class="text-xs">{{ $r->client_name ?: ($r->supplier->nama ?? '—') }}</td>
                        <td class="text-xs">{{ $r->start_date->format('d/m') }}–{{ $r->end_date->format('d/m/Y') }}</td>
                        <td><span class="badge bg-blue-50 text-blue-700 text-[10px]">{{ strtoupper($r->status) }}</span></td>
                        <td class="text-xs font-bold">Rp {{ number_format($r->estimated_total, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-4 border-b border-slate-200 font-display font-bold text-sm">Log Operasi &amp; Maintenance</div>
        <table>
            <thead>
                <tr><th>Tanggal &amp; Alat</th><th>Detail HM / Maintenance</th><th>Biaya / Jam</th></tr>
            </thead>
            <tbody>
                @foreach($logs as $l)
                    <tr>
                        <td class="text-xs"><strong>{{ $l->equipment->kode_alat }}</strong> • {{ $l->tanggal->format('d M Y') }}</td>
                        <td class="text-xs font-mono">HM {{ $l->hm_start }} &rarr; {{ $l->hm_end }} (BBM: {{ $l->fuel_used_liter }} L)</td>
                        <td class="text-xs font-bold text-emerald-700">{{ $l->operating_hours }} jam</td>
                    </tr>
                @endforeach
                @foreach($maintenances as $m)
                    <tr>
                        <td class="text-xs"><strong class="font-mono text-amber-700">{{ $m->no_maintenance }}</strong> • {{ $m->equipment->kode_alat }}</td>
                        <td class="text-xs">{{ strtoupper($m->tipe) }} ({{ strtoupper($m->status) }})</td>
                        <td class="text-xs">
                            Rp {{ number_format($m->biaya, 0, ',', '.') }}
                            @if($m->status !== 'completed')
                                <form method="POST" action="{{ route('equipment.maintenances.complete', $m) }}" class="inline ml-2">
                                    @csrf
                                    <button type="submit" class="btn-outline !py-0.5 !px-2 text-[10px]">Selesai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
