@extends('layouts.admin')

@section('title', 'Hutang Usaha (Accounts Payable / AP)')
@section('subtitle', 'Catat invoice tagihan supplier/subkontraktor dan pembayaran bertahap')

@section('content')
@include('partials.module-tabs', ['tabs' => [
    ['label' => 'Cost Control Proyek', 'url' => route('finance.cost-control.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('finance.manage')],
    ['label' => 'Hutang Vendor (AP)', 'url' => route('finance.ap.index'), 'active' => true, 'visible' => auth()->user()?->hasPermission('finance.manage')],
    ['label' => 'Piutang & Termin (AR)', 'url' => route('finance.ar.index'), 'active' => false, 'visible' => auth()->user()?->hasPermission('finance.manage')],
]])
<div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-5 bg-white h-fit">
        <h3 class="font-display font-bold text-base text-slate-900 mb-3">Catat AP Invoice Baru</h3>
        <form method="POST" action="{{ route('finance.ap.store') }}" class="space-y-3">
            @csrf
            <input type="text" name="no_invoice" placeholder="No. Invoice Vendor (otomatis jika kosong)" class="form-input !py-1.5 text-xs">
            <select name="proyek_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Proyek (Opsional) --</option>
                @foreach($proyeks as $p)
                    <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
            </select>
            <select name="supplier_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Supplier / Vendor (Opsional) --</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}">{{ $s->nama }}</option>
                @endforeach
            </select>
            <select name="purchase_order_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Non-PO / Biaya Langsung --</option>
                @foreach($purchaseOrders as $po)
                    <option value="{{ $po->id }}">{{ $po->no_po }} (Rp {{ number_format($po->total_amount, 0, ',', '.') }})</option>
                @endforeach
            </select>
            <select name="cost_code_id" class="form-select !py-1.5 text-xs">
                <option value="">-- Cost Code (Untuk Non-PO) --</option>
                @foreach($costCodes as $cc)
                    <option value="{{ $cc->id }}">{{ $cc->kode }} — {{ $cc->nama }}</option>
                @endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="text-[10px] font-bold text-slate-500">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-500">Jatuh Tempo</label>
                    <input type="date" name="jatuh_tempo" value="{{ now()->addDays(30)->toDateString() }}" class="form-input !py-1.5 text-xs" required>
                </div>
            </div>
            <input type="number" step="0.01" min="1" name="total_amount" placeholder="Total Tagihan (Rp)" class="form-input !py-1.5 text-xs" required>
            <button type="submit" class="btn-primary w-full text-xs">Simpan AP Invoice</button>
        </form>
    </div>

    <div class="lg:col-span-2 card table-wrap overflow-x-auto bg-white">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice &amp; Mitra</th>
                    <th>Total / Terbayar</th>
                    <th>Status</th>
                    <th>Catat Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="text-xs">
                            <div class="font-mono font-bold">{{ $inv->no_invoice }}</div>
                            <div class="text-slate-600">{{ $inv->supplier->nama ?? 'Direct Vendor' }} • {{ $inv->proyek->nama ?? 'Umum' }}</div>
                            <div class="text-slate-400">Jatuh tempo: {{ $inv->jatuh_tempo->format('d M Y') }}</div>
                        </td>
                        <td class="text-xs">
                            <div class="font-bold">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</div>
                            <div class="text-emerald-700">Terbayar: Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}</div>
                        </td>
                        <td><span class="badge bg-slate-100 text-[10px]">{{ strtoupper($inv->status) }}</span></td>
                        <td>
                            @if(in_array($inv->status, ['unpaid', 'partial']))
                                <form method="POST" action="{{ route('finance.ap.payments.store', $inv) }}" class="flex gap-1 items-center">
                                    @csrf
                                    <input type="hidden" name="tanggal_bayar" value="{{ now()->toDateString() }}">
                                    <input type="hidden" name="metode" value="transfer">
                                    <input type="number" step="0.01" min="1" max="{{ $inv->remainingAmount() }}" name="amount" value="{{ $inv->remainingAmount() }}" class="form-input !py-1 text-xs w-28" required>
                                    <button type="submit" class="btn-mint !py-1 !px-2 text-[11px] shrink-0">Bayar</button>
                                </form>
                            @else
                                <span class="text-xs text-emerald-700 font-bold">Lunas</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-8 text-xs text-slate-400">Belum ada AP Invoice.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $invoices->links() }}</div>
    </div>
</div>
@endsection
