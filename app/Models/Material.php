<?php

namespace App\Models;

use App\Domain\Logistics\Models\InventoryLedger;
use App\Domain\Logistics\Models\WarehouseStock;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Material extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (self $material) {
            if ((float) $material->stok > 0 && Schema::hasTable('warehouses') && Schema::hasTable('warehouse_stocks')) {
                app(WarehouseLedgerService::class)->initializeMaterialStock($material, auth()->id());
            }
        });
    }

    protected $fillable = [
        'kode_material', 'nama', 'kategori_material_id',
        'satuan', 'stok', 'stok_minimum', 'harga', 'is_stockable', 'deskripsi', 'spesifikasi',
    ];

    protected $casts = [
        'stok'         => 'float',
        'stok_minimum' => 'float',
        'harga'        => 'decimal:2',
        'is_stockable' => 'boolean',
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriMaterial::class, 'kategori_material_id');
    }

    public function materialMasuks()
    {
        return $this->hasMany(MaterialMasuk::class);
    }

    public function materialKeluars()
    {
        return $this->hasMany(MaterialKeluar::class);
    }

    public function warehouseStocks()
    {
        return $this->hasMany(WarehouseStock::class, 'material_id');
    }

    public function ledgers()
    {
        return $this->hasMany(InventoryLedger::class, 'material_id');
    }

    public function scopeMenipis($query)
    {
        return $query->whereColumn('stok', '<=', 'stok_minimum');
    }

    public function getIsMenipisAttribute(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }
}
