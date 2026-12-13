<?php

namespace Tests\Feature;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Project\Models\ContractAddendum;
use App\Domain\Project\Models\ProjectContract;
use App\Domain\Project\Models\ProjectMilestone;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2ProjectContractTest extends TestCase
{
    use RefreshDatabase;

    private User $director;
    private User $pm;
    private User $outsiderPm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->director = User::factory()->create(['is_active' => true]);
        $this->director->roles()->attach(Role::where('code', Role::PROJECT_DIRECTOR)->firstOrFail());

        $this->pm = User::factory()->create(['is_active' => true]);
        $this->pm->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());

        $this->outsiderPm = User::factory()->create(['is_active' => true]);
        $this->outsiderPm->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());
    }

    public function test_creating_project_with_contract_metadata_auto_assigns_pm(): void
    {
        $response = $this->actingAs($this->director)->post(route('data-proyek.store'), [
            'kode_proyek'        => 'PRJ-TAS-2026-01',
            'nama'               => 'Pembangunan Jembatan Cisangkuy',
            'lokasi'             => 'Kab. Bandung',
            'klien'              => 'Dinas Bina Marga Jabar',
            'jenis_pekerjaan'    => 'bridge',
            'nilai_kontrak'      => 2500000000,
            'retensi_persen'     => 5,
            'project_manager_id' => $this->pm->id,
            'tanggal_mulai'      => '2026-01-10',
            'tanggal_selesai'    => '2026-09-10',
            'status'             => 'aktif',
        ]);

        $proyek = Proyek::where('kode_proyek', 'PRJ-TAS-2026-01')->firstOrFail();
        $response->assertRedirect(route('data-proyek.show', $proyek));

        $this->assertTrue($this->pm->canAccessProyek($proyek));
        $this->assertEquals(2500000000.00, $proyek->effectiveContractValue());
    }

    public function test_active_contract_cannot_be_silently_edited_and_approved_addendum_updates_effective_value(): void
    {
        $proyek = Proyek::create([
            'kode_proyek'        => 'PRJ-ROAD-01',
            'nama'               => 'Cut & Fill Kawasan Industri Majalaya',
            'klien'              => 'PT Majalaya Industrial Estate',
            'jenis_pekerjaan'    => 'cut_and_fill',
            'nilai_kontrak'      => 1000000000,
            'project_manager_id' => $this->pm->id,
            'status'             => 'aktif',
        ]);

        app(AccessControlService::class)->assignUserToProject($this->pm, $proyek, 'Project Manager');

        // 1. Create draft contract
        $this->actingAs($this->pm)->post(route('projects.contracts.store', $proyek), [
            'no_kontrak'      => 'KTR-2026-001',
            'judul'           => 'Kontrak Induk Cut & Fill Tahap 1',
            'pihak_klien'     => 'PT Majalaya Industrial Estate',
            'nilai_kontrak'   => 1000000000,
            'tanggal_kontrak' => '2026-02-01',
            'tanggal_mulai'   => '2026-02-05',
            'tanggal_selesai' => '2026-06-05',
        ])->assertRedirect(route('data-proyek.show', $proyek));

        $contract = ProjectContract::where('no_kontrak', 'KTR-2026-001')->firstOrFail();

        // 2. Activate contract
        $this->actingAs($this->pm)->post(route('projects.contracts.activate', $contract))
            ->assertRedirect(route('data-proyek.show', $proyek));

        $contract->refresh();
        $this->assertEquals(ProjectContract::STATUS_ACTIVE, $contract->status);

        // 3. Attempt silent edit on active contract -> rejected
        $this->actingAs($this->pm)->put(route('projects.contracts.update', $contract), [
            'no_kontrak'      => 'KTR-2026-001',
            'judul'           => 'Diubah diam-diam',
            'pihak_klien'     => 'PT Majalaya Industrial Estate',
            'nilai_kontrak'   => 500000000,
            'tanggal_kontrak' => '2026-02-01',
            'tanggal_mulai'   => '2026-02-05',
            'tanggal_selesai' => '2026-06-05',
        ])->assertSessionHasErrors('status');

        $this->assertEquals(1000000000.00, $contract->fresh()->effectiveContractValue());

        // 4. Create Addendum (+250M, +15 days) -> draft must NOT affect effective value yet
        $this->actingAs($this->pm)->post(route('projects.addendums.store', $contract), [
            'no_addendum'      => 'ADD-2026-001',
            'judul'            => 'Pekerjaan Tambah Retaining Wall',
            'perubahan_nilai'  => 250000000,
            'perubahan_hari'   => 15,
            'tanggal_addendum' => '2026-03-01',
            'alasan'           => 'Kondisi kontur tanah memerlukan turap tambahan',
        ])->assertRedirect(route('data-proyek.show', $proyek));

        $addendum = ContractAddendum::where('no_addendum', 'ADD-2026-001')->firstOrFail();
        $this->assertEquals(1000000000.00, $contract->effectiveContractValue());

        // 5. Submit Addendum for approval
        $this->actingAs($this->pm)->post(route('projects.addendums.submit', $addendum))
            ->assertRedirect(route('data-proyek.show', $proyek));

        $approval = ApprovalRequest::where('approvable_type', ContractAddendum::class)
            ->where('approvable_id', $addendum->id)
            ->firstOrFail();

        // Step 1: PM approves -> Step 2
        $this->actingAs($this->pm)->post(route('core.approvals.act', $approval), [
            'decision' => 'approved',
            'comment'  => 'Volume tambahan terverifikasi di site',
        ]);

        $this->assertEquals(ContractAddendum::STATUS_SUBMITTED, $addendum->fresh()->status);

        // Step 2: Project Director approves -> Addendum becomes approved
        $this->actingAs($this->director)->post(route('core.approvals.act', $approval), [
            'decision' => 'approved',
            'comment'  => 'CCO disetujui',
        ]);

        $addendum->refresh();
        $this->assertEquals(ContractAddendum::STATUS_APPROVED, $addendum->status);
        $this->assertEquals(1250000000.00, $proyek->effectiveContractValue());
        $this->assertEquals('2026-06-20', $contract->effectiveEndDate()->toDateString());
    }

    public function test_milestone_management_and_pbac_protection(): void
    {
        $proyek = Proyek::create(['nama' => 'Drainase Kota Cimahi', 'status' => 'aktif']);
        app(AccessControlService::class)->assignUserToProject($this->pm, $proyek, 'Project Manager');

        // Outsider PM cannot add milestone or contract to unassigned project
        $this->actingAs($this->outsiderPm)->post(route('projects.milestones.store', $proyek), [
            'judul'          => 'Ilegal Milestone',
            'target_tanggal' => '2026-04-01',
            'bobot_persen'   => 20,
            'status'         => 'pending',
        ])->assertForbidden();

        // Assigned PM creates and achieves milestone
        $this->actingAs($this->pm)->post(route('projects.milestones.store', $proyek), [
            'judul'          => 'Galian Saluran Primer',
            'target_tanggal' => '2026-04-01',
            'bobot_persen'   => 30,
            'status'         => 'pending',
        ])->assertRedirect(route('data-proyek.show', $proyek));

        $milestone = ProjectMilestone::firstOrFail();

        $this->actingAs($this->pm)->patch(route('projects.milestones.status', $milestone), [
            'status' => 'achieved',
        ])->assertRedirect(route('data-proyek.show', $proyek));

        $milestone->refresh();
        $this->assertEquals('achieved', $milestone->status);
        $this->assertNotNull($milestone->tanggal_capai);
    }
}
