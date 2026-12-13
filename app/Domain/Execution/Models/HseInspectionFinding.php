<?php

namespace App\Domain\Execution\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HseInspectionFinding extends Model
{
    protected $fillable = [
        'hse_inspection_id',
        'kategori_temuan',
        'deskripsi',
        'tingkat_risiko',
        'tindakan_perbaikan',
        'is_resolved',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
    ];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(HseInspection::class, 'hse_inspection_id');
    }
}
