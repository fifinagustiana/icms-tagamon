<?php

namespace App\Domain\Execution\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\NumberingService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Execution\Models\DailyReport;
use App\Domain\Execution\Models\DailyReportItem;
use App\Domain\Execution\Models\HseInspection;
use App\Domain\Execution\Models\HseInspectionFinding;
use App\Domain\Execution\Models\Ncr;
use App\Domain\Execution\Models\ProgressVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExecutionService
{
    public function __construct(
        private readonly NumberingService $numberingService,
        private readonly AuditService $auditService
    ) {
    }

    public function createDailyReport(array $header, array $items, User $actor): DailyReport
    {
        return DB::transaction(function () use ($header, $items, $actor) {
            $report = DailyReport::create([
                'no_report'           => $this->numberingService->generateUniqueCode('DR', 'daily_reports', 'no_report'),
                'proyek_id'           => $header['proyek_id'],
                'tanggal'             => $header['tanggal'],
                'cuaca'               => $header['cuaca'],
                'tenaga_kerja_count'  => $header['tenaga_kerja_count'],
                'ringkasan_pekerjaan' => $header['ringkasan_pekerjaan'],
                'kendala'             => $header['kendala'] ?? null,
                'status'              => DailyReport::STATUS_DRAFT,
                'created_by'          => $actor->id,
            ]);

            foreach ($items as $line) {
                if (empty($line['uraian_aktivitas'])) {
                    continue;
                }

                DailyReportItem::create([
                    'daily_report_id'  => $report->id,
                    'wbs_item_id'      => $line['wbs_item_id'] ?? null,
                    'boq_item_id'      => $line['boq_item_id'] ?? null,
                    'project_task_id'  => $line['project_task_id'] ?? null,
                    'uraian_aktivitas' => $line['uraian_aktivitas'],
                    'volume_harian'    => $line['volume_harian'] ?? 0,
                    'satuan'           => $line['satuan'] ?? null,
                ]);
            }

            $this->auditService->log('daily_report.created', $report, null, $report->toArray(), $report->proyek_id, $actor);

            return $report->load('items');
        });
    }

    public function submitDailyReport(DailyReport $report, User $actor): DailyReport
    {
        if ($report->status !== DailyReport::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Hanya laporan harian draft yang dapat disubmit.',
            ]);
        }

        $report->update(['status' => DailyReport::STATUS_SUBMITTED]);
        $this->auditService->log('daily_report.submitted', $report, ['status' => 'draft'], ['status' => 'submitted'], $report->proyek_id, $actor);

        return $report->fresh();
    }

    public function verifyDailyReport(DailyReport $report, string $decision, ?string $note, User $actor): DailyReport
    {
        if (! in_array($decision, [DailyReport::STATUS_VERIFIED, DailyReport::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan verifikasi tidak valid.']);
        }

        if ($decision === DailyReport::STATUS_REJECTED && blank($note)) {
            throw ValidationException::withMessages(['rejection_note' => 'Alasan penolakan wajib diisi.']);
        }

        return DB::transaction(function () use ($report, $decision, $note, $actor) {
            $locked = DailyReport::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== DailyReport::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => "Laporan harian harus berstatus submitted sebelum diverifikasi (status saat ini: {$locked->status}).",
                ]);
            }

            $locked->update([
                'status'         => $decision,
                'verified_by'    => $actor->id,
                'verified_at'    => now(),
                'rejection_note' => $decision === DailyReport::STATUS_REJECTED ? $note : null,
            ]);

            $this->auditService->log("daily_report.{$decision}", $locked, ['status' => 'submitted'], [
                'status' => $decision,
                'note'   => $note,
            ], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }

    /**
     * Submit physical progress measurement. If linked to a DailyReport, it MUST already be verified (Rule #12).
     */
    public function submitProgressVerification(array $data, User $actor): ProgressVerification
    {
        $wbs = WbsItem::findOrFail($data['wbs_item_id']);
        if ($wbs->proyek_id !== (int) $data['proyek_id']) {
            throw ValidationException::withMessages([
                'wbs_item_id' => 'WBS tidak sesuai dengan proyek yang dipilih.',
            ]);
        }

        if (! empty($data['daily_report_id'])) {
            $daily = DailyReport::findOrFail($data['daily_report_id']);
            if (! $daily->isVerified()) {
                throw ValidationException::withMessages([
                    'daily_report_id' => 'Daily Report harus diverifikasi terlebih dahulu sebelum digunakan untuk opname progres resmi.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $actor) {
            $prevCumulative = (float) ProgressVerification::where('proyek_id', $data['proyek_id'])
                ->where('wbs_item_id', $data['wbs_item_id'])
                ->where('status', ProgressVerification::STATUS_APPROVED)
                ->sum('volume_periode');

            $volPeriode = round((float) $data['volume_periode'], 3);
            $volCumulative = round($prevCumulative + $volPeriode, 3);

            $pct = isset($data['persen_progres_item']) ? (float) $data['persen_progres_item'] : 0.0;
            if (! empty($data['boq_item_id'])) {
                $boq = BoqItem::findOrFail($data['boq_item_id']);
                if ((float) $boq->volume_kontrak > 0) {
                    $pct = min(100.0, round(($volCumulative / (float) $boq->volume_kontrak) * 100, 2));
                }
            }

            $pv = ProgressVerification::create([
                'no_opname_progres'   => $this->numberingService->generateUniqueCode('PRG', 'progress_verifications', 'no_opname_progres'),
                'proyek_id'           => $data['proyek_id'],
                'wbs_item_id'         => $data['wbs_item_id'],
                'boq_item_id'         => $data['boq_item_id'] ?? null,
                'daily_report_id'     => $data['daily_report_id'] ?? null,
                'periode_akhir'       => $data['periode_akhir'],
                'volume_periode'      => $volPeriode,
                'volume_kumulatif'    => $volCumulative,
                'persen_progres_item' => $pct,
                'status'              => ProgressVerification::STATUS_SUBMITTED,
                'submitted_by'        => $actor->id,
                'catatan'             => $data['catatan'] ?? null,
            ]);

            $this->auditService->log('progress.submitted', $pv, null, $pv->toArray(), $pv->proyek_id, $actor);

            return $pv;
        });
    }

    /**
     * Approve physical progress measurement (Rule #13) and propagate progress to linked ProjectTasks.
     */
    public function approveProgressVerification(ProgressVerification $pv, string $decision, ?string $note, User $actor): ProgressVerification
    {
        if (! in_array($decision, [ProgressVerification::STATUS_APPROVED, ProgressVerification::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan verifikasi progres tidak valid.']);
        }

        return DB::transaction(function () use ($pv, $decision, $note, $actor) {
            $locked = ProgressVerification::whereKey($pv->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ProgressVerification::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'Pengukuran progres ini sudah diproses.',
                ]);
            }

            if ($decision === ProgressVerification::STATUS_APPROVED && $locked->daily_report_id) {
                $daily = DailyReport::findOrFail($locked->daily_report_id);
                if (! $daily->isVerified()) {
                    throw ValidationException::withMessages([
                        'daily_report_id' => 'Daily Report terkait belum diverifikasi.',
                    ]);
                }
            }

            $locked->update([
                'status'      => $decision,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'catatan'     => $note ?? $locked->catatan,
            ]);

            if ($decision === ProgressVerification::STATUS_APPROVED) {
                $pct = min(100.0, (float) $locked->persen_progres_item);
                $taskStatus = $pct >= 100.0
                    ? ProjectTask::STATUS_COMPLETED
                    : ($pct > 0 ? ProjectTask::STATUS_IN_PROGRESS : ProjectTask::STATUS_PLANNED);

                ProjectTask::where('proyek_id', $locked->proyek_id)
                    ->where('wbs_item_id', $locked->wbs_item_id)
                    ->update([
                        'progress_persen' => $pct,
                        'status'          => $taskStatus,
                    ]);
            }

            $this->auditService->log("progress.{$decision}", $locked, ['status' => 'submitted'], [
                'status' => $decision,
                'persen' => $locked->persen_progres_item,
            ], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }

    public function recordHseInspection(array $header, array $findings, User $actor): HseInspection
    {
        return DB::transaction(function () use ($header, $findings, $actor) {
            $inspection = HseInspection::create([
                'no_hse'       => $this->numberingService->generateUniqueCode('HSE', 'hse_inspections', 'no_hse'),
                'proyek_id'    => $header['proyek_id'],
                'tanggal'      => $header['tanggal'],
                'lokasi_area'  => $header['lokasi_area'],
                'inspector_id' => $actor->id,
                'status'       => $header['status'],
                'ringkasan'    => $header['ringkasan'] ?? null,
            ]);

            foreach ($findings as $f) {
                if (empty($f['deskripsi'])) {
                    continue;
                }

                HseInspectionFinding::create([
                    'hse_inspection_id'  => $inspection->id,
                    'kategori_temuan'    => $f['kategori_temuan'],
                    'deskripsi'          => $f['deskripsi'],
                    'tingkat_risiko'     => $f['tingkat_risiko'],
                    'tindakan_perbaikan' => $f['tindakan_perbaikan'] ?? null,
                    'is_resolved'        => false,
                ]);
            }

            $this->auditService->log('hse.inspected', $inspection, null, $inspection->toArray(), $inspection->proyek_id, $actor);

            return $inspection->load('findings');
        });
    }

    public function createNcr(array $data, User $actor): Ncr
    {
        return DB::transaction(function () use ($data, $actor) {
            $ncr = Ncr::create([
                'no_ncr'             => $this->numberingService->generateUniqueCode('NCR', 'ncrs', 'no_ncr'),
                'proyek_id'          => $data['proyek_id'],
                'source_type'        => $data['source_type'] ?? null,
                'source_id'          => $data['source_id'] ?? null,
                'judul'              => $data['judul'],
                'severity'           => $data['severity'],
                'temuan'             => $data['temuan'],
                'tindakan_korektif'  => $data['tindakan_korektif'] ?? null,
                'target_selesai'     => $data['target_selesai'] ?? null,
                'status'             => Ncr::STATUS_OPEN,
                'created_by'         => $actor->id,
            ]);

            $this->auditService->log('ncr.created', $ncr, null, $ncr->toArray(), $ncr->proyek_id, $actor);

            return $ncr;
        });
    }

    public function updateNcrStatus(Ncr $ncr, string $newStatus, ?string $tindakan, User $actor): Ncr
    {
        return DB::transaction(function () use ($ncr, $newStatus, $tindakan, $actor) {
            $locked = Ncr::whereKey($ncr->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Ncr::STATUS_VERIFIED) {
                throw ValidationException::withMessages([
                    'status' => 'NCR yang sudah verified tidak dapat diubah lagi.',
                ]);
            }

            $old = ['status' => $locked->status];

            $payload = [
                'status'            => $newStatus,
                'tindakan_korektif' => $tindakan ?: $locked->tindakan_korektif,
            ];

            if ($newStatus === Ncr::STATUS_VERIFIED) {
                $payload['verified_by'] = $actor->id;
                $payload['verified_at'] = now();
            }

            $locked->update($payload);
            $this->auditService->log('ncr.status_updated', $locked, $old, ['status' => $newStatus], $locked->proyek_id, $actor);

            return $locked->fresh();
        });
    }
}
