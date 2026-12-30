@extends('layouts.admin')

@section('title', 'Piutang Usaha & Termin (AR)')
@section('subtitle', 'Penagihan termin proyek berdasarkan progres terverifikasi & kontrak sewa alat')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Cost Control Proyek', 'url' => route('finance.cost-control.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('finance.manage')],
    ['label' => 'Hutang Vendor (AP)', 'url' => route('finance.ap.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('finance.manage')],
    ['label' => 'Piutang & Termin (AR)', 'url' => route('finance.ar.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('finance.manage')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Buat Tagihan AR / Termin Baru</h3>
        <form method="POST" action="{{ route('finance.ar.store') }}" class="space-y-3">
            @csrf
            <input type="text" name="no_tagihan" placeholder="No. Tagihan (otomatis jika kosong)" class="form-input !py-1.5 text-xs">
            <select name="proyek_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Proyek (Opsional) --</option>
                @foreach($proyeks as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <select name="progress_verification_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Ref. Progres Disetujui (Opsional) --</option>
                @foreach($approvedProgress as $ap)
                    <option value="{{ $ap->id }}">{{ $ap->no_opname_progres }} ({{ $ap->persen_progres_item }}%)</option>
                @endforeach
            </select>
            <input type="text" name="client_name" placeholder="Nama Klien / Pemberi Kerja" class="form-input !py-1.5 text-xs" required>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                <input type="date" name="jatuh_tempo" value="{{ now()->addDays(30)->toDateString() }}" class="form-input !py-1.5 text-xs" required>
            </div>
            <input type="number" step="0.01" min="1" name="nilai_bruto" placeholder="Nilai Bruto (Rp)" class="form-input !py-1.5 text-xs" required>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.01" min="0" name="retensi_amount" placeholder="Retensi (Rp, auto 0)" class="form-input !py-1.5 text-xs">
                <input type="number" step="0.01" min="0" name="tax_amount" value="0" placeholder="PPN (Rp)" class="form-input !py-1.5 text-xs">
            </div>
            <button type="submit" class="btn-primary w-full text-xs">Terbitkan Tagihan AR</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Tagihan &amp; Klien</th>
                    <th>Netto / Diterima</th>
                    <th>Status</th>
                    <th>Catat Penerimaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($billings as $b)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold text-blue-700">{{ $b->no_tagihan }}</div>
                            <div class="font-bold">{{ $b->client_name }}</div>
                            <div class="text-slate-400">{{ $b->proyek->nama ?? 'Sewa Alat' }} • Tempo: {{ $b->jatuh_tempo->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div class="font-bold">Rp {{ number_format($b->nilai_netto, 0, ',', '.') }}</div>
                            <div class="text-emerald-700">Masuk: Rp {{ number_format($b->received_amount, 0, ',', '.') }}</div>
                        </td>
                        <td><span class="badge bg-slate-100 text-[10px]">{{ strtoupper($b->status) }}</span></td>
                        <td>
                            @if(in_array($b->status, ['unpaid', 'partial']))
                                <form method="POST" action="{{ route('finance.ar.receipts.store', $b) }}" class="flex gap-1 items-center">
                                    @csrf
                                    <input type="hidden" name="tanggal_terima" value="{{ now()->toDateString() }}">
                                    <input type="hidden" name="metode" value="transfer">
                                    <input type="number" step="0.01" min="1" max="{{ $b->remainingAmount() }}" name="amount" value="{{ $b->remainingAmount() }}" class="form-input !py-1 text-xs w-28" required>
                                    <button type="submit" class="btn-mint !py-1 !px-2 text-[11px] shrink-0">Terima</button>
                                </form>
                            @else
                                <span class="text-xs text-emerald-700 font-bold">Lunas</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-8 text-xs text-slate-400">Belum ada tagihan AR.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $billings->links() }}</div>
    </div>
</div>
@endsection
