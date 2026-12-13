<?php

namespace App\Models;

use App\Domain\Logistics\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterialMasuk extends Model
{
    use HasFactory;

    public const STATUS_POSTED = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'no_referensi', 'material_id', 'supplier_id', 'proyek_id', 'warehouse_id',
        'jumlah', 'unit_price', 'total_price', 'tanggal', 'keterangan',
        'status', 'reversed_from_id', 'user_id',
    ];

    protected $casts = [
        'jumlah'      => 'float',
        'unit_price'  => 'decimal:2',
        'total_price' => 'decimal:2',
        'tanggal'     => 'date',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function proyek()
    {
        return $this->belongsTo(Proyek::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function reversedFrom()
    {
        return $this->belongsTo(self::class, 'reversed_from_id');
    }
}
