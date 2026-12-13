<?php

namespace App\Domain\Equipment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentCategory extends Model
{
    protected $fillable = ['nama', 'deskripsi'];

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class, 'equipment_category_id');
    }
}
