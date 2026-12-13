<?php

namespace App\Domain\Project\Models;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ProjectContract extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_TERMINATED = 'terminated';

    protected $fillable = [
        'proyek_id',
        'no_kontrak',
        'judul',
        'pihak_klien',
        'nilai_kontrak',
        'tanggal_kontrak',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'created_by',
    ];

    protected $casts = [
        'nilai_kontrak'   => 'decimal:2',
        'tanggal_kontrak' => 'date',
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function addendums(): HasMany
    {
        return $this->hasMany(ContractAddendum::class, 'project_contract_id')->orderBy('tanggal_addendum');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_COMPLETED, self::STATUS_TERMINATED], true);
    }

    public function approvedAddendumValue(): float
    {
        return (float) $this->addendums()
            ->where('status', ContractAddendum::STATUS_APPROVED)
            ->sum('perubahan_nilai');
    }

    public function approvedAddendumDays(): int
    {
        return (int) $this->addendums()
            ->where('status', ContractAddendum::STATUS_APPROVED)
            ->sum('perubahan_hari');
    }

    public function effectiveContractValue(): float
    {
        return (float) $this->nilai_kontrak + $this->approvedAddendumValue();
    }

    public function effectiveEndDate(): ?Carbon
    {
        if (! $this->tanggal_selesai) {
            return null;
        }

        return $this->tanggal_selesai->copy()->addDays($this->approvedAddendumDays());
    }
}
