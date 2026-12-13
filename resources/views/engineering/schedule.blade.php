@extends('layouts.admin')

@section('title', 'Penjadwalan & Gantt Chart')
@section('subtitle', $proyek->nama)

@section('content')
<div class="flex flex-wrap gap-2 mb-5">
    <a href="{{ route('engineering.wbs-boq', $proyek) }}" class="btn-outline text-xs">WBS &amp; BOQ</a>
    <a href="{{ route('engineering.rab', $proyek) }}" class="btn-outline text-xs">RAB &amp; Budget Versioning</a>
    <a href="{{ route('engineering.schedule', $proyek) }}" class="btn-dark text-xs">Jadwal &amp; Gantt Chart</a>
    <a href="{{ route('data-proyek.show', $proyek) }}" class="btn-outline text-xs ml-auto">Kembali ke Proyek</a>
</div>

<div class="card p-5 bg-white mb-6">
    <h3 class="font-display font-bold text-base text-slate-900 mb-3">Tambah Task Pekerjaan</h3>
    <form method="POST" action="{{ route('engineering.tasks.store', $proyek) }}" class="grid sm:grid-cols-6 gap-3">
        @csrf
        <div class="sm:col-span-2">
            <label class="form-label text-xs">Nama Pekerjaan</label>
            <input type="text" name="nama" placeholder="cth. Cut & Fill Zona A" class="form-input !py-1.5 text-xs" required>
            @error('nama') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label text-xs">WBS (Opsional)</label>
            <select name="wbs_item_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Umum --</option>
                @foreach($wbsItems as $w)
                    <option value="{{ $w->id }}">{{ $w->kode_wbs }} — {{ $w->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Mulai Rencana</label>
            <input type="date" name="planned_start" class="form-input !py-1.5 text-xs" required>
        </div>
        <div>
            <label class="form-label text-xs">Selesai Rencana</label>
            <input type="date" name="planned_end" class="form-input !py-1.5 text-xs" required>
        </div>
        <div>
            <label class="form-label text-xs">Bobot (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="bobot_rencana" value="10" class="form-input !py-1.5 text-xs" required>
        </div>
        <div class="sm:col-span-3">
            <label class="form-label text-xs">Predecessor / Ketergantungan (Opsional)</label>
            <select name="predecessor_task_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Tanpa Predecessor --</option>
                @foreach($tasks as $t)
                    <option value="{{ $t->id }}">{{ $t->nama }} ({{ $t->planned_start->format('d/m') }}–{{ $t->planned_end->format('d/m') }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Tipe Relasi</label>
            <select name="dependency_type" class="form-select !py-1.5 text-xs">
                <option value="FS">FS (Finish-to-Start)</option>
                <option value="SS">SS (Start-to-Start)</option>
                <option value="FF">FF (Finish-to-Finish)</option>
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end justify-end">
            <button type="submit" class="btn-primary w-full text-xs">+ Tambah Task ke Jadwal</button>
        </div>
    </form>
</div>

<!-- GANTT CHART TIMELINE -->
<div class="card p-5 bg-white mb-6">
    <div class="flex items-center justify-between flex-wrap gap-2 mb-4">
        <h3 class="font-display font-bold text-base text-slate-900">Visualisasi Gantt Chart Rencana</h3>
        <span class="text-xs font-semibold text-slate-500">
            Rentang: {{ $minDate->format('d M Y') }} &rarr; {{ $maxDate->format('d M Y') }} ({{ $totalSpanDays }} hari)
        </span>
    </div>

    <div class="space-y-3">
        @forelse($ganttBars as $bar)
            @php
                $t = $bar['task'];
                $barColor = match($t->status) {
                    'completed' => 'bg-emerald-600',
                    'in_progress' => 'bg-blue-600',
                    'delayed' => 'bg-red-600',
                    default => 'bg-slate-700',
                };
            @endphp
            <div class="grid md:grid-cols-12 gap-3 items-center py-2 border-b border-slate-100">
                <div class="md:col-span-4 text-xs">
                    <div class="font-bold text-slate-900">{{ $t->nama }}</div>
                    <div class="text-[11px] text-slate-500">
                        {{ $t->planned_start->format('d M') }} – {{ $t->planned_end->format('d M Y') }} ({{ $bar['duration'] }} hari) • {{ $t->progress_persen }}%
                        @if($t->predecessors->isNotEmpty())
                            • Dep: {{ $t->predecessors->pluck('nama')->implode(', ') }}
                        @endif
                    </div>
                </div>
                <div class="md:col-span-8">
                    <div class="relative h-7 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden">
                        <div class="absolute top-1 bottom-1 rounded-md {{ $barColor }} text-white text-[10px] font-bold flex items-center px-2 truncate"
                             style="left: {{ $bar['left_pct'] }}%; width: {{ $bar['width_pct'] }}%;">
                            {{ $t->progress_persen }}%
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-xs text-slate-400 text-center py-6">Belum ada task jadwal pada proyek ini.</p>
        @endforelse
    </div>
</div>

<!-- TASK TABLE -->
<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Task &amp; WBS</th>
                <th>Periode Rencana</th>
                <th>Bobot</th>
                <th>Update Status &amp; Progres</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tasks as $t)
                <tr>
                    <td>
                        <div class="font-bold text-slate-900">{{ $t->nama }}</div>
                        <div class="text-xs text-slate-500">{{ $t->wbsItem ? ($t->wbsItem->kode_wbs . ' — ' . $t->wbsItem->nama) : 'Umum' }}</div>
                    </td>
                    <td class="text-xs text-slate-600">{{ $t->planned_start->format('d M Y') }} &rarr; {{ $t->planned_end->format('d M Y') }}</td>
                    <td class="text-xs font-bold">{{ $t->bobot_rencana }}%</td>
                    <td>
                        <form method="POST" action="{{ route('engineering.tasks.update', $t) }}" class="flex items-center gap-2">
                            @csrf @method('PATCH')
                            <select name="status" class="form-select !py-1 !px-2 text-xs w-32">
                                <option value="planned" @selected($t->status==='planned')>Planned</option>
                                <option value="in_progress" @selected($t->status==='in_progress')>In Progress</option>
                                <option value="completed" @selected($t->status==='completed')>Completed</option>
                                <option value="delayed" @selected($t->status==='delayed')>Delayed</option>
                            </select>
                            <input type="number" step="0.01" min="0" max="100" name="progress_persen" value="{{ $t->progress_persen }}" class="form-input !py-1 !px-2 text-xs w-20">
                            <button type="submit" class="btn-outline !py-1 !px-2.5 text-xs">Update</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
