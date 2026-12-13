<?php

namespace App\Domain\Logistics\Models;

use App\Models\Proyek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    public const TYPE_CENTRAL = 'central';
    public const TYPE_SITE = 'site';

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'proyek_id',
        'lokasi',
        'pic_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class, 'warehouse_id');
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(InventoryLedger::class, 'warehouse_id');
    }
}
