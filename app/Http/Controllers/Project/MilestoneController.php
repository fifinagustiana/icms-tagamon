<?php

namespace App\Http\Controllers\Project;

use App\Domain\Core\Services\AuditService;
use App\Domain\Project\Models\ProjectMilestone;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMilestoneRequest;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MilestoneController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function store(StoreMilestoneRequest $request, Proyek $proyek)
    {
        Gate::authorize('update', $proyek);

        $milestone = $proyek->milestones()->create($request->validated());

        $this->auditService->log('milestone.created', $milestone, null, $milestone->toArray(), $proyek->id, $request->user());

        return redirect()->route('data-proyek.show', $proyek)
            ->with('success', 'Milestone proyek berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, ProjectMilestone $milestone)
    {
        Gate::authorize('update', $milestone->proyek);

        $data = $request->validate([
            'status'        => ['required', 'in:pending,in_progress,achieved,delayed'],
            'tanggal_capai' => ['nullable', 'date'],
        ]);

        $old = $milestone->only(['status', 'tanggal_capai']);

        if ($data['status'] === ProjectMilestone::STATUS_ACHIEVED && empty($data['tanggal_capai'])) {
            $data['tanggal_capai'] = now()->toDateString();
        }

        $milestone->update($data);

        $this->auditService->log('milestone.updated', $milestone, $old, $data, $milestone->proyek_id, $request->user());

        return redirect()->route('data-proyek.show', $milestone->proyek_id)
            ->with('success', 'Status milestone berhasil diperbarui.');
    }

    public function destroy(Request $request, ProjectMilestone $milestone)
    {
        Gate::authorize('update', $milestone->proyek);

        $old = $milestone->toArray();
        $proyekId = $milestone->proyek_id;
        $milestone->delete();

        $this->auditService->log('milestone.deleted', null, $old, null, $proyekId, $request->user());

        return redirect()->route('data-proyek.show', $proyekId)
            ->with('success', 'Milestone berhasil dihapus.');
    }
}
