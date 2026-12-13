@extends('layouts.admin')

@section('title', 'Detail Persetujuan #' . $approval->id)
@section('subtitle', $approval->workflow->name)

@section('content')
@php $currentStep = $approval->currentStepDefinition(); @endphp

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">
        <div class="card p-6 bg-white">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display font-bold text-base text-slate-900">Informasi Pengajuan</h3>
                <span class="badge bg-slate-100 text-slate-800 border border-slate-200 text-xs">{{ strtoupper($approval->status) }}</span>
            </div>

            <dl class="grid sm:grid-cols-2 gap-3 text-xs">
                <div><dt class="text-slate-500">Dokumen</dt><dd class="font-bold text-slate-900">{{ class_basename($approval->approvable_type) }} #{{ $approval->approvable_id }}</dd></div>
                <div><dt class="text-slate-500">Proyek</dt><dd class="font-bold text-slate-900">{{ $approval->proyek->nama ?? 'Global / Umum' }}</dd></div>
                <div><dt class="text-slate-500">Pengaju</dt><dd class="font-bold text-slate-900">{{ $approval->requester->name ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Nilai Pengajuan</dt><dd class="font-bold text-slate-900">Rp {{ number_format($approval->amount, 0, ',', '.') }}</dd></div>
            </dl>
            @if($approval->notes)
                <p class="mt-4 p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700">{{ $approval->notes }}</p>
            @endif
        </div>

        <div class="card p-6 bg-white">
            <h3 class="font-display font-bold text-base text-slate-900 mb-4">Riwayat Keputusan (Immutable Audit)</h3>
            <div class="space-y-3">
                @foreach($approval->actions as $act)
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 text-xs">
                        <div class="flex justify-between font-bold text-slate-900">
                            <span>{{ strtoupper($act->action) }} — {{ $act->actor->name ?? 'System' }}</span>
                            <span class="text-slate-500">{{ $act->acted_at->format('d M Y H:i') }}</span>
                        </div>
                        @if($act->comment)
                            <p class="text-slate-600 mt-1">{{ $act->comment }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card p-6 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Aksi Persetujuan</h3>

        @if($approval->status === 'pending' && auth()->user()->hasPermission('core.approvals.act'))
            <p class="text-xs text-slate-600 mb-4">
                Step aktif: <strong>{{ $currentStep?->step_name ?? '-' }}</strong><br>
                Wewenang Role: <strong>{{ $currentStep?->role?->name ?? '-' }}</strong>
            </p>
            <form method="POST" action="{{ route('core.approvals.act', $approval) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="form-label">Catatan Keputusan</label>
                    <textarea name="comment" rows="3" class="form-textarea" placeholder="Wajib diisi jika menolak pengajuan...">{{ old('comment') }}</textarea>
                    @error('comment') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-2">
                    <button type="submit" name="decision" value="approved" class="btn-mint w-full text-xs">Setujui (Approve)</button>
                    <button type="submit" name="decision" value="rejected" class="btn-primary w-full text-xs">Tolak (Reject)</button>
                </div>
            </form>
        @else
            <p class="text-xs text-slate-500">Pengajuan ini berstatus <strong>{{ $approval->status }}</strong>.</p>
        @endif

        <div class="mt-4 pt-4 border-t border-slate-200">
            <a href="{{ route('core.approvals.index') }}" class="btn-outline w-full text-center block text-xs">Kembali ke Daftar</a>
        </div>
    </div>
</div>
@endsection
