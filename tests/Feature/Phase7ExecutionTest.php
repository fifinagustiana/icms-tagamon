<?php

namespace Tests\Feature;

use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Execution\Models\DailyReport;
use App\Domain\Execution\Models\HseInspectionFinding;
use App\Domain\Execution\Models\Ncr;
use App\Domain\Execution\Models\ProgressVerification;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7ExecutionTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyek;
    private WbsItem $wbs;
    private BoqItem $boq;
    private ProjectTask $task;
    private User $engineer;
    private User $pm;
    private User $hse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->proyek = Proyek::create([
            'kode_proyek' => 'PRJ-EXEC-01',
            'nama'        => 'Retaining Wall Ciumbuleuit',
            'status'      => 'aktif',
        ]);

        $this->wbs = WbsItem::create([
            'proyek_id'    => $this->proyek->id,
            'kode_wbs'     => '1.1',
            'nama'         => 'Pekerjaan Dinding Penahan Tanah',
            'bobot_persen' => 100,
        ]);

        $this->boq = BoqItem::create([
            'proyek_id'      => $this->proyek->id,
            'wbs_item_id'    => $this->wbs->id,
            'kode_item'      => 'BOQ-RW-01',
            'uraian'         => 'Pasangan Batu Kali & Beton',
            'satuan'         => 'm3',
            'volume_kontrak' => 200,
            'harga_satuan'   => 900000,
            'subtotal'       => 180000000,
        ]);

        $this->task = ProjectTask::create([
            'proyek_id'     => $this->proyek->id,
            'wbs_item_id'   => $this->wbs->id,
            'nama'          => 'Pemasangan Dinding Penahan',
            'planned_start' => '2026-07-01',
            'planned_end'   => '2026-07-30',
            'bobot_rencana' => 100,
        ]);

        $access = app(AccessControlService::class);

        $this->engineer = User::factory()->create(['is_active' => true]);
        $this->engineer->roles()->attach(Role::where('code', 'site_engineer')->firstOrFail());
        $access->assignUserToProject($this->engineer, $this->proyek, 'Site Engineer');

        $this->pm = User::factory()->create(['is_active' => true]);
        $this->pm->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());
        $access->assignUserToProject($this->pm, $this->proyek, 'Project Manager');

        $this->hse = User::factory()->create(['is_active' => true]);
        $this->hse->roles()->attach(Role::where('code', 'qc_hse_officer')->firstOrFail());
        $access->assignUserToProject($this->hse, $this->proyek, 'HSE Officer');
    }

    public function test_daily_report_must_be_verified_before_updating_official_progress(): void
    {
        // 1. Site engineer creates & submits Daily Report
        $this->actingAs($this->engineer)->post(route('execution.daily-reports.store'), [
            'proyek_id'           => $this->proyek->id,
            'tanggal'             => '2026-07-05',
            'cuaca'               => 'cerah',
            'tenaga_kerja_count'  => 18,
            'ringkasan_pekerjaan' => 'Pemasangan batu kali segmen 1',
            'wbs_item_id'         => $this->wbs->id,
            'uraian_aktivitas'    => 'Cor pondasi',
            'volume_harian'       => 50,
            'satuan'              => 'm3',
        ])->assertRedirect();

        $report = DailyReport::firstOrFail();
        $this->actingAs($this->engineer)->post(route('execution.daily-reports.submit', $report))->assertRedirect();

        // Rule #12: Cannot use unverified daily report for official progress opname
        $this->actingAs($this->engineer)->post(route('execution.progress.store'), [
            'proyek_id'       => $this->proyek->id,
            'wbs_item_id'     => $this->wbs->id,
            'boq_item_id'     => $this->boq->id,
            'daily_report_id' => $report->id,
            'periode_akhir'   => '2026-07-05',
            'volume_periode'  => 50,
        ])->assertSessionHasErrors('daily_report_id');

        // Site engineer cannot self-verify
        $this->actingAs($this->engineer)->post(route('execution.daily-reports.verify', $report), [
            'decision' => 'verified',
        ])->assertForbidden();

        // PM verifies daily report
        $this->actingAs($this->pm)->post(route('execution.daily-reports.verify', $report), [
            'decision' => 'verified',
        ])->assertRedirect();

        $this->assertTrue($report->fresh()->isVerified());

        // Now submit progress measurement referencing verified report (50 / 200 m3 = 25%)
        $this->actingAs($this->engineer)->post(route('execution.progress.store'), [
            'proyek_id'       => $this->proyek->id,
            'wbs_item_id'     => $this->wbs->id,
            'boq_item_id'     => $this->boq->id,
            'daily_report_id' => $report->id,
            'periode_akhir'   => '2026-07-05',
            'volume_periode'  => 50,
        ])->assertRedirect();

        $pv = ProgressVerification::firstOrFail();

        // Rule #13: Before approval, official progress MUST still be 0%
        $this->assertEquals(0.0, $this->proyek->officialPhysicalProgress());

        // Engineer cannot self-approve official progress
        $this->actingAs($this->engineer)->post(route('execution.progress.approve', $pv), [
            'decision' => 'approved',
        ])->assertForbidden();

        // PM approves progress -> official progress becomes 25% & ProjectTask updates
        $this->actingAs($this->pm)->post(route('execution.progress.approve', $pv), [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->assertEquals(25.0, $this->proyek->officialPhysicalProgress());
        $this->assertEquals(25.0, $this->task->fresh()->progress_persen);
        $this->assertEquals(ProjectTask::STATUS_IN_PROGRESS, $this->task->fresh()->status);
    }

    public function test_hse_inspection_and_ncr_verification_workflow(): void
    {
        $this->actingAs($this->hse)->post(route('execution.hse.store'), [
            'proyek_id'          => $this->proyek->id,
            'tanggal'            => '2026-07-06',
            'lokasi_area'        => 'Area Galian Lereng',
            'status'             => 'needs_attention',
            'kategori_temuan'    => 'Proteksi Lereng',
            'deskripsi_temuan'   => 'Rambu batas galian belum terpasang',
            'tingkat_risiko'     => 'high',
            'tindakan_perbaikan' => 'Pasang barikade & rambu K3',
        ])->assertRedirect();

        $finding = HseInspectionFinding::firstOrFail();
        $this->assertFalse($finding->is_resolved);

        $this->actingAs($this->engineer)->post(route('execution.hse.findings.resolve', $finding))->assertRedirect();
        $this->assertTrue($finding->fresh()->is_resolved);

        // NCR flow
        $this->actingAs($this->hse)->post(route('execution.ncr.store'), [
            'proyek_id' => $this->proyek->id,
            'judul'     => 'Mutu Beton K-250 Kurang Slump',
            'severity'  => 'major',
            'temuan'    => 'Slump tes hanya 5cm di bawah toleransi 8-12cm',
        ])->assertRedirect();

        $ncr = Ncr::firstOrFail();

        // Engineer closes NCR after corrective action
        $this->actingAs($this->engineer)->patch(route('execution.ncr.status', $ncr), [
            'status'            => Ncr::STATUS_CLOSED,
            'tindakan_korektif' => 'Mix ulang batch sesuai JMF',
        ])->assertRedirect();

        // Engineer cannot verify NCR closure (403)
        $this->actingAs($this->engineer)->patch(route('execution.ncr.status', $ncr), [
            'status' => Ncr::STATUS_VERIFIED,
        ])->assertForbidden();

        // HSE/QC officer verifies NCR closure
        $this->actingAs($this->hse)->patch(route('execution.ncr.status', $ncr), [
            'status' => Ncr::STATUS_VERIFIED,
        ])->assertRedirect();

        $this->assertEquals(Ncr::STATUS_VERIFIED, $ncr->fresh()->status);
        $this->assertNotNull($ncr->fresh()->verified_at);
    }
}
