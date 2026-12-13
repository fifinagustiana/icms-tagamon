@extends('layouts.admin')

@section('title', 'Detail Proyek & Kontrak')
@section('subtitle', ($proyek->kode_proyek ? $proyek->kode_proyek . ' • ' : '') . $proyek->nama)

@section('content')
<!-- PROJECT HEADER -->
<div class="card p-6 mb-6 bg-white border-2 border-[#E2E8F0]">
    <div class="flex items-start justify-between flex-wrap gap-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-2xl">🏗️</span>
                @if($proyek->kode_proyek)
                    <span class="badge bg-slate-100 text-slate-800 border border-slate-200 font-mono text-xs">{{ $proyek->kode_proyek }}</span>
                @endif
                <h2 class="font-display font-bold text-2xl text-[#0F172A]">{{ $proyek->nama }}</h2>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4 text-xs">
                <div>
                    <span class="text-slate-500 block">Klien / Owner</span>
                    <strong class="text-slate-900">{{ $proyek->klien ?: '—' }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block">Bidang Pekerjaan</span>
                    <strong class="text-slate-900">{{ $proyek->jenis_pekerjaan ? (\App\Models\Proyek::JENIS_PEKERJAAN[$proyek->jenis_pekerjaan] ?? $proyek->jenis_pekerjaan) : '—' }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block">Project Manager</span>
                    <strong class="text-slate-900">{{ $proyek->projectManager->name ?? '—' }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block">Nilai Kontrak Efektif</span>
                    <strong class="text-emerald-700 text-sm">Rp {{ number_format($effectiveValue, 0, ',', '.') }}</strong>
                </div>
            </div>
            <p class="text-xs font-semibold text-[#64748B] mt-3">
                📍 {{ $proyek->lokasi ?: 'Lokasi belum ditentukan' }} • 🗓️ {{ optional($proyek->tanggal_mulai)->format('d M Y') ?? '—' }} &rarr; {{ optional($proyek->tanggal_selesai)->format('d M Y') ?? '—' }} • Retensi {{ $proyek->retensi_persen ?? 5 }}%
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(auth()->user()?->hasPermission('engineering.manage'))
                <a href="{{ route('engineering.wbs-boq', $proyek) }}" class="btn-outline text-xs font-bold">WBS &amp; BOQ</a>
                <a href="{{ route('engineering.rab', $proyek) }}" class="btn-outline text-xs font-bold">RAB</a>
                <a href="{{ route('engineering.schedule', $proyek) }}" class="btn-outline text-xs font-bold">Gantt Jadwal</a>
            @endif
            @if(auth()->user()?->hasPermission('projects.update'))
                <a href="{{ route('data-proyek.edit', $proyek) }}" class="btn-primary text-white text-xs font-bold px-4 py-2 rounded-xl">Ubah Proyek</a>
            @endif
            <a href="{{ route('data-proyek.index') }}" class="btn-outline text-xs font-bold">Kembali</a>
        </div>
    </div>
</div>

<!-- KONTRAK & ADDENDUM -->
<div class="card p-6 mb-6 bg-white">
    <div class="flex items-center justify-between flex-wrap gap-3 mb-4">
        <div>
            <h3 class="font-display font-bold text-base text-slate-900">Kontrak &amp; Addendum / CCO</h3>
            <p class="text-xs text-slate-500">Kontrak berstatus aktif terkunci. Perubahan nilai atau waktu wajib melalui Addendum terotorisasi.</p>
        </div>
    </div>

    @foreach($proyek->contracts as $contract)
        <div class="border border-slate-200 rounded-xl p-4 mb-4 bg-slate-50/40">
            <div class="flex items-start justify-between flex-wrap gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-blue-700">{{ $contract->no_kontrak }}</span>
                        <span class="badge bg-slate-100 text-slate-800 border border-slate-200 text-[10px]">{{ strtoupper($contract->status) }}</span>
                    </div>
                    <h4 class="font-bold text-slate-900 mt-1">{{ $contract->judul }}</h4>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Klien: <strong>{{ $contract->pihak_klien }}</strong> •
                        Nilai Awal: <strong>Rp {{ number_format($contract->nilai_kontrak, 0, ',', '.') }}</strong> •
                        Nilai Efektif: <strong class="text-emerald-700">Rp {{ number_format($contract->effectiveContractValue(), 0, ',', '.') }}</strong> •
                        Selesai Efektif: <strong>{{ optional($contract->effectiveEndDate())->format('d M Y') }}</strong>
                    </p>
                </div>
                @if($contract->status === 'draft' && auth()->user()?->hasPermission('projects.update'))
                    <form method="POST" action="{{ route('projects.contracts.activate', $contract) }}">
                        @csrf
                        <button type="submit" class="btn-mint text-xs">Aktifkan &amp; Kunci Kontrak</button>
                    </form>
                @endif
            </div>

            <!-- ADDENDUM LIST -->
            <div class="mt-4 pl-3 border-l-2 border-slate-300 space-y-2">
                @forelse($contract->addendums as $add)
                    <div class="bg-white border border-slate-200 rounded-lg p-3 flex items-center justify-between flex-wrap gap-2 text-xs">
                        <div>
                            <span class="font-mono font-bold text-slate-700">{{ $add->no_addendum }}</span> —
                            <strong>{{ $add->judul }}</strong>
                            <span class="text-slate-500">({{ $add->perubahan_nilai >= 0 ? '+' : '' }}Rp {{ number_format($add->perubahan_nilai, 0, ',', '.') }}, {{ $add->perubahan_hari >= 0 ? '+' : '' }}{{ $add->perubahan_hari }} hari)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="badge bg-slate-100 text-slate-700 border border-slate-200 text-[10px]">{{ strtoupper($add->status) }}</span>
                            @if($add->status === 'draft' && auth()->user()?->hasPermission('projects.update'))
                                <form method="POST" action="{{ route('projects.addendums.submit', $add) }}">
                                    @csrf
                                    <button type="submit" class="btn-dark !py-1 !px-2.5 text-[11px]">Ajukan Approval</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada addendum pada kontrak ini.</p>
                @endforelse

                @if($contract->status === 'active' && auth()->user()?->hasPermission('projects.update'))
                    <form method="POST" action="{{ route('projects.addendums.store', $contract) }}" class="bg-white border border-dashed border-slate-300 rounded-lg p-3 grid sm:grid-cols-5 gap-2 mt-2">
                        @csrf
                        <input type="text" name="judul" placeholder="Judul Addendum / CCO" class="form-input !py-1.5 text-xs sm:col-span-2" required>
                        <input type="number" step="0.01" name="perubahan_nilai" placeholder="Selisih Nilai (Rp)" class="form-input !py-1.5 text-xs" required>
                        <input type="number" name="perubahan_hari" placeholder="Selisih Hari" value="0" class="form-input !py-1.5 text-xs" required>
                        <div class="flex gap-1.5">
                            <input type="date" name="tanggal_addendum" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                            <button type="submit" class="btn-primary !py-1.5 !px-3 text-xs shrink-0">+ Addendum</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endforeach

    @if(auth()->user()?->hasPermission('projects.update'))
        <details class="mt-3">
            <summary class="cursor-pointer text-xs font-bold text-[#DC2626]">+ Buat Kontrak Proyek Baru</summary>
            <form method="POST" action="{{ route('projects.contracts.store', $proyek) }}" class="mt-3 grid sm:grid-cols-3 gap-3 p-4 border border-slate-200 rounded-xl bg-slate-50">
                @csrf
                <input type="text" name="no_kontrak" placeholder="No. Kontrak (otomatis jika kosong)" class="form-input text-xs">
                <input type="text" name="judul" placeholder="Judul Kontrak" class="form-input text-xs sm:col-span-2" required>
                <input type="text" name="pihak_klien" value="{{ $proyek->klien }}" placeholder="Pihak Klien / Pemberi Kerja" class="form-input text-xs" required>
                <input type="number" step="0.01" min="0" name="nilai_kontrak" placeholder="Nilai Kontrak (Rp)" class="form-input text-xs" required>
                <input type="date" name="tanggal_kontrak" value="{{ now()->toDateString() }}" class="form-input text-xs" required>
                <div>
                    <label class="text-[10px] font-bold text-slate-500">Mulai Kontrak</label>
                    <input type="date" name="tanggal_mulai" value="{{ optional($proyek->tanggal_mulai)->format('Y-m-d') ?? now()->toDateString() }}" class="form-input text-xs" required>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-500">Selesai Kontrak</label>
                    <input type="date" name="tanggal_selesai" value="{{ optional($proyek->tanggal_selesai)->format('Y-m-d') ?? now()->addMonths(6)->toDateString() }}" class="form-input text-xs" required>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-dark w-full text-xs">Simpan Draft Kontrak</button>
                </div>
            </form>
        </details>
    @endif
</div>

<!-- MILESTONES & TEAM -->
<div class="grid lg:grid-cols-2 gap-5 mb-6">
    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Milestone Proyek</h3>
        <div class="space-y-2 mb-4">
            @forelse($proyek->milestones as $ms)
                <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between gap-2 text-xs">
                    <div>
                        <div class="font-bold text-slate-900">{{ $ms->judul }}</div>
                        <div class="text-slate-500">Target: {{ $ms->target_tanggal->format('d M Y') }} • Bobot {{ $ms->bobot_persen }}%</div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if(auth()->user()?->hasPermission('projects.update'))
                            <form method="POST" action="{{ route('projects.milestones.status', $ms) }}">
                                @csrf @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="form-select !py-1 !px-2 text-[11px]">
                                    <option value="pending" @selected($ms->status==='pending')>Pending</option>
                                    <option value="in_progress" @selected($ms->status==='in_progress')>In Progress</option>
                                    <option value="achieved" @selected($ms->status==='achieved')>Achieved</option>
                                    <option value="delayed" @selected($ms->status==='delayed')>Delayed</option>
                                </select>
                            </form>
                        @else
                            <span class="badge bg-slate-100 text-slate-700 text-[10px]">{{ strtoupper($ms->status) }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada milestone proyek.</p>
            @endforelse
        </div>

        @if(auth()->user()?->hasPermission('projects.update'))
            <form method="POST" action="{{ route('projects.milestones.store', $proyek) }}" class="grid sm:grid-cols-4 gap-2 pt-3 border-t border-slate-200">
                @csrf
                <input type="text" name="judul" placeholder="Nama Milestone" class="form-input !py-1.5 text-xs sm:col-span-2" required>
                <input type="date" name="target_tanggal" class="form-input !py-1.5 text-xs" required>
                <input type="hidden" name="status" value="pending">
                <div class="flex gap-1.5">
                    <input type="number" step="0.01" min="0" max="100" name="bobot_persen" placeholder="%" value="10" class="form-input !py-1.5 text-xs" required>
                    <button type="submit" class="btn-dark !py-1.5 !px-3 text-xs shrink-0">+</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card p-5 bg-white">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Tim Proyek (PBAC) &amp; Dokumen</h3>
        <div class="space-y-2 mb-4">
            @forelse($proyek->projectUsers as $member)
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex justify-between text-xs">
                    <span class="font-bold text-slate-900">{{ $member->user->name }}</span>
                    <span class="text-slate-600">{{ $member->project_role }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada anggota proyek terdaftar.</p>
            @endforelse
        </div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Dokumen Terlampir ({{ $proyek->documents->count() }})</h4>
        <div class="space-y-1.5">
            @forelse($proyek->documents as $doc)
                <div class="flex justify-between items-center text-xs p-2 rounded-lg border border-slate-200">
                    <span class="font-semibold text-slate-800">{{ $doc->title }}</span>
                    <a href="{{ route('core.documents.download', $doc) }}" class="text-blue-600 font-bold hover:underline">Unduh</a>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada dokumen.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- EXISTING MATERIAL LOGS -->
<div class="grid lg:grid-cols-2 gap-5">
    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
            <span>📥</span>
            <h3 class="font-display font-bold text-[#0F172A] text-base">Material Masuk ke Proyek Ini</h3>
        </div>
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Material</th><th>Jumlah</th></tr>
            </thead>
            <tbody>
                @forelse($proyek->materialMasuks as $item)
                    <tr>
                        <td class="text-xs font-semibold text-[#64748B]">{{ $item->tanggal->format('d M Y') }}</td>
                        <td class="font-bold text-[#0F172A]">{{ $item->material->nama }}</td>
                        <td class="font-bold text-[#065F46]">+{{ $item->jumlah }} {{ $item->material->satuan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-[#64748B] py-6 text-xs">Belum ada catatan material masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card table-wrap overflow-x-auto bg-white">
        <div class="p-5 pb-3 border-b-2 border-[#F3ECE1] flex items-center gap-2">
            <span>📤</span>
            <h3 class="font-display font-bold text-[#0F172A] text-base">Material Keluar ke Proyek Ini</h3>
        </div>
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Material</th><th>Jumlah</th></tr>
            </thead>
            <tbody>
                @forelse($proyek->materialKeluars as $item)
                    <tr>
                        <td class="text-xs font-semibold text-[#64748B]">{{ $item->tanggal->format('d M Y') }}</td>
                        <td class="font-bold text-[#0F172A]">{{ $item->material->nama }}</td>
                        <td class="font-bold text-[#9F1239]">-{{ $item->jumlah }} {{ $item->material->satuan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-[#64748B] py-6 text-xs">Belum ada catatan material keluar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
