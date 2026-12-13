<?php

namespace App\Http\Controllers\Project;

use App\Domain\Project\Models\ContractAddendum;
use App\Domain\Project\Models\ProjectContract;
use App\Domain\Project\Services\ContractService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAddendumRequest;
use App\Http\Requests\StoreContractRequest;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ContractController extends Controller
{
    public function __construct(
        private readonly ContractService $contractService
    ) {
    }

    public function store(StoreContractRequest $request, Proyek $proyek)
    {
        Gate::authorize('update', $proyek);

        $this->contractService->createContract($proyek, $request->validated(), $request->user());

        return redirect()->route('data-proyek.show', $proyek)
            ->with('success', 'Kontrak proyek berhasil dibuat (status Draft).');
    }

    public function activate(Request $request, ProjectContract $contract)
    {
        Gate::authorize('update', $contract->proyek);

        $this->contractService->activateContract($contract, $request->user());

        return redirect()->route('data-proyek.show', $contract->proyek_id)
            ->with('success', "Kontrak {$contract->no_kontrak} berhasil diaktifkan dan dikunci.");
    }

    public function update(StoreContractRequest $request, ProjectContract $contract)
    {
        Gate::authorize('update', $contract->proyek);

        $this->contractService->updateDraftContract($contract, $request->validated(), $request->user());

        return redirect()->route('data-proyek.show', $contract->proyek_id)
            ->with('success', "Draft kontrak {$contract->no_kontrak} diperbarui.");
    }

    public function storeAddendum(StoreAddendumRequest $request, ProjectContract $contract)
    {
        Gate::authorize('update', $contract->proyek);

        $this->contractService->createAddendum($contract, $request->validated(), $request->user());

        return redirect()->route('data-proyek.show', $contract->proyek_id)
            ->with('success', 'Draft addendum berhasil ditambahkan.');
    }

    public function submitAddendum(Request $request, ContractAddendum $addendum)
    {
        Gate::authorize('update', $addendum->contract->proyek);

        $approvalRequest = $this->contractService->submitAddendumForApproval($addendum, $request->user());

        return redirect()->route('data-proyek.show', $addendum->contract->proyek_id)
            ->with('success', "Addendum {$addendum->no_addendum} diajukan ke Pusat Persetujuan (#{$approvalRequest->id}).");
    }
}
