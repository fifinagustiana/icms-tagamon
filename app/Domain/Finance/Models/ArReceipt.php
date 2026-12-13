<?php

namespace App\Domain\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArReceipt extends Model
{
    protected $fillable = [
        'no_receipt',
        'ar_billing_id',
        'tanggal_terima',
        'amount',
        'metode',
        'referensi_bank',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tanggal_terima' => 'date',
        'amount'         => 'decimal:2',
    ];

    public function billing(): BelongsTo
    {
        return $this->belongsTo(ArBilling::class, 'ar_billing_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
