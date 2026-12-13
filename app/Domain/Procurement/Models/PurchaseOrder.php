<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Core\Contracts\ApprovableDocument;
use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Logistics\Models\Warehouse;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PurchaseOrder extends Model implements ApprovableDocument
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PARTIAL_RECEIVED = 'partial_received';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'no_po',
        'proyek_id',
        'supplier_id',
        'warehouse_id',
        'purchase_requisition_id',
        'supplier_quotation_id',
        'tanggal',
        'expected_date',
        'status',
        'subtotal',
        'tax_amount',
        'total_amount',
        'created_by',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'tanggal'       => 'date',
        'expected_date' => 'date',
        'subtotal'      => 'decimal:2',
        'tax_amount'    => 'decimal:2',
        'total_amount'  => 'decimal:2',
        'approved_at'   => 'datetime',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(SupplierQuotation::class, 'supplier_quotation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'purchase_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'approvable');
    }

    public function isReceivable(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_PARTIAL_RECEIVED], true);
    }

    public function onApprovalApproved(User $actor): void
    {
        $this->update([
            'status'      => self::STATUS_APPROVED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);
    }

    public function onApprovalRejected(User $actor, ?string $comment = null): void
    {
        $this->update(['status' => self::STATUS_REJECTED]);
    }
}
