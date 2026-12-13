@extends('layouts.admin')

@section('title', 'RAB & Budget Versioning')
@section('subtitle', $proyek->nama)

@section('content')
<div class="flex flex-wrap gap-2 mb-5">
    <a href="{{ route('engineering.wbs-boq', $proyek) }}" class="btn-outline text-xs">WBS &amp; BOQ</a>
    <a href="{{ route('engineering.rab', $proyek) }}" class="btn-dark text-xs">RAB &amp; Budget Versioning</a>
    <a href="{{ route('engineering.schedule', $proyek) }}" class="btn-outline text-xs">Jadwal &amp; Gantt Chart</a>
    <a href="{{ route('data-proyek.show', $proyek) }}" class="btn-outline text-xs ml-auto">Kembali ke Proyek</a>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <!-- VERSI RAB -->
    <div class="card p-5 bg-white h-fit space-y-4">
        <h3 class="font-display font-bold text-base text-slate-900">Riwayat Versi RAB</h3>

        <form method="POST" action="{{ route('engineering.rab.versions.store', $proyek) }}" class="space-y-2 pb-4 border-b border-slate-200">
            @csrf
            <input type="text" name="judul" placeholder="Judul Draft RAB Baru (cth. RAB Awal)" class="form-input !py-1.5 text-xs" required>
            <input type="text" name="catatan" placeholder="Catatan versi (opsional)" class="form-input !py-1.5 text-xs">
            <button type="submit" class="btn-primary w-full text-xs">+ Buat Versi RAB Baru</button>
        </form>

        <div class="space-y-2">
            @forelse($versions as $v)
                <a href="{{ route('engineering.rab', [$proyek, 'version_id' => $v->id]) }}"
                   class="block p-3 rounded-xl border transition {{ $selectedVersion?->id === $v->id ? 'border-slate-900 bg-slate-50' : 'border-slate-200 hover:bg-slate-50' }}">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-xs text-slate-900">v{{ $v->version_number }} — {{ $v->judul }}</span>
                        <span class="badge bg-slate-100 text-slate-800 border border-slate-200 text-[10px]">{{ strtoupper($v->status) }}</span>
                    </div>
                    <div class="text-xs font-bold text-emerald-700 mt-1">Rp {{ number_format($v->total_anggaran, 0, ',', '.') }}</div>
                    @if($v->parent_version_id)
                        <div class="text-[10px] text-slate-400 mt-0.5">Revisi dari versi sebelumnya</div>
                    @endif
                </a>
            @empty
                <p class="text-xs text-slate-400">Belum ada versi RAB.</p>
            @endforelse
        </div>
    </div>

    <!-- DETAIL VERSI TERPILIH -->
    <div class="lg:col-span-2 space-y-5">
        @if($selectedVersion)
            <div class="card p-5 bg-white">
                <div class="flex items-start justify-between flex-wrap gap-3 mb-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-display font-bold text-lg text-slate-900">RAB v{{ $selectedVersion->version_number }} — {{ $selectedVersion->judul }}</h3>
                            <span class="badge bg-slate-100 text-slate-800 border border-slate-200 text-xs">{{ strtoupper($selectedVersion->status) }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Total Anggaran: <strong class="text-emerald-700">Rp {{ number_format($selectedVersion->total_anggaran, 0, ',', '.') }}</strong>
                            @if($selectedVersion->approved_at)
                                • Disetujui {{ $selectedVersion->approved_at->format('d M Y') }} oleh {{ $selectedVersion->approver->name ?? '-' }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if($selectedVersion->isEditable())
                            <form method="POST" action="{{ route('engineering.rab.versions.submit', $selectedVersion) }}">
                                @csrf
                                <button type="submit" class="btn-mint text-xs">Ajukan Approval RAB</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('engineering.rab.versions.revise', $selectedVersion) }}" class="flex gap-1.5">
                                @csrf
                                <input type="text" name="judul" value="Revisi {{ $selectedVersion->judul }}" class="form-input !py-1.5 text-xs w-48" required>
                                <button type="submit" class="btn-dark text-xs">Buat Revisi Baru</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if($selectedVersion->isEditable())
                    <form method="POST" action="{{ route('engineering.rab.items.store', $selectedVersion) }}" class="grid sm:grid-cols-4 gap-3 pt-4 border-t border-slate-200">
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
                            <label class="form-label text-xs">Kategori Biaya</label>
                            <select name="cost_category" class="form-select !py-1.5 text-xs" required>
                                @foreach($costCategories as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label text-xs">Uraian Biaya</label>
                            <input type="text" name="uraian" placeholder="cth. Sewa Excavator 200 Jam + BBM" class="form-input !py-1.5 text-xs" required>
                        </div>
                        <div>
                            <label class="form-label text-xs">Ref. BOQ (Opsional)</label>
                            <select name="boq_item_id" class="form-select !py-1.5 text-xs">
                                <option value="">-- Tidak terkait BOQ --</option>
                                @foreach($boqItems as $b)
                                    <option value="{{ $b->id }}">{{ $b->kode_item }} — {{ $b->uraian }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-xs">Satuan</label>
                            <input type="text" name="satuan" placeholder="jam / m3 / ls" class="form-input !py-1.5 text-xs" required>
                        </div>
                        <div>
                            <label class="form-label text-xs">Volume</label>
                            <input type="number" step="0.001" min="0.001" name="volume" class="form-input !py-1.5 text-xs" required>
                        </div>
                        <div>
                            <label class="form-label text-xs">Harga Satuan (Rp)</label>
                            <input type="number" step="0.01" min="0" name="harga_satuan" class="form-input !py-1.5 text-xs" required>
                        </div>
                        <div class="sm:col-span-4 flex justify-end">
                            <button type="submit" class="btn-primary text-xs">+ Tambah Item Anggaran</button>
                        </div>
                    </form>
                @else
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-semibold">
                        Versi RAB ini berstatus <strong>{{ strtoupper($selectedVersion->status) }}</strong> dan terkunci. Untuk perubahan anggaran, klik <strong>Buat Revisi Baru</strong> agar riwayat versi tetap terjaga.
                    </div>
                @endif
            </div>

            <div class="card table-wrap overflow-x-auto bg-white">
                <table>
                    <thead>
                        <tr>
                            <th>WBS &amp; Kategori</th>
                            <th>Uraian</th>
                            <th>Volume</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($selectedVersion->items as $item)
                            <tr>
                                <td class="text-xs">
                                    <div class="font-mono font-bold">{{ $item->wbsItem->kode_wbs ?? '' }}</div>
                                    <span class="badge bg-slate-100 text-slate-700 text-[10px]">{{ strtoupper($item->cost_category) }}</span>
                                </td>
                                <td class="text-xs font-bold text-slate-900">{{ $item->uraian }}</td>
                                <td class="text-xs">{{ number_format($item->volume, 3) }} {{ $item->satuan }}</td>
                                <td class="text-xs">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-xs font-bold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    @if($selectedVersion->isEditable())
                                        <form method="POST" action="{{ route('engineering.rab.items.destroy', $item) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-outline !py-1 !px-2.5 text-xs text-red-600">Hapus</button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400">Terkunci</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-8 text-xs text-slate-400">Belum ada rincian biaya pada versi RAB ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="card p-8 bg-white text-center text-xs text-slate-500">
                Buat versi RAB pertama di panel sebelah kiri untuk mulai menyusun anggaran proyek.
            </div>
        @endif
    </div>
</div>
@endsection
