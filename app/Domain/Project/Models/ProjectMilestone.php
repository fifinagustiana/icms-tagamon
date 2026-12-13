<?php

namespace App\Domain\Project\Models;

use App\Models\Proyek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMilestone extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_ACHIEVED = 'achieved';
    public const STATUS_DELAYED = 'delayed';

    protected $fillable = [
        'proyek_id',
        'judul',
        'target_tanggal',
        'bobot_persen',
        'status',
        'tanggal_capai',
        'keterangan',
    ];

    protected $casts = [
        'target_tanggal' => 'date',
        'tanggal_capai'  => 'date',
        'bobot_persen'   => 'decimal:2',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }
}
