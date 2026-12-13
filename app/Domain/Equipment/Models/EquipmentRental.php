<?php

namespace App\Domain\Equipment\Models;

use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentRental extends Model
{
    public const DIRECTION_OUTBOUND_CLIENT = 'outbound_to_client';
    public const DIRECTION_INBOUND_VENDOR = 'inbound_from_vendor';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'no_rental',
        'direction',
        'proyek_id',
        'supplier_id',
        'client_name',
        'equipment_id',
        'start_date',
        'end_date',
        'rate_type',
        'rate_amount',
        'estimated_total',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'start_date'      => 'date',
        'end_date'        => 'date',
        'rate_amount'     => 'decimal:2',
        'estimated_total' => 'decimal:2',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
