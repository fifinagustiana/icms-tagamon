<?php

namespace App\Domain\Execution\Models;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyReport extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'no_report',
        'proyek_id',
        'tanggal',
        'cuaca',
        'tenaga_kerja_count',
        'ringkasan_pekerjaan',
        'kendala',
        'status',
        'created_by',
        'verified_by',
        'verified_at',
        'rejection_note',
    ];

    protected $casts = [
        'tanggal'            => 'date',
        'tenaga_kerja_count' => 'integer',
        'verified_at'        => 'datetime',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DailyReportItem::class, 'daily_report_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }
}
