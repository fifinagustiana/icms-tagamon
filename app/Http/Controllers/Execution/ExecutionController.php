<?php

namespace App\Http\Controllers\Execution;

use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Execution\Models\DailyReport;
use App\Domain\Execution\Models\ProgressVerification;
use App\Domain\Execution\Services\ExecutionService;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use Illuminate\Http\Request;

class ExecutionController extends Controller
{
    public function __construct(
        private readonly ExecutionService $executionService,
        private readonly AccessControlService $accessControlService
    ) {
    }

    public function dailyReports(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $reports = DailyReport::with(['proyek', 'creator', 'verifier', 'items'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $wbsItems = WbsItem::whereIn('proyek_id', $proyeks->pluck('id'))->orderBy('kode_wbs')->get();

        return view('execution.daily-reports', compact('reports', 'proyeks', 'wbsItems'));
    }

    public function storeDailyReport(Request $request)
    {
        $data = $request->validate([
            'proyek_id'           => ['required', 'exists:proyeks,id'],
            'tanggal'             => ['required', 'date'],
            'cuaca'               => ['required', 'in:cerah,berawan,hujan_ringan,hujan_lebat'],
            'tenaga_kerja_count'  => ['required', 'integer', 'min:0'],
            'ringkasan_pekerjaan' => ['required', 'string'],
            'kendala'             => ['nullable', 'string'],
            'wbs_item_id'         => ['nullable', 'exists:wbs_items,id'],
            'uraian_aktivitas'    => ['nullable', 'string', 'max:220'],
            'volume_harian'       => ['nullable', 'numeric', 'min:0'],
            'satuan'              => ['nullable', 'string', 'max:30'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $items = [];
        if (! empty($data['uraian_aktivitas'])) {
            $items[] = [
                'wbs_item_id'      => $data['wbs_item_id'] ?? null,
                'uraian_aktivitas' => $data['uraian_aktivitas'],
                'volume_harian'    => $data['volume_harian'] ?? 0,
                'satuan'           => $data['satuan'] ?? null,
            ];
        }

        $report = $this->executionService->createDailyReport($data, $items, $request->user());

        return redirect()->route('execution.daily-reports.index')
            ->with('success', "Daily Report {$report->no_report} berhasil disimpan (Draft).");
    }

    public function submitDailyReport(Request $request, DailyReport $report)
    {
        if (! $request->user()->canAccessProyek($report->proyek_id)) {
            abort(403);
        }

        $this->executionService->submitDailyReport($report, $request->user());

        return redirect()->route('execution.daily-reports.index')
            ->with('success', "Daily Report {$report->no_report} disubmit untuk verifikasi.");
    }

    public function verifyDailyReport(Request $request, DailyReport $report)
    {
        if (! $request->user()->canAccessProyek($report->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'decision'       => ['required', 'in:verified,rejected'],
            'rejection_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->executionService->verifyDailyReport(
            $report,
            $data['decision'],
            $data['rejection_note'] ?? null,
            $request->user()
        );

        return redirect()->route('execution.daily-reports.index')
            ->with('success', "Daily Report {$report->no_report} telah diproses ({$data['decision']}).");
    }

    public function progressIndex(Request $request)
    {
        $accessibleProyekIds = $request->user()->accessibleProyekIds();

        $verifications = ProgressVerification::with(['proyek', 'wbsItem', 'boqItem', 'dailyReport', 'submitter', 'verifier'])
            ->when($accessibleProyekIds !== null, fn ($q) => $q->whereIn('proyek_id', $accessibleProyekIds))
            ->latest('periode_akhir')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $proyekQuery = Proyek::where('status', 'aktif')->orderBy('nama');
        $this->accessControlService->scopeProyeksQuery($proyekQuery, $request->user());
        $proyeks = $proyekQuery->get();

        $wbsItems = WbsItem::whereIn('proyek_id', $proyeks->pluck('id'))->orderBy('kode_wbs')->get();
        $boqItems = BoqItem::whereIn('proyek_id', $proyeks->pluck('id'))->orderBy('kode_item')->get();
        $verifiedReports = DailyReport::whereIn('proyek_id', $proyeks->pluck('id'))
            ->where('status', DailyReport::STATUS_VERIFIED)
            ->latest('tanggal')
            ->limit(30)
            ->get();

        return view('execution.progress', compact(
            'verifications',
            'proyeks',
            'wbsItems',
            'boqItems',
            'verifiedReports'
        ));
    }

    public function storeProgress(Request $request)
    {
        $data = $request->validate([
            'proyek_id'           => ['required', 'exists:proyeks,id'],
            'wbs_item_id'         => ['required', 'exists:wbs_items,id'],
            'boq_item_id'         => ['nullable', 'exists:boq_items,id'],
            'daily_report_id'     => ['nullable', 'exists:daily_reports,id'],
            'periode_akhir'       => ['required', 'date'],
            'volume_periode'      => ['required', 'numeric', 'gt:0'],
            'persen_progres_item' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan'             => ['nullable', 'string'],
        ]);

        if (! $request->user()->canAccessProyek((int) $data['proyek_id'])) {
            abort(403);
        }

        $pv = $this->executionService->submitProgressVerification($data, $request->user());

        return redirect()->route('execution.progress.index')
            ->with('success', "Pengukuran progres {$pv->no_opname_progres} diajukan untuk verifikasi.");
    }

    public function approveProgress(Request $request, ProgressVerification $progress)
    {
        if (! $request->user()->canAccessProyek($progress->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'catatan'  => ['nullable', 'string'],
        ]);

        $this->executionService->approveProgressVerification(
            $progress,
            $data['decision'],
            $data['catatan'] ?? null,
            $request->user()
        );

        return redirect()->route('execution.progress.index')
            ->with('success', "Opname progres {$progress->no_opname_progres} telah {$data['decision']}.");
    }
}
