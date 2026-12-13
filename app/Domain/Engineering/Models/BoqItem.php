<?php

namespace App\Domain\Engineering\Models;

use App\Models\Material;
use App\Models\Proyek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoqItem extends Model
{
    protected $fillable = [
        'proyek_id',
        'wbs_item_id',
        'material_id',
        'kode_item',
        'uraian',
        'satuan',
        'volume_kontrak',
        'harga_satuan',
        'subtotal',
    ];

    protected $casts = [
        'volume_kontrak' => 'decimal:3',
        'harga_satuan'   => 'decimal:2',
        'subtotal'       => 'decimal:2',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
