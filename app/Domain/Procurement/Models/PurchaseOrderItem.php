<?php

namespace App\Domain\Procurement\Models;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'material_id',
        'qty_ordered',
        'qty_received',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'qty_ordered'  => 'float',
        'qty_received' => 'float',
        'unit_price'   => 'decimal:2',
        'subtotal'     => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function remainingQty(): float
    {
        return max(0.0, round((float) $this->qty_ordered - (float) $this->qty_received, 3));
    }
}
