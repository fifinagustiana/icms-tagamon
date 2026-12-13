<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Contracts\ApprovableDocument;
use App\Domain\Core\Models\ApprovalAction;
use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\ApprovalStep;
use App\Domain\Core\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function submit(
        Model $approvable,
        string $workflowCode,
        User $requester,
        float $amount = 0,
        ?int $proyekId = null,
        ?string $notes = null
    ): ApprovalRequest {
        return DB::transaction(function () use ($approvable, $workflowCode, $requester, $amount, $proyekId, $notes) {
            $workflow = ApprovalWorkflow::with('steps')
                ->where('code', $workflowCode)
                ->where('is_active', true)
                ->firstOrFail();

            $applicableSteps = $workflow->steps
                ->filter(fn (ApprovalStep $step) => (float) $step->min_amount <= $amount)
                ->sortBy('step_order')
                ->values();

            if ($applicableSteps->isEmpty()) {
                throw ValidationException::withMessages([
                    'workflow' => "Workflow {$workflow->name} belum memiliki langkah approval.",
                ]);
            }

            $existingPending = ApprovalRequest::where('approvable_type', $approvable->getMorphClass())
                ->where('approvable_id', $approvable->getKey())
                ->where('status', ApprovalRequest::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if ($existingPending) {
                throw ValidationException::withMessages([
                    'approval' => 'Dokumen ini masih memiliki permintaan approval yang pending.',
                ]);
            }

            $firstStep = $applicableSteps->first();

            $approvalRequest = ApprovalRequest::create([
                'workflow_id'     => $workflow->id,
                'approvable_type' => $approvable->getMorphClass(),
                'approvable_id'   => $approvable->getKey(),
                'proyek_id'       => $proyekId,
                'requested_by'    => $requester->id,
                'current_step'    => $firstStep->step_order,
                'status'          => ApprovalRequest::STATUS_PENDING,
                'amount'          => $amount,
                'notes'           => $notes,
            ]);

            ApprovalAction::create([
                'approval_request_id' => $approvalRequest->id,
                'step_order'          => 0,
                'role_id'             => null,
                'acted_by'            => $requester->id,
                'action'              => 'submitted',
                'comment'             => $notes,
                'acted_at'            => now(),
            ]);

            $this->auditService->log(
                'approval.submitted',
                $approvalRequest,
                null,
                [
                    'workflow_code'   => $workflowCode,
                    'approvable_type' => $approvable->getMorphClass(),
                    'approvable_id'   => $approvable->getKey(),
                    'amount'          => $amount,
                ],
                $proyekId,
                $requester
            );

            return $approvalRequest;
        });
    }

    public function act(
        ApprovalRequest $approvalRequest,
        User $actor,
        string $decision,
        ?string $comment = null
    ): ApprovalRequest {
        if (! in_array($decision, ['approved', 'rejected', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan approval tidak valid.',
            ]);
        }

        if ($decision === 'rejected' && blank($comment)) {
            throw ValidationException::withMessages([
                'comment' => 'Catatan alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($approvalRequest, $actor, $decision, $comment) {
            $locked = ApprovalRequest::with('workflow.steps.role')
                ->whereKey($approvalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== ApprovalRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => "Permintaan approval sudah berstatus {$locked->status}.",
                ]);
            }

            if ($locked->proyek_id && ! $actor->canAccessProyek($locked->proyek_id)) {
                throw new AuthorizationException('Anda tidak memiliki akses ke proyek pada permintaan approval ini.');
            }

            if ($decision === 'cancelled') {
                if ($locked->requested_by !== $actor->id && ! $actor->isSuperAdmin()) {
                    throw new AuthorizationException('Hanya pengaju atau Super Admin yang dapat membatalkan pengajuan.');
                }

                $locked->update([
                    'status'       => ApprovalRequest::STATUS_CANCELLED,
                    'completed_at' => now(),
                ]);

                ApprovalAction::create([
                    'approval_request_id' => $locked->id,
                    'step_order'          => $locked->current_step,
                    'role_id'             => null,
                    'acted_by'            => $actor->id,
                    'action'              => 'cancelled',
                    'comment'             => $comment,
                    'acted_at'            => now(),
                ]);

                $this->auditService->log('approval.cancelled', $locked, ['status' => 'pending'], ['status' => 'cancelled'], $locked->proyek_id, $actor);

                return $locked->fresh(['actions', 'workflow']);
            }

            $currentStep = $locked->workflow->steps
                ->firstWhere('step_order', $locked->current_step);

            if (! $currentStep) {
                throw ValidationException::withMessages([
                    'step' => 'Definisi langkah approval tidak ditemukan.',
                ]);
            }

            if (! $actor->isSuperAdmin() && ! $actor->hasRole($currentStep->role->code)) {
                throw new AuthorizationException("Hanya role {$currentStep->role->name} yang berwenang memproses langkah ini.");
            }

            ApprovalAction::create([
                'approval_request_id' => $locked->id,
                'step_order'          => $currentStep->step_order,
                'role_id'             => $currentStep->role_id,
                'acted_by'            => $actor->id,
                'action'              => $decision,
                'comment'             => $comment,
                'acted_at'            => now(),
            ]);

            if ($decision === 'rejected') {
                $locked->update([
                    'status'       => ApprovalRequest::STATUS_REJECTED,
                    'completed_at' => now(),
                ]);

                if ($locked->approvable instanceof ApprovableDocument) {
                    $locked->approvable->onApprovalRejected($actor, $comment);
                }

                $this->auditService->log(
                    'approval.rejected',
                    $locked,
                    ['status' => 'pending', 'step' => $currentStep->step_order],
                    ['status' => 'rejected', 'comment' => $comment],
                    $locked->proyek_id,
                    $actor
                );

                return $locked->fresh(['actions', 'workflow']);
            }

            $nextStep = $locked->workflow->steps
                ->filter(fn (ApprovalStep $step) => $step->step_order > $locked->current_step && (float) $step->min_amount <= (float) $locked->amount)
                ->sortBy('step_order')
                ->first();

            if ($nextStep) {
                $locked->update([
                    'current_step' => $nextStep->step_order,
                ]);

                $this->auditService->log(
                    'approval.step_approved',
                    $locked,
                    ['current_step' => $currentStep->step_order],
                    ['current_step' => $nextStep->step_order],
                    $locked->proyek_id,
                    $actor
                );
            } else {
                $locked->update([
                    'status'       => ApprovalRequest::STATUS_APPROVED,
                    'completed_at' => now(),
                ]);

                if ($locked->approvable instanceof ApprovableDocument) {
                    $locked->approvable->onApprovalApproved($actor);
                }

                $this->auditService->log(
                    'approval.approved',
                    $locked,
                    ['status' => 'pending'],
                    ['status' => 'approved'],
                    $locked->proyek_id,
                    $actor
                );
            }

            return $locked->fresh(['actions', 'workflow']);
        });
    }

    public function isEntityApproved(Model $entity): bool
    {
        return ApprovalRequest::where('approvable_type', $entity->getMorphClass())
            ->where('approvable_id', $entity->getKey())
            ->where('status', ApprovalRequest::STATUS_APPROVED)
            ->exists();
    }
}
