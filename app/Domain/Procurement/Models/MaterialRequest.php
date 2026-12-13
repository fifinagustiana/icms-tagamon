<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Core\Contracts\ApprovableDocument;
use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Logistics\Models\Warehouse;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MaterialRequest extends Model implements ApprovableDocument
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CONVERTED = 'converted';

    protected $fillable = [
        'no_mr',
        'proyek_id',
        'wbs_item_id',
        'warehouse_id',
        'requested_by',
        'needed_date',
        'status',
        'notes',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'needed_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialRequestItem::class, 'material_request_id');
    }

    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'approvable');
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
