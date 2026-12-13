<?php

namespace App\Models;

use App\Domain\Core\Models\Document;
use App\Domain\Core\Models\ProjectUser;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Execution\Models\DailyReport;
use App\Domain\Execution\Models\ProgressVerification;
use App\Domain\Project\Models\ProjectContract;
use App\Domain\Project\Models\ProjectMilestone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Proyek extends Model
{
    use HasFactory;

    public const JENIS_PEKERJAAN = [
        'civil'              => 'Civil Construction',
        'earthwork'          => 'Earthwork',
        'cut_and_fill'       => 'Cut & Fill',
        'land_development'   => 'Land Development',
        'road'               => 'Road Construction',
        'drainage'           => 'Drainage Construction',
        'retaining_wall'     => 'Retaining Wall',
        'bridge'             => 'Bridge Infrastructure',
        'general_contractor' => 'General Contractor',
        'equipment_rental'   => 'Heavy Equipment Rental',
    ];

    protected $fillable = [
        'kode_proyek',
        'nama',
        'lokasi',
        'klien',
        'jenis_pekerjaan',
        'nilai_kontrak',
        'retensi_persen',
        'project_manager_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'deskripsi',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'nilai_kontrak'   => 'decimal:2',
        'retensi_persen'  => 'decimal:2',
    ];

    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(ProjectContract::class, 'proyek_id')->latest('tanggal_kontrak');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'proyek_id')->orderBy('target_tanggal');
    }

    public function activeContract(): ?ProjectContract
    {
        return $this->contracts()
            ->whereIn('status', [ProjectContract::STATUS_ACTIVE, ProjectContract::STATUS_COMPLETED])
            ->first();
    }

    public function effectiveContractValue(): float
    {
        $activeContracts = $this->contracts()
            ->whereIn('status', [ProjectContract::STATUS_ACTIVE, ProjectContract::STATUS_COMPLETED])
            ->with('addendums')
            ->get();

        if ($activeContracts->isEmpty()) {
            return (float) $this->nilai_kontrak;
        }

        return (float) $activeContracts->sum(fn (ProjectContract $c) => $c->effectiveContractValue());
    }

    public function materialMasuks()
    {
        return $this->hasMany(MaterialMasuk::class);
    }

    public function materialKeluars()
    {
        return $this->hasMany(MaterialKeluar::class);
    }

    public function projectUsers(): HasMany
    {
        return $this->hasMany(ProjectUser::class, 'proyek_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_users')
            ->withPivot(['project_role', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function wbsItems(): HasMany
    {
        return $this->hasMany(WbsItem::class, 'proyek_id')->orderBy('urutan')->orderBy('kode_wbs');
    }

    public function boqItems(): HasMany
    {
        return $this->hasMany(BoqItem::class, 'proyek_id')->orderBy('kode_item');
    }

    public function budgetVersions(): HasMany
    {
        return $this->hasMany(BudgetVersion::class, 'proyek_id')->orderByDesc('version_number');
    }

    public function activeBudgetVersion(): ?BudgetVersion
    {
        return $this->budgetVersions()
            ->where('status', BudgetVersion::STATUS_APPROVED)
            ->orderByDesc('version_number')
            ->first();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'proyek_id')->orderBy('planned_start');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'proyek_id')->latest('tanggal');
    }

    public function progressVerifications(): HasMany
    {
        return $this->hasMany(ProgressVerification::class, 'proyek_id')->latest('periode_akhir');
    }

    /**
     * Official project progress strictly derived from approved physical measurements (Rule #13).
     */
    public function officialPhysicalProgress(): float
    {
        $approved = $this->progressVerifications()
            ->where('status', ProgressVerification::STATUS_APPROVED)
            ->orderByDesc('periode_akhir')
            ->orderByDesc('id')
            ->get()
            ->groupBy('wbs_item_id')
            ->map(fn ($group) => (float) $group->first()->persen_progres_item);

        if ($approved->isEmpty()) {
            return 0.0;
        }

        $wbsWeights = $this->wbsItems()->pluck('bobot_persen', 'id');
        $totalWeight = (float) $wbsWeights->sum();

        if ($totalWeight > 0) {
            $weightedSum = 0.0;
            foreach ($approved as $wbsId => $pct) {
                $weight = (float) ($wbsWeights[$wbsId] ?? 0);
                $weightedSum += ($weight * $pct) / 100.0;
            }

            return min(100.0, round($weightedSum, 2));
        }

        return min(100.0, round((float) $approved->avg(), 2));
    }
}
