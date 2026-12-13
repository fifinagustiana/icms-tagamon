<?php

namespace App\Domain\Equipment\Models;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentOperationLog extends Model
{
    protected $fillable = [
        'equipment_id',
        'assignment_id',
        'proyek_id',
        'tanggal',
        'hm_start',
        'hm_end',
        'operating_hours',
        'idle_hours',
        'fuel_used_liter',
        'operator_name',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tanggal'         => 'date',
        'hm_start'        => 'float',
        'hm_end'          => 'float',
        'operating_hours' => 'float',
        'idle_hours'      => 'float',
        'fuel_used_liter' => 'float',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAssignment::class, 'assignment_id');
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
