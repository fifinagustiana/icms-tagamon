<?php

namespace App\Domain\Procurement\Models;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QcInspectionItem extends Model
{
    protected $fillable = [
        'qc_inspection_id',
        'goods_receipt_item_id',
        'material_id',
        'qty_inspected',
        'qty_accepted',
        'qty_rejected',
        'finding_notes',
    ];

    protected $casts = [
        'qty_inspected' => 'float',
        'qty_accepted'  => 'float',
        'qty_rejected'  => 'float',
    ];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(QcInspection::class, 'qc_inspection_id');
    }

    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class, 'goods_receipt_item_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
