<?php

namespace App\Domain\Project\Models;

use App\Domain\Core\Contracts\ApprovableDocument;
use App\Domain\Core\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ContractAddendum extends Model implements ApprovableDocument
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'project_contract_id',
        'no_addendum',
        'judul',
        'perubahan_nilai',
        'perubahan_hari',
        'tanggal_addendum',
        'status',
        'alasan',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'perubahan_nilai'  => 'decimal:2',
        'perubahan_hari'   => 'integer',
        'tanggal_addendum' => 'date',
        'approved_at'      => 'datetime',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(ProjectContract::class, 'project_contract_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'approvable');
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_APPROVED;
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
        $this->update([
            'status' => self::STATUS_REJECTED,
        ]);
    }
}
