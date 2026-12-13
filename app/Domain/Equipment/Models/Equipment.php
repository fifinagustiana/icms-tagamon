<?php

namespace App\Domain\Equipment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipments';

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_RETIRED = 'retired';

    protected $fillable = [
        'kode_alat',
        'nama',
        'equipment_category_id',
        'merk',
        'model',
        'tahun_buat',
        'no_polisi_serial',
        'ownership_type',
        'status',
        'hourly_rate',
        'daily_rate',
        'hour_meter_current',
    ];

    protected $casts = [
        'tahun_buat'         => 'integer',
        'hourly_rate'        => 'decimal:2',
        'daily_rate'         => 'decimal:2',
        'hour_meter_current' => 'float',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class, 'equipment_id');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(EquipmentRental::class, 'equipment_id');
    }

    public function operationLogs(): HasMany
    {
        return $this->hasMany(EquipmentOperationLog::class, 'equipment_id');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(EquipmentMaintenance::class, 'equipment_id');
    }
}
