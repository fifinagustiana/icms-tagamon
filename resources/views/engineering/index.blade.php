@extends('layouts.admin')

@section('title', 'Engineering & Perencanaan Proyek')
@section('subtitle', 'Kelola WBS, Bill of Quantities (BOQ), RAB (Budget Versioning), dan Jadwal Gantt Proyek')

@section('content')
<div class="card table-wrap overflow-x-auto bg-white">
    <table>
        <thead>
            <tr>
                <th>Proyek</th>
                <th>WBS</th>
                <th>BOQ</th>
                <th>Versi RAB</th>
                <th>Jadwal Task</th>
                <th class="text-right">Workspace Engineering</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proyeks as $proyek)
                <tr>
                    <td>
                        <div class="font-bold text-slate-900">{{ $proyek->nama }}</div>
                        <div class="text-xs text-slate-500">{{ $proyek->kode_proyek ?: '—' }} • {{ $proyek->klien ?: '—' }}</div>
                    </td>
                    <td class="text-xs font-bold">{{ $proyek->wbs_items_count }} item</td>
                    <td class="text-xs font-bold">{{ $proyek->boq_items_count }} item</td>
                    <td class="text-xs font-bold">{{ $proyek->budget_versions_count }} versi</td>
                    <td class="text-xs font-bold">{{ $proyek->tasks_count }} task</td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('engineering.wbs-boq', $proyek) }}" class="btn-outline !py-1.5 !px-3 text-xs">WBS &amp; BOQ</a>
                            <a href="{{ route('engineering.rab', $proyek) }}" class="btn-outline !py-1.5 !px-3 text-xs">RAB &amp; Revisi</a>
                            <a href="{{ route('engineering.schedule', $proyek) }}" class="btn-dark !py-1.5 !px-3 text-xs">Gantt Jadwal</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-8 text-slate-500">Belum ada proyek yang dapat diakses.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $proyeks->links() }}</div>
@endsection
