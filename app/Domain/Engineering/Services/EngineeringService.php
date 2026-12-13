<?php

namespace App\Domain\Engineering\Services;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Services\ApprovalService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Models\ProjectTaskDependency;
use App\Domain\Engineering\Models\RabItem;
use App\Domain\Engineering\Models\WbsItem;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EngineeringService
{
    public function __construct(
        private readonly ApprovalService $approvalService,
        private readonly AuditService $auditService
    ) {
    }

    public function createWbs(Proyek $proyek, array $data, User $actor): WbsItem
    {
        if (! empty($data['parent_id'])) {
            $parent = WbsItem::findOrFail($data['parent_id']);
            if ($parent->proyek_id !== $proyek->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Parent WBS harus berada dalam proyek yang sama.',
                ]);
            }
        }

        return DB::transaction(function () use ($proyek, $data, $actor) {
            $wbs = WbsItem::create([
                'proyek_id'    => $proyek->id,
                'parent_id'    => $data['parent_id'] ?? null,
                'kode_wbs'     => $data['kode_wbs'],
                'nama'         => $data['nama'],
                'bobot_persen' => $data['bobot_persen'] ?? 0,
                'urutan'       => $data['urutan'] ?? 0,
            ]);

            $this->auditService->log('wbs.created', $wbs, null, $wbs->toArray(), $proyek->id, $actor);

            return $wbs;
        });
    }

    public function createBoqItem(Proyek $proyek, array $data, User $actor): BoqItem
    {
        $wbs = WbsItem::findOrFail($data['wbs_item_id']);
        if ($wbs->proyek_id !== $proyek->id) {
            throw ValidationException::withMessages([
                'wbs_item_id' => 'WBS harus berada dalam proyek yang sama.',
            ]);
        }

        return DB::transaction(function () use ($proyek, $data, $actor) {
            $subtotal = round((float) $data['volume_kontrak'] * (float) $data['harga_satuan'], 2);

            $boq = BoqItem::create([
                'proyek_id'      => $proyek->id,
                'wbs_item_id'    => $data['wbs_item_id'],
                'material_id'    => $data['material_id'] ?? null,
                'kode_item'      => $data['kode_item'],
                'uraian'         => $data['uraian'],
                'satuan'         => $data['satuan'],
                'volume_kontrak' => $data['volume_kontrak'],
                'harga_satuan'   => $data['harga_satuan'],
                'subtotal'       => $subtotal,
            ]);

            $this->auditService->log('boq.created', $boq, null, $boq->toArray(), $proyek->id, $actor);

            return $boq;
        });
    }

    public function createBudgetVersion(Proyek $proyek, string $judul, ?string $catatan, User $actor): BudgetVersion
    {
        return DB::transaction(function () use ($proyek, $judul, $catatan, $actor) {
            $nextNumber = ((int) BudgetVersion::where('proyek_id', $proyek->id)->lockForUpdate()->max('version_number')) + 1;

            $version = BudgetVersion::create([
                'proyek_id'      => $proyek->id,
                'version_number' => $nextNumber,
                'judul'          => $judul,
                'status'         => BudgetVersion::STATUS_DRAFT,
                'total_anggaran' => 0,
                'created_by'     => $actor->id,
                'catatan'        => $catatan,
            ]);

            $this->auditService->log('budget_version.created', $version, null, $version->toArray(), $proyek->id, $actor);

            return $version;
        });
    }

    public function reviseBudgetVersion(BudgetVersion $sourceVersion, string $judul, ?string $catatan, User $actor): BudgetVersion
    {
        return DB::transaction(function () use ($sourceVersion, $judul, $catatan, $actor) {
            $nextNumber = ((int) BudgetVersion::where('proyek_id', $sourceVersion->proyek_id)->lockForUpdate()->max('version_number')) + 1;

            $newVersion = BudgetVersion::create([
                'proyek_id'         => $sourceVersion->proyek_id,
                'version_number'    => $nextNumber,
                'judul'             => $judul,
                'status'            => BudgetVersion::STATUS_DRAFT,
                'total_anggaran'    => $sourceVersion->total_anggaran,
                'parent_version_id' => $sourceVersion->id,
                'created_by'        => $actor->id,
                'catatan'           => $catatan,
            ]);

            foreach ($sourceVersion->items as $item) {
                RabItem::create([
                    'budget_version_id' => $newVersion->id,
                    'wbs_item_id'       => $item->wbs_item_id,
                    'boq_item_id'       => $item->boq_item_id,
                    'cost_category'     => $item->cost_category,
                    'uraian'            => $item->uraian,
                    'satuan'            => $item->satuan,
                    'volume'            => $item->volume,
                    'harga_satuan'      => $item->harga_satuan,
                    'subtotal'          => $item->subtotal,
                ]);
            }

            $newVersion->recalculateTotal();

            $this->auditService->log(
                'budget_version.revised',
                $newVersion,
                ['source_version_id' => $sourceVersion->id],
                $newVersion->toArray(),
                $sourceVersion->proyek_id,
                $actor
            );

            return $newVersion;
        });
    }

    public function addRabItem(BudgetVersion $version, array $data, User $actor): RabItem
    {
        if (! $version->isEditable()) {
            throw ValidationException::withMessages([
                'status' => "Versi RAB v{$version->version_number} berstatus {$version->status} dan tidak dapat diubah. Buat revisi versi baru.",
            ]);
        }

        $wbs = WbsItem::findOrFail($data['wbs_item_id']);
        if ($wbs->proyek_id !== $version->proyek_id) {
            throw ValidationException::withMessages([
                'wbs_item_id' => 'WBS harus berasal dari proyek yang sama.',
            ]);
        }

        if (! empty($data['boq_item_id'])) {
            $boq = BoqItem::findOrFail($data['boq_item_id']);
            if ($boq->proyek_id !== $version->proyek_id) {
                throw ValidationException::withMessages([
                    'boq_item_id' => 'BOQ item harus berasal dari proyek yang sama.',
                ]);
            }
        }

        return DB::transaction(function () use ($version, $data, $actor) {
            $lockedVersion = BudgetVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();

            if (! $lockedVersion->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'Versi RAB sudah terkunci.',
                ]);
            }

            $subtotal = round((float) $data['volume'] * (float) $data['harga_satuan'], 2);

            $item = RabItem::create([
                'budget_version_id' => $lockedVersion->id,
                'wbs_item_id'       => $data['wbs_item_id'],
                'boq_item_id'       => $data['boq_item_id'] ?? null,
                'cost_category'     => $data['cost_category'],
                'uraian'            => $data['uraian'],
                'satuan'            => $data['satuan'],
                'volume'            => $data['volume'],
                'harga_satuan'      => $data['harga_satuan'],
                'subtotal'          => $subtotal,
            ]);

            $lockedVersion->recalculateTotal();

            $this->auditService->log('rab_item.added', $item, null, $item->toArray(), $lockedVersion->proyek_id, $actor);

            return $item;
        });
    }

    public function removeRabItem(RabItem $item, User $actor): void
    {
        $version = $item->budgetVersion;

        if (! $version->isEditable()) {
            throw ValidationException::withMessages([
                'status' => "Versi RAB v{$version->version_number} sudah terkunci ({$version->status}) dan item tidak dapat dihapus.",
            ]);
        }

        DB::transaction(function () use ($item, $version, $actor) {
            $old = $item->toArray();
            $item->delete();
            $version->recalculateTotal();

            $this->auditService->log('rab_item.removed', null, $old, null, $version->proyek_id, $actor);
        });
    }

    public function submitBudgetForApproval(BudgetVersion $version, User $actor): ApprovalRequest
    {
        if (! $version->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Hanya versi RAB berstatus draft yang dapat diajukan.',
            ]);
        }

        if (! $version->items()->exists()) {
            throw ValidationException::withMessages([
                'items' => 'RAB minimal harus memiliki 1 rincian biaya sebelum diajukan.',
            ]);
        }

        return DB::transaction(function () use ($version, $actor) {
            $version->recalculateTotal();
            $version->update(['status' => BudgetVersion::STATUS_SUBMITTED]);

            $request = $this->approvalService->submit(
                $version,
                'budget_revision_approval',
                $actor,
                (float) $version->total_anggaran,
                $version->proyek_id,
                "RAB v{$version->version_number}: {$version->judul}"
            );

            $this->auditService->log('budget_version.submitted', $version, ['status' => 'draft'], ['status' => 'submitted'], $version->proyek_id, $actor);

            return $request;
        });
    }

    public function createTask(Proyek $proyek, array $data, User $actor): ProjectTask
    {
        if (! empty($data['wbs_item_id'])) {
            $wbs = WbsItem::findOrFail($data['wbs_item_id']);
            if ($wbs->proyek_id !== $proyek->id) {
                throw ValidationException::withMessages([
                    'wbs_item_id' => 'WBS harus berada dalam proyek yang sama.',
                ]);
            }
        }

        return DB::transaction(function () use ($proyek, $data, $actor) {
            $task = ProjectTask::create([
                'proyek_id'       => $proyek->id,
                'wbs_item_id'     => $data['wbs_item_id'] ?? null,
                'nama'            => $data['nama'],
                'planned_start'   => $data['planned_start'],
                'planned_end'     => $data['planned_end'],
                'bobot_rencana'   => $data['bobot_rencana'] ?? 0,
                'progress_persen' => 0,
                'status'          => ProjectTask::STATUS_PLANNED,
            ]);

            if (! empty($data['predecessor_task_id'])) {
                $predecessor = ProjectTask::findOrFail($data['predecessor_task_id']);
                $this->addDependency($task, $predecessor, $data['dependency_type'] ?? 'FS', $actor);
            }

            $this->auditService->log('project_task.created', $task, null, $task->toArray(), $proyek->id, $actor);

            return $task;
        });
    }

    public function addDependency(ProjectTask $task, ProjectTask $predecessor, string $type, User $actor): ProjectTaskDependency
    {
        if ($task->id === $predecessor->id) {
            throw ValidationException::withMessages([
                'predecessor_task_id' => 'Task tidak dapat bergantung pada dirinya sendiri.',
            ]);
        }

        if ($task->proyek_id !== $predecessor->proyek_id) {
            throw ValidationException::withMessages([
                'predecessor_task_id' => 'Predecessor harus berada dalam proyek yang sama.',
            ]);
        }

        if ($this->createsCycle($task->id, $predecessor->id)) {
            throw ValidationException::withMessages([
                'predecessor_task_id' => 'Dependensi ini akan menyebabkan siklus melingkar (circular dependency).',
            ]);
        }

        return ProjectTaskDependency::firstOrCreate(
            ['task_id' => $task->id, 'predecessor_task_id' => $predecessor->id],
            ['type' => $type]
        );
    }

    private function createsCycle(int $taskId, int $predecessorId): bool
    {
        // If $taskId is already reachable as an ancestor of $predecessorId, adding predecessor -> task creates a cycle.
        $visited = [];
        $queue = [$predecessorId];

        while (! empty($queue)) {
            $current = array_shift($queue);
            if ($current === $taskId) {
                return true;
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;

            $parents = ProjectTaskDependency::where('task_id', $current)->pluck('predecessor_task_id')->all();
            foreach ($parents as $parentId) {
                if (! isset($visited[$parentId])) {
                    $queue[] = $parentId;
                }
            }
        }

        return false;
    }
}
