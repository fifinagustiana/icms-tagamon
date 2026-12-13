<?php

namespace App\Domain\Engineering\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RabItem extends Model
{
    public const COST_CATEGORIES = [
        'material'  => 'Material',
        'labor'     => 'Tenaga Kerja (Upah)',
        'equipment' => 'Alat Berat & Fleet',
        'subcon'    => 'Subkontraktor',
        'overhead'  => 'Overhead & Operasional',
    ];

    protected $fillable = [
        'budget_version_id',
        'wbs_item_id',
        'boq_item_id',
        'cost_category',
        'uraian',
        'satuan',
        'volume',
        'harga_satuan',
        'subtotal',
    ];

    protected $casts = [
        'volume'       => 'decimal:3',
        'harga_satuan' => 'decimal:2',
        'subtotal'     => 'decimal:2',
    ];

    public function budgetVersion(): BelongsTo
    {
        return $this->belongsTo(BudgetVersion::class, 'budget_version_id');
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function boqItem(): BelongsTo
    {
        return $this->belongsTo(BoqItem::class, 'boq_item_id');
    }
}
