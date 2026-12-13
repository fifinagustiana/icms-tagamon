<?php

namespace App\Domain\Logistics\Models;

use App\Models\Material;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryLedger extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'warehouse_id',
        'material_id',
        'proyek_id',
        'trx_type',
        'qty_in',
        'qty_out',
        'balance_after',
        'unit_cost',
        'total_cost',
        'reference_type',
        'reference_id',
        'no_referensi',
        'notes',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'qty_in'        => 'float',
        'qty_out'       => 'float',
        'balance_after' => 'float',
        'unit_cost'     => 'decimal:2',
        'total_cost'    => 'decimal:2',
        'created_at'    => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
