<?php

namespace App\Domain\Logistics\Models;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialReturn extends Model
{
    protected $fillable = [
        'no_referensi',
        'warehouse_id',
        'proyek_id',
        'tanggal',
        'status',
        'returned_by',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialReturnItem::class, 'material_return_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
