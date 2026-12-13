<?php

namespace App\Http\Controllers\Engineering;

use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\RabItem;
use App\Domain\Engineering\Services\EngineeringService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRabItemRequest;
use App\Models\Proyek;
use Illuminate\Http\Request;

class RabController extends Controller
{
    public function __construct(
        private readonly EngineeringService $engineeringService
    ) {
    }

    public function index(Request $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $versions = $proyek->budgetVersions()->with(['creator', 'approver'])->get();
        $selectedVersion = $request->version_id
            ? $versions->firstWhere('id', (int) $request->version_id)
            : $versions->first();

        if ($selectedVersion) {
            $selectedVersion->load(['items.wbsItem', 'items.boqItem']);
        }

        $wbsItems = $proyek->wbsItems()->get();
        $boqItems = $proyek->boqItems()->get();
        $costCategories = RabItem::COST_CATEGORIES;

        return view('engineering.rab', compact(
            'proyek',
            'versions',
            'selectedVersion',
            'wbsItems',
            'boqItems',
            'costCategories'
        ));
    }

    public function createVersion(Request $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $data = $request->validate([
            'judul'   => ['required', 'string', 'max:180'],
            'catatan' => ['nullable', 'string'],
        ]);

        $version = $this->engineeringService->createBudgetVersion(
            $proyek,
            $data['judul'],
            $data['catatan'] ?? null,
            $request->user()
        );

        return redirect()->route('engineering.rab', [$proyek, 'version_id' => $version->id])
            ->with('success', "Draft RAB v{$version->version_number} berhasil dibuat.");
    }

    public function revise(Request $request, BudgetVersion $version)
    {
        if (! $request->user()->canAccessProyek($version->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'judul'   => ['required', 'string', 'max:180'],
            'catatan' => ['nullable', 'string'],
        ]);

        $newVersion = $this->engineeringService->reviseBudgetVersion(
            $version,
            $data['judul'],
            $data['catatan'] ?? null,
            $request->user()
        );

        return redirect()->route('engineering.rab', [$version->proyek_id, 'version_id' => $newVersion->id])
            ->with('success', "Revisi RAB v{$newVersion->version_number} dibuat dari v{$version->version_number}.");
    }

    public function storeItem(StoreRabItemRequest $request, BudgetVersion $version)
    {
        if (! $request->user()->canAccessProyek($version->proyek_id)) {
            abort(403);
        }

        $this->engineeringService->addRabItem($version, $request->validated(), $request->user());

        return redirect()->route('engineering.rab', [$version->proyek_id, 'version_id' => $version->id])
            ->with('success', 'Item biaya RAB berhasil ditambahkan.');
    }

    public function destroyItem(Request $request, RabItem $item)
    {
        $version = $item->budgetVersion;

        if (! $request->user()->canAccessProyek($version->proyek_id)) {
            abort(403);
        }

        $this->engineeringService->removeRabItem($item, $request->user());

        return redirect()->route('engineering.rab', [$version->proyek_id, 'version_id' => $version->id])
            ->with('success', 'Item biaya RAB berhasil dihapus.');
    }

    public function submit(Request $request, BudgetVersion $version)
    {
        if (! $request->user()->canAccessProyek($version->proyek_id)) {
            abort(403);
        }

        $approval = $this->engineeringService->submitBudgetForApproval($version, $request->user());

        return redirect()->route('engineering.rab', [$version->proyek_id, 'version_id' => $version->id])
            ->with('success', "RAB v{$version->version_number} diajukan ke Pusat Persetujuan (#{$approval->id}).");
    }
}
