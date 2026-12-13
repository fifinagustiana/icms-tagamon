<?php

namespace App\Domain\Engineering\Models;

use App\Domain\Core\Contracts\ApprovableDocument;
use App\Domain\Core\Models\ApprovalRequest;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BudgetVersion extends Model implements ApprovableDocument
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'proyek_id',
        'version_number',
        'judul',
        'status',
        'total_anggaran',
        'parent_version_id',
        'created_by',
        'approved_by',
        'approved_at',
        'catatan',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'total_anggaran' => 'decimal:2',
        'approved_at'    => 'datetime',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function parentVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_version_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RabItem::class, 'budget_version_id');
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

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function recalculateTotal(): float
    {
        $total = (float) $this->items()->sum('subtotal');
        $this->update(['total_anggaran' => $total]);

        return $total;
    }

    public function onApprovalApproved(User $actor): void
    {
        // Supersede previous approved budget versions on the same project while preserving history
        self::where('proyek_id', $this->proyek_id)
            ->where('id', '!=', $this->id)
            ->where('status', self::STATUS_APPROVED)
            ->update(['status' => self::STATUS_SUPERSEDED]);

        $this->update([
            'status'      => self::STATUS_APPROVED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);
    }

    public function onApprovalRejected(User $actor, ?string $comment = null): void
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
        ]);
    }
}
