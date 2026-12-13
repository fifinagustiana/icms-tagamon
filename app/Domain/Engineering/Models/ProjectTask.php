<?php

namespace App\Domain\Engineering\Models;

use App\Models\Proyek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectTask extends Model
{
    public const STATUS_PLANNED = 'planned';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DELAYED = 'delayed';

    protected $fillable = [
        'proyek_id',
        'wbs_item_id',
        'nama',
        'planned_start',
        'planned_end',
        'actual_start',
        'actual_end',
        'bobot_rencana',
        'progress_persen',
        'status',
    ];

    protected $casts = [
        'planned_start'   => 'date',
        'planned_end'     => 'date',
        'actual_start'    => 'date',
        'actual_end'      => 'date',
        'bobot_rencana'   => 'decimal:2',
        'progress_persen' => 'decimal:2',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(ProjectTaskDependency::class, 'task_id');
    }

    public function predecessors(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'project_task_dependencies',
            'task_id',
            'predecessor_task_id'
        )->withPivot('type');
    }

    public function durationDays(): int
    {
        return max(1, (int) $this->planned_start->diffInDays($this->planned_end) + 1);
    }
}
