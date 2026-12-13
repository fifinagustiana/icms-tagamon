<?php

namespace App\Domain\Execution\Models;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HseInspection extends Model
{
    protected $fillable = [
        'no_hse',
        'proyek_id',
        'tanggal',
        'lokasi_area',
        'inspector_id',
        'status',
        'ringkasan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(HseInspectionFinding::class, 'hse_inspection_id');
    }
}
