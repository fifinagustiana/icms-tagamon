<?php

namespace App\Domain\Procurement\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QcInspection extends Model
{
    protected $fillable = [
        'no_qc',
        'goods_receipt_id',
        'inspector_id',
        'tanggal',
        'status',
        'notes',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QcInspectionItem::class, 'qc_inspection_id');
    }
}
