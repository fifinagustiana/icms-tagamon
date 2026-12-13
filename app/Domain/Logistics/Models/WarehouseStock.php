<?php

namespace App\Domain\Logistics\Models;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStock extends Model
{
    protected $fillable = [
        'warehouse_id',
        'material_id',
        'qty_on_hand',
        'qty_reserved',
        'qty_quarantine',
        'stok_minimum',
    ];

    protected $casts = [
        'qty_on_hand'    => 'float',
        'qty_reserved'   => 'float',
        'qty_quarantine' => 'float',
        'stok_minimum'   => 'float',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function availableQty(): float
    {
        return max(0.0, round((float) $this->qty_on_hand - (float) $this->qty_reserved, 3));
    }
}
