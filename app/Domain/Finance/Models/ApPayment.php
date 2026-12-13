<?php

namespace App\Domain\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApPayment extends Model
{
    protected $fillable = [
        'no_payment',
        'ap_invoice_id',
        'tanggal_bayar',
        'amount',
        'metode',
        'referensi_bank',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tanggal_bayar' => 'date',
        'amount'        => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(ApInvoice::class, 'ap_invoice_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
