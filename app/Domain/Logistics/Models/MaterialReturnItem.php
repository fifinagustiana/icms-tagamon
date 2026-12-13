<?php

namespace App\Domain\Logistics\Models;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialReturnItem extends Model
{
    protected $fillable = [
        'material_return_id',
        'material_id',
        'qty',
        'condition_status',
        'unit_cost',
        'total_cost',
    ];

    protected $casts = [
        'qty'        => 'float',
        'unit_cost'  => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function materialReturn(): BelongsTo
    {
        return $this->belongsTo(MaterialReturn::class, 'material_return_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
