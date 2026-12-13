@extends('layouts.admin')

@section('title', 'WBS & Bill of Quantities (BOQ)')
@section('subtitle', $proyek->nama)

@section('content')
<div class="flex flex-wrap gap-2 mb-5">
    <a href="{{ route('engineering.wbs-boq', $proyek) }}" class="btn-dark text-xs">WBS &amp; BOQ</a>
    <a href="{{ route('engineering.rab', $proyek) }}" class="btn-outline text-xs">RAB &amp; Budget Versioning</a>
    <a href="{{ route('engineering.schedule', $proyek) }}" class="btn-outline text-xs">Jadwal &amp; Gantt Chart</a>
    <a href="{{ route('data-proyek.show', $proyek) }}" class="btn-outline text-xs ml-auto">Kembali ke Proyek</a>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <!-- WBS PANEL -->
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Struktur WBS</h3>
        <form method="POST" action="{{ route('engineering.wbs.store', $proyek) }}" class="space-y-3 mb-5 pb-4 border-b border-slate-200">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="form-label text-xs">Kode WBS</label>
                    <input type="text" name="kode_wbs" value="{{ old('kode_wbs') }}" placeholder="1.1" class="form-input !py-1.5 text-xs" required>
                    @error('kode_wbs') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label text-xs">Bobot (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="bobot_persen" value="{{ old('bobot_persen', 10) }}" class="form-input !py-1.5 text-xs" required>
                </div>
            </div>
            <div>
                <label class="form-label text-xs">Induk WBS (Opsional)</label>
                <select name="parent_id" class="form-select !py-1.5 text-xs">
                    <option value="">-- Root WBS --</option>
                    @foreach($wbsItems as $w)
                        <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label text-xs">Nama Pekerjaan WBS</label>
                <input type="text" name="nama" value="{{ old('nama') }}" placeholder="cth. Pekerjaan Tanah & Cut Fill" class="form-input !py-1.5 text-xs" required>
                @error('nama') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-primary w-full text-xs">+ Tambah WBS</button>
        </form>

        <div class="space-y-2">
            @forelse($wbsItems as $w)
                <div class="p-2.5 rounded-lg border border-slate-200 flex items-center justify-between text-xs {{ $w->parent_id ? 'ml-4 bg-slate-50' : 'bg-white' }}">
                    <div>
                        <span class="font-mono font-bold text-blue-700">{{ $w->kode_wbs }}</span>
                        <span class="font-bold text-slate-900 ml-1">{{ $w->nama }}</span>
                        <div class="text-[11px] text-slate-500">Bobot: {{ $w->bobot_persen }}%</div>
                    </div>
                    <form method="POST" action="{{ route('engineering.wbs.destroy', $w) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 font-bold text-[11px] hover:underline">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada WBS.</p>
            @endforelse
        </div>
    </div>

    <!-- BOQ PANEL -->
    <div class="lg:col-span-2 space-y-5">
        <div class="card p-5 bg-white">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-display font-bold text-base text-slate-900">Tambah Item Bill of Quantities (BOQ)</h3>
                <span class="badge bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs">
                    Total BOQ: Rp {{ number_format($totalBoq, 0, ',', '.') }}
                </span>
            </div>

            <form method="POST" action="{{ route('engineering.boq.store', $proyek) }}" class="grid sm:grid-cols-4 gap-3">
                @csrf
                <div>
                    <label class="form-label text-xs">WBS</label>
                    <select name="wbs_item_id" class="form-select !py-1.5 text-xs" required>
                        <option value="">-- Pilih WBS --</option>
                        @foreach($wbsItems as $w)
                            <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Kode Item</label>
                    <input type="text" name="kode_item" placeholder="BOQ-01" class="form-input !py-1.5 text-xs" required>
                    @error('kode_item') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label text-xs">Uraian Pekerjaan / Item</label>
                    <input type="text" name="uraian" placeholder="cth. Galian Tanah Keras & Pembuangan" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Link Material (Opsional)</label>
                    <select name="material_id" class="form-select !py-1.5 text-xs">
                        <option value="">-- Non-Material / Jasa --</option>
                        @foreach($materials as $m)
                            <option value="{{ $m->id }}">{{ $m->kode_material }} — {{ $m->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Satuan</label>
                    <input type="text" name="satuan" placeholder="m3 / sak / m2" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Volume Kontrak</label>
                    <input type="number" step="0.001" min="0.001" name="volume_kontrak" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="form-label text-xs">Harga Satuan (Rp)</label>
                    <input type="number" step="0.01" min="0" name="harga_satuan" class="form-input !py-1.5 text-xs" required>
                </div>
                <div class="sm:col-span-4 flex justify-end">
                    <button type="submit" class="btn-dark text-xs">+ Tambah Item BOQ</button>
                </div>
            </form>
        </div>

        <div class="card table-wrap overflow-x-auto bg-white">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; WBS</th>
                        <th>Uraian Item</th>
                        <th>Volume</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($boqItems as $b)
                        <tr>
                            <td class="text-xs">
                                <div class="font-mono font-bold text-slate-900">{{ $b->kode_item }}</div>
                                <div class="text-[11px] text-slate-500">{{ $b->wbsItem->kode_wbs ?? '' }}</div>
                            </td>
                            <td class="text-xs font-bold text-slate-900">
                                {{ $b->uraian }}
                                @if($b->material)
                                    <div class="text-[10px] text-blue-600">Material: {{ $b->material->nama }}</div>
                                @endif
                            </td>
                            <td class="text-xs font-semibold">{{ number_format($b->volume_kontrak, 3) }} {{ $b->satuan }}</td>
                            <td class="text-xs">Rp {{ number_format($b->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-xs font-bold text-emerald-700">Rp {{ number_format($b->subtotal, 0, ',', '.') }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('engineering.boq.destroy', $b) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-outline !py-1 !px-2.5 text-xs text-red-600">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-xs text-slate-400">Belum ada item BOQ.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
