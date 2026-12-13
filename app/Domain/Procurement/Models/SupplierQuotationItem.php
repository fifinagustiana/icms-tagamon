<?php

namespace App\Domain\Procurement\Models;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierQuotationItem extends Model
{
    protected $fillable = [
        'supplier_quotation_id',
        'material_id',
        'qty',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'qty'        => 'float',
        'unit_price' => 'decimal:2',
        'subtotal'   => 'decimal:2',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(SupplierQuotation::class, 'supplier_quotation_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
