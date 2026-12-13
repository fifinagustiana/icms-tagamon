<?php

namespace Tests\Feature;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\AuditLog;
use App\Domain\Core\Models\Document;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\ApprovalService;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase1CoreAccessTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyekA;
    private Proyek $proyekB;
    private Material $material;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->proyekA = Proyek::create(['nama' => 'Proyek Tol Cisumdawu Seksi 1', 'status' => 'aktif']);
        $this->proyekB = Proyek::create(['nama' => 'Proyek Jembatan Citarum', 'status' => 'aktif']);

        $kat = KategoriMaterial::create(['nama' => 'Semen']);
        $this->material = Material::create([
            'kode_material' => 'MAT-SMN-100',
            'nama' => 'Semen Gresik 50kg',
            'kategori_material_id' => $kat->id,
            'satuan' => 'sak',
            'stok' => 100,
            'stok_minimum' => 10,
            'harga' => 65000,
        ]);
    }

    public function test_public_registration_creates_inactive_user_and_blocks_login_until_activated(): void
    {
        $response = $this->post('/register', [
            'name' => 'Karyawan Baru',
            'email' => 'baru@tagamon.co.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $user = User::where('email', 'baru@tagamon.co.id')->firstOrFail();
        $this->assertFalse($user->is_active);

        $loginResp = $this->post('/login', [
            'email' => 'baru@tagamon.co.id',
            'password' => 'password123',
        ]);

        $loginResp->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_rbac_blocks_unauthorized_user_from_core_admin_and_export_routes(): void
    {
        $siteEngineer = User::factory()->create(['is_active' => true]);
        $siteEngineer->roles()->attach(Role::where('code', 'site_engineer')->firstOrFail());

        $this->actingAs($siteEngineer)->get(route('core.users.index'))->assertForbidden();
        $this->actingAs($siteEngineer)->get(route('core.roles.index'))->assertForbidden();
        $this->actingAs($siteEngineer)->get(route('core.audit-logs.index'))->assertForbidden();
        $this->actingAs($siteEngineer)->get(route('laporan.export', ['format' => 'pdf']))->assertForbidden();
    }

    public function test_pbac_restricts_user_to_assigned_projects_only(): void
    {
        $siteEngineer = User::factory()->create(['is_active' => true]);
        $siteEngineer->roles()->attach(Role::where('code', 'site_engineer')->firstOrFail());

        app(AccessControlService::class)->assignUserToProject($siteEngineer, $this->proyekA, 'Site Engineer');

        // Can see Proyek A in list & view Proyek A
        $indexResp = $this->actingAs($siteEngineer)->get(route('data-proyek.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee($this->proyekA->nama);
        $indexResp->assertDontSee($this->proyekB->nama);

        $this->actingAs($siteEngineer)->get(route('data-proyek.show', $this->proyekA))->assertStatus(200);
        $this->actingAs($siteEngineer)->get(route('data-proyek.show', $this->proyekB))->assertForbidden();

        // Can record outbound for Proyek A, blocked for Proyek B
        $this->actingAs($siteEngineer)->post(route('material-keluar.store'), [
            'material_id' => $this->material->id,
            'proyek_id' => $this->proyekA->id,
            'jumlah' => 5,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect(route('material-keluar.index'));

        $this->actingAs($siteEngineer)->post(route('material-keluar.store'), [
            'material_id' => $this->material->id,
            'proyek_id' => $this->proyekB->id,
            'jumlah' => 5,
            'tanggal' => now()->toDateString(),
        ])->assertForbidden();

        $this->assertEquals(95, $this->material->fresh()->stok);
        $this->assertTrue(AuditLog::where('action', 'material_keluar.created')->exists());
    }

    public function test_multi_step_approval_workflow_enforces_role_order_and_audits_decisions(): void
    {
        $access = app(AccessControlService::class);

        $requester = User::factory()->create(['is_active' => true]);
        $requester->roles()->attach(Role::where('code', 'procurement_officer')->firstOrFail());
        $access->assignUserToProject($requester, $this->proyekA, 'Procurement');

        $pm = User::factory()->create(['is_active' => true]);
        $pm->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());
        $access->assignUserToProject($pm, $this->proyekA, 'Project Manager');

        $finance = User::factory()->create(['is_active' => true]);
        $finance->roles()->attach(Role::where('code', 'finance_controller')->firstOrFail());

        $director = User::factory()->create(['is_active' => true]);
        $director->roles()->attach(Role::where('code', Role::PROJECT_DIRECTOR)->firstOrFail());

        $approvalService = app(ApprovalService::class);

        // PO value 60M triggers all 3 steps (PM -> Finance >= 10M -> Director >= 50M)
        $approval = $approvalService->submit(
            $this->proyekA,
            'po_approval',
            $requester,
            60000000,
            $this->proyekA->id,
            'Pengajuan PO Beton & Besi'
        );

        $this->assertEquals(1, $approval->current_step);
        $this->assertEquals(ApprovalRequest::STATUS_PENDING, $approval->status);

        // Finance cannot approve Step 1
        $this->actingAs($finance)
            ->post(route('core.approvals.act', $approval), ['decision' => 'approved'])
            ->assertForbidden();

        // Step 1: PM approves -> advances to Step 2
        $this->actingAs($pm)
            ->post(route('core.approvals.act', $approval), [
                'decision' => 'approved',
                'comment' => 'Volume sesuai kebutuhan lapangan',
            ])
            ->assertRedirect(route('core.approvals.show', $approval));

        $approval->refresh();
        $this->assertEquals(2, $approval->current_step);
        $this->assertEquals(ApprovalRequest::STATUS_PENDING, $approval->status);

        // Step 2: Finance approves -> advances to Step 3
        $this->actingAs($finance)
            ->post(route('core.approvals.act', $approval), [
                'decision' => 'approved',
                'comment' => 'Anggaran tersedia',
            ])
            ->assertRedirect(route('core.approvals.show', $approval));

        $approval->refresh();
        $this->assertEquals(3, $approval->current_step);

        // Step 3: Director approves -> completed
        $this->actingAs($director)
            ->post(route('core.approvals.act', $approval), [
                'decision' => 'approved',
                'comment' => 'Disetujui eksekutif',
            ])
            ->assertRedirect(route('core.approvals.show', $approval));

        $approval->refresh();
        $this->assertEquals(ApprovalRequest::STATUS_APPROVED, $approval->status);
        $this->assertNotNull($approval->completed_at);
        $this->assertCount(4, $approval->actions); // submitted + 3 approved
        $this->assertTrue($approvalService->isEntityApproved($this->proyekA));
    }

    public function test_document_upload_and_download_respects_project_access(): void
    {
        Storage::fake('local');

        $access = app(AccessControlService::class);
        $pmA = User::factory()->create(['is_active' => true]);
        $pmA->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());
        $access->assignUserToProject($pmA, $this->proyekA, 'PM');

        $pmB = User::factory()->create(['is_active' => true]);
        $pmB->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());
        $access->assignUserToProject($pmB, $this->proyekB, 'PM');

        $file = UploadedFile::fake()->create('kontrak-seksi-1.pdf', 120, 'application/pdf');

        $this->actingAs($pmA)->post(route('core.documents.store'), [
            'proyek_id' => $this->proyekA->id,
            'title' => 'Kontrak Induk Seksi 1',
            'category' => 'contract',
            'file' => $file,
        ])->assertRedirect();

        $doc = Document::firstOrFail();

        $this->actingAs($pmA)->get(route('core.documents.download', $doc))->assertStatus(200);
        $this->actingAs($pmB)->get(route('core.documents.download', $doc))->assertForbidden();
    }
}
