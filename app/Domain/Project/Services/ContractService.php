<?php

namespace App\Domain\Project\Services;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Services\ApprovalService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Domain\Project\Models\ContractAddendum;
use App\Domain\Project\Models\ProjectContract;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContractService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly ApprovalService $approvalService,
        private readonly AuditService $auditService
    ) {
    }

    public function createContract(Proyek $proyek, array $data, User $actor): ProjectContract
    {
        return DB::transaction(function () use ($proyek, $data, $actor) {
            $contract = ProjectContract::create([
                'proyek_id'       => $proyek->id,
                'no_kontrak'      => $data['no_kontrak'] ?: $this->numberingService->generateUniqueCode('KTR', 'project_contracts', 'no_kontrak'),
                'judul'           => $data['judul'],
                'pihak_klien'     => $data['pihak_klien'],
                'nilai_kontrak'   => $data['nilai_kontrak'],
                'tanggal_kontrak' => $data['tanggal_kontrak'],
                'tanggal_mulai'   => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'status'          => ProjectContract::STATUS_DRAFT,
                'created_by'      => $actor->id,
            ]);

            $this->auditService->log('contract.created', $contract, null, $contract->toArray(), $proyek->id, $actor);

            return $contract;
        });
    }

    public function activateContract(ProjectContract $contract, User $actor): ProjectContract
    {
        if ($contract->status !== ProjectContract::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Hanya kontrak berstatus draft yang dapat diaktifkan.',
            ]);
        }

        return DB::transaction(function () use ($contract, $actor) {
            $old = ['status' => $contract->status];
            $contract->update(['status' => ProjectContract::STATUS_ACTIVE]);

            if ((float) $contract->proyek->nilai_kontrak <= 0) {
                $contract->proyek->update(['nilai_kontrak' => $contract->nilai_kontrak]);
            }

            $this->auditService->log('contract.activated', $contract, $old, ['status' => ProjectContract::STATUS_ACTIVE], $contract->proyek_id, $actor);

            return $contract->fresh();
        });
    }

    public function updateDraftContract(ProjectContract $contract, array $data, User $actor): ProjectContract
    {
        if ($contract->isLocked()) {
            throw ValidationException::withMessages([
                'status' => 'Kontrak yang sudah aktif/selesai tidak dapat diubah secara langsung. Gunakan Addendum kontrak.',
            ]);
        }

        return DB::transaction(function () use ($contract, $data, $actor) {
            $old = $contract->only(['judul', 'pihak_klien', 'nilai_kontrak', 'tanggal_kontrak', 'tanggal_mulai', 'tanggal_selesai']);
            $contract->update($data);

            $this->auditService->log('contract.updated', $contract, $old, $data, $contract->proyek_id, $actor);

            return $contract->fresh();
        });
    }

    public function createAddendum(ProjectContract $contract, array $data, User $actor): ContractAddendum
    {
        if ($contract->status !== ProjectContract::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'contract' => 'Addendum hanya dapat dibuat pada kontrak berstatus aktif.',
            ]);
        }

        return DB::transaction(function () use ($contract, $data, $actor) {
            $addendum = ContractAddendum::create([
                'project_contract_id' => $contract->id,
                'no_addendum'         => $data['no_addendum'] ?: $this->numberingService->generateUniqueCode('ADD', 'contract_addendums', 'no_addendum'),
                'judul'               => $data['judul'],
                'perubahan_nilai'     => $data['perubahan_nilai'] ?? 0,
                'perubahan_hari'      => $data['perubahan_hari'] ?? 0,
                'tanggal_addendum'    => $data['tanggal_addendum'],
                'status'              => ContractAddendum::STATUS_DRAFT,
                'alasan'              => $data['alasan'] ?? null,
            ]);

            $this->auditService->log('addendum.created', $addendum, null, $addendum->toArray(), $contract->proyek_id, $actor);

            return $addendum;
        });
    }

    public function submitAddendumForApproval(ContractAddendum $addendum, User $actor): ApprovalRequest
    {
        if ($addendum->status !== ContractAddendum::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Hanya addendum berstatus draft yang dapat diajukan untuk persetujuan.',
            ]);
        }

        return DB::transaction(function () use ($addendum, $actor) {
            $addendum->update(['status' => ContractAddendum::STATUS_SUBMITTED]);

            $request = $this->approvalService->submit(
                $addendum,
                'contract_addendum_approval',
                $actor,
                abs((float) $addendum->perubahan_nilai),
                $addendum->contract->proyek_id,
                "Addendum {$addendum->no_addendum}: {$addendum->judul}"
            );

            $this->auditService->log('addendum.submitted', $addendum, ['status' => 'draft'], ['status' => 'submitted'], $addendum->contract->proyek_id, $actor);

            return $request;
        });
    }
}
