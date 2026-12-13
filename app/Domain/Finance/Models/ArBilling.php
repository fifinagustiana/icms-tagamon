<?php

namespace App\Domain\Finance\Models;

use App\Domain\Equipment\Models\EquipmentRental;
use App\Domain\Execution\Models\ProgressVerification;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArBilling extends Model
{
    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'no_tagihan',
        'proyek_id',
        'progress_verification_id',
        'equipment_rental_id',
        'client_name',
        'tanggal',
        'jatuh_tempo',
        'nilai_bruto',
        'retensi_amount',
        'tax_amount',
        'nilai_netto',
        'received_amount',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tanggal'         => 'date',
        'jatuh_tempo'     => 'date',
        'nilai_bruto'     => 'decimal:2',
        'retensi_amount'  => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'nilai_netto'     => 'decimal:2',
        'received_amount' => 'decimal:2',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function progressVerification(): BelongsTo
    {
        return $this->belongsTo(ProgressVerification::class, 'progress_verification_id');
    }

    public function equipmentRental(): BelongsTo
    {
        return $this->belongsTo(EquipmentRental::class, 'equipment_rental_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(ArReceipt::class, 'ar_billing_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->nilai_netto - (float) $this->received_amount, 2));
    }
}
