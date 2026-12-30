@extends('layouts.admin')

@section('title', 'Manajemen Dokumen Proyek')
@section('subtitle', 'Arsip terpusat kontrak, gambar kerja, BOQ, RAB, izin K3, dan dokumen pendukung')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'User & Akses Proyek', 'url' => route('core.users.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('core.users.manage')],
    ['label' => 'Dokumen Proyek', 'url' => route('core.documents.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('core.documents.view')],
    ['label' => 'Audit Trail', 'url' => route('core.audit-logs.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('core.audit.view')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    @if(auth()->user()->hasPermission('core.documents.manage'))
        <div class="card p-5 bg-white h-fit">
            <h3 class="font-display font-bold text-base text-slate-900 mb-3">Unggah Dokumen Baru</h3>
            <form method="POST" action="{{ route('core.documents.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label class="form-label text-xs">Proyek Terkait</label>
                    <select name="proyek_id" class="form-select text-xs" required>
                        <option value="">-- Pilih Proyek --</option>
                        @foreach($proyeks as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    @error('proyek_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label text-xs">Judul Dokumen</label>
                    <input type="text" name="title" class="form-input text-xs" placeholder="cth. Kontrak Kerja & DED Jalan" required>
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label text-xs">Kategori</label>
                    <select name="category" class="form-select text-xs" required>
                        <option value="contract">Kontrak</option>
                        <option value="drawing">Gambar Kerja (DED)</option>
                        <option value="boq">BOQ</option>
                        <option value="rab">RAB / Budget</option>
                        <option value="permit">Perizinan</option>
                        <option value="hse">Dokumen K3 / HSE</option>
                        <option value="invoice">Invoice / Keuangan</option>
                        <option value="general">Umum</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Berkas (PDF/Office/Gambar, maks. 10MB)</label>
                    <input type="file" name="file" class="form-input text-xs" required>
                    @error('file') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-primary w-full text-xs">Unggah Dokumen</button>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()->hasPermission('core.documents.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>Judul & Berkas</th>
                    <th>Kategori</th>
                    <th>Proyek</th>
                    <th>Diunggah Oleh</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                    <tr>
                        <td>
                            <div class="font-bold text-slate-900">{{ $doc->title }}</div>
                            <div class="text-[11px] text-slate-500">{{ $doc->original_name }} ({{ number_format($doc->file_size / 1024, 1) }} KB)</div>
                        </td>
                        <td><span class="badge bg-slate-100 text-slate-700 border border-slate-200 text-[10px]">{{ strtoupper($doc->category) }}</span></td>
                        <td class="text-xs text-slate-700">{{ $doc->proyek->nama ?? '—' }}</td>
                        <td class="text-xs text-slate-600">{{ $doc->uploader->name ?? '-' }}</td>
                        <td class="text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('core.documents.download', $doc) }}" class="btn-outline !py-1 !px-2.5 text-xs">Unduh</a>
                                @if(auth()->user()->hasPermission('core.documents.manage'))
                                    <form method="POST" action="{{ route('core.documents.destroy', $doc) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-outline !py-1 !px-2.5 text-xs text-red-600">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-slate-500">Belum ada dokumen diunggah.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $documents->links() }}</div>
    </div>
</div>
@endsection
