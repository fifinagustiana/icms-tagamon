<?php

namespace App\Http\Controllers\Core;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Services\ApprovalService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly ApprovalService $approvalService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $requests = ApprovalRequest::with(['workflow.steps.role', 'proyek', 'requester'])
            ->when($accessibleProyekIds !== null, function ($q) use ($accessibleProyekIds) {
                $q->where(function ($sub) use ($accessibleProyekIds) {
                    $sub->whereNull('proyek_id')->orWhereIn('proyek_id', $accessibleProyekIds);
                });
            })
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('core.approvals.index', compact('requests'));
    }

    public function show(Request $request, ApprovalRequest $approval)
    {
        if ($approval->proyek_id && ! $request->user()->canAccessProyek($approval->proyek_id)) {
            abort(403, 'Anda tidak memiliki akses ke permintaan approval pada proyek ini.');
        }

        $approval->load(['workflow.steps.role', 'proyek', 'requester', 'actions.actor', 'actions.role']);

        return view('core.approvals.show', compact('approval'));
    }

    public function act(Request $request, ApprovalRequest $approval)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected,cancelled'],
            'comment'  => ['nullable', 'string', 'max:1000'],
        ]);

        $this->approvalService->act(
            $approval,
            $request->user(),
            $data['decision'],
            $data['comment'] ?? null
        );

        return redirect()->route('core.approvals.show', $approval)
            ->with('success', 'Keputusan approval berhasil dicatat.');
    }
}
