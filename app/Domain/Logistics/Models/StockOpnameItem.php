<?php

namespace App\Domain\Logistics\Models;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    protected $fillable = [
        'stock_opname_id',
        'material_id',
        'system_qty',
        'physical_qty',
        'variance_qty',
        'unit_cost',
        'notes',
    ];

    protected $casts = [
        'system_qty'   => 'float',
        'physical_qty' => 'float',
        'variance_qty' => 'float',
        'unit_cost'    => 'decimal:2',
    ];

    public function opname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
