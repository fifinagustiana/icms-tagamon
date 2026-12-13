<?php

namespace App\Domain\Execution\Models;

use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\WbsItem;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressVerification extends Model
{
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'no_opname_progres',
        'proyek_id',
        'wbs_item_id',
        'boq_item_id',
        'daily_report_id',
        'periode_akhir',
        'volume_periode',
        'volume_kumulatif',
        'persen_progres_item',
        'status',
        'submitted_by',
        'verified_by',
        'verified_at',
        'catatan',
    ];

    protected $casts = [
        'periode_akhir'       => 'date',
        'volume_periode'      => 'float',
        'volume_kumulatif'    => 'float',
        'persen_progres_item' => 'float',
        'verified_at'         => 'datetime',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function boqItem(): BelongsTo
    {
        return $this->belongsTo(BoqItem::class, 'boq_item_id');
    }

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
