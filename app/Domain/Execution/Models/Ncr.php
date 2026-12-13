<?php

namespace App\Domain\Execution\Models;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Ncr extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_VERIFIED = 'verified';

    protected $fillable = [
        'no_ncr',
        'proyek_id',
        'source_type',
        'source_id',
        'judul',
        'severity',
        'temuan',
        'tindakan_korektif',
        'target_selesai',
        'status',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'target_selesai' => 'date',
        'verified_at'    => 'datetime',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
