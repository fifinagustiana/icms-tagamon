<?php

namespace App\Domain\Procurement\Models;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierQuotation extends Model
{
    protected $fillable = [
        'no_quotation',
        'purchase_requisition_id',
        'supplier_id',
        'tanggal',
        'valid_until',
        'total_amount',
        'is_selected',
        'notes',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'valid_until'  => 'date',
        'total_amount' => 'decimal:2',
        'is_selected'  => 'boolean',
    ];

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierQuotationItem::class, 'supplier_quotation_id');
    }
}
