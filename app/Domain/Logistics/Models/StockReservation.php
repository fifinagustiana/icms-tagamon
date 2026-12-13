<?php

namespace App\Domain\Logistics\Models;

use App\Domain\Engineering\Models\WbsItem;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReservation extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_RELEASED = 'released';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'no_referensi',
        'warehouse_id',
        'material_id',
        'proyek_id',
        'wbs_item_id',
        'qty_reserved',
        'qty_used',
        'status',
        'needed_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'qty_reserved' => 'float',
        'qty_used'     => 'float',
        'needed_date'  => 'date',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function remainingQty(): float
    {
        return max(0.0, round((float) $this->qty_reserved - (float) $this->qty_used, 3));
    }
}
