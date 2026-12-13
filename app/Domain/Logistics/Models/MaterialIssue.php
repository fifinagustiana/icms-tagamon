<?php

namespace App\Domain\Logistics\Models;

use App\Domain\Engineering\Models\WbsItem;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialIssue extends Model
{
    protected $fillable = [
        'no_referensi',
        'warehouse_id',
        'proyek_id',
        'wbs_item_id',
        'tanggal',
        'status',
        'issued_to',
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

    public function wbsItem(): BelongsTo
    {
        return $this->belongsTo(WbsItem::class, 'wbs_item_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialIssueItem::class, 'material_issue_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
