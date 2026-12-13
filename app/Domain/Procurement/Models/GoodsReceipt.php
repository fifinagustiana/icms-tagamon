<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Logistics\Models\Warehouse;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GoodsReceipt extends Model
{
    public const STATUS_PENDING_QC = 'pending_qc';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'no_grn',
        'purchase_order_id',
        'warehouse_id',
        'tanggal',
        'surat_jalan_no',
        'status',
        'received_by',
        'notes',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class, 'goods_receipt_id');
    }

    public function qcInspection(): HasOne
    {
        return $this->hasOne(QcInspection::class, 'goods_receipt_id');
    }
}
