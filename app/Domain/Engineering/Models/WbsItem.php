<?php

namespace App\Domain\Engineering\Models;

use App\Models\Proyek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WbsItem extends Model
{
    protected $fillable = [
        'proyek_id',
        'parent_id',
        'kode_wbs',
        'nama',
        'bobot_persen',
        'urutan',
    ];

    protected $casts = [
        'bobot_persen' => 'decimal:2',
        'urutan'       => 'integer',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('kode_wbs');
    }

    public function boqItems(): HasMany
    {
        return $this->hasMany(BoqItem::class, 'wbs_item_id');
    }

    public function rabItems(): HasMany
    {
        return $this->hasMany(RabItem::class, 'wbs_item_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'wbs_item_id');
    }
}
