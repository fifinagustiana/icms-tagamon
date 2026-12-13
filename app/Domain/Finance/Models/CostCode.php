<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Model;

class CostCode extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'kategori',
    ];
}
