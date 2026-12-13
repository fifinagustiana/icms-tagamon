<?php

namespace App\Http\Controllers\Execution;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Execution\Models\HseInspection;
use App\Domain\Execution\Models\HseInspectionFinding;
use App\Domain\Execution\Models\Ncr;
use App\Domain\Execution\Services\ExecutionService;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use Illuminate\Http\Request;

class QualityHseController extends Controller
{
    public function __construct(
        private readonly ExecutionService $executionService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function index(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $inspections = HseInspection::with(['proyek', 'inspector', 'findings'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10, ['*'], 'hse_page')
            ->withQueryString();

        $ncrs = Ncr::with(['proyek', 'creator', 'verifier'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest()
            ->paginate(10, ['*'], 'ncr_page')
            ->withQueryString();

        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        return view('execution.hse-ncr', compact('inspections', 'ncrs', 'proyeks'));
    }

    public function storeHse(Request $request)
    {
        $data = $request->validate([
            'proyek_id'          => ['required', 'exists:proyeks,id'],
            'tanggal'            => ['required', 'date'],
            'lokasi_area'        => ['required', 'string', 'max:180'],
            'status'             => ['required', 'in:safe,needs_attention,critical'],
            'ringkasan'          => ['nullable', 'string'],
            'kategori_temuan'    => ['nullable', 'string', 'max:100'],
            'deskripsi_temuan'   => ['nullable', 'string'],
            'tingkat_risiko'     => ['nullable', 'in:low,medium,high,critical'],
            'tindakan_perbaikan' => ['nullable', 'string'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $findings = [];
        if (! empty($data['deskripsi_temuan'])) {
            $findings[] = [
                'kategori_temuan'    => $data['kategori_temuan'] ?? 'APD / K3 Umum',
                'deskripsi'          => $data['deskripsi_temuan'],
                'tingkat_risiko'     => $data['tingkat_risiko'] ?? 'medium',
                'tindakan_perbaikan' => $data['tindakan_perbaikan'] ?? null,
            ];
        }

        $hse = $this->executionService->recordHseInspection($data, $findings, $request->user());

        return redirect()->route('execution.hse-ncr.index')
            ->with('success', "Inspeksi HSE {$hse->no_hse} berhasil dicatat.");
    }

    public function resolveFinding(Request $request, HseInspectionFinding $finding)
    {
        if (! $request->user()->canAccessProyek($finding->inspection->proyek_id)) {
            abort(403);
        }

        $finding->update(['is_resolved' => true]);

        return redirect()->route('execution.hse-ncr.index')
            ->with('success', 'Temuan HSE ditandai selesai.');
    }

    public function storeNcr(Request $request)
    {
        $data = $request->validate([
            'proyek_id'         => ['required', 'exists:proyeks,id'],
            'judul'             => ['required', 'string', 'max:200'],
            'severity'          => ['required', 'in:minor,major,critical'],
            'temuan'            => ['required', 'string'],
            'tindakan_korektif' => ['nullable', 'string'],
            'target_selesai'    => ['nullable', 'date'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $ncr = $this->executionService->createNcr($data, $request->user());

        return redirect()->route('execution.hse-ncr.index')
            ->with('success', "NCR {$ncr->no_ncr} berhasil dibuka.");
    }

    public function updateNcrStatus(Request $request, Ncr $ncr)
    {
        if (! $request->user()->canAccessProyek($ncr->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'status'            => ['required', 'in:open,in_progress,closed,verified'],
            'tindakan_korektif' => ['nullable', 'string'],
        ]);

        if ($data['status'] === Ncr::STATUS_VERIFIED && ! $request->user()->hasPermission('execution.verify')) {
            abort(403, 'Hanya verifier berwenang yang dapat memverifikasi penutupan NCR.');
        }

        $this->executionService->updateNcrStatus(
            $ncr,
            $data['status'],
            $data['tindakan_korektif'] ?? null,
            $request->user()
        );

        return redirect()->route('execution.hse-ncr.index')
            ->with('success', "Status NCR {$ncr->no_ncr} diperbarui.");
    }
}
