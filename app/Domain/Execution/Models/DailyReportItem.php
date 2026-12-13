<?php

namespace App\Domain\Execution\Models;

use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Models\WbsItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReportItem extends Model
{
    protected $fillable = [
        'daily_report_id',
        'wbs_item_id',
        'boq_item_id',
        'project_task_id',
        'uraian_aktivitas',
        'volume_harian',
        'satuan',
    ];

    protected $casts = [
        'volume_harian' => 'float',
    ];

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function boqItem(): BelongsTo
    {
        return $this->belongsTo(BoqItem::class, 'boq_item_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }
}
