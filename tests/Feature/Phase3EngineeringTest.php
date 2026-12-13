<?php

namespace Tests\Feature;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Models\RabItem;
use App\Domain\Engineering\Models\WbsItem;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3EngineeringTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyek;
    private User $engineer;
    private User $outsiderEngineer;
    private User $finance;
    private User $director;
    private Material $material;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->proyek = Proyek::create([
            'kode_proyek' => 'PRJ-ENG-01',
            'nama'        => 'Pembangunan Jalan & Drainase Soreang',
            'status'      => 'aktif',
        ]);

        $this->engineer = User::factory()->create(['is_active' => true]);
        $this->engineer->roles()->attach(Role::where('code', 'site_engineer')->firstOrFail());
        app(AccessControlService::class)->assignUserToProject($this->engineer, $this->proyek, 'Site Engineer');

        $this->outsiderEngineer = User::factory()->create(['is_active' => true]);
        $this->outsiderEngineer->roles()->attach(Role::where('code', 'site_engineer')->firstOrFail());

        $this->finance = User::factory()->create(['is_active' => true]);
        $this->finance->roles()->attach(Role::where('code', 'finance_controller')->firstOrFail());

        $this->director = User::factory()->create(['is_active' => true]);
        $this->director->roles()->attach(Role::where('code', Role::PROJECT_DIRECTOR)->firstOrFail());

        $kat = KategoriMaterial::create(['nama' => 'Agregat']);
        $this->material = Material::create([
            'kode_material'        => 'MAT-AGG-01',
            'nama'                 => 'Batu Split 2/3',
            'kategori_material_id' => $kat->id,
            'satuan'               => 'm3',
            'stok'                 => 50,
            'stok_minimum'         => 10,
            'harga'                => 285000,
        ]);
    }

    public function test_wbs_and_boq_creation_calculates_decimal_subtotal(): void
    {
        $this->actingAs($this->engineer)->post(route('engineering.wbs.store', $this->proyek), [
            'kode_wbs'     => '1.0',
            'nama'         => 'Pekerjaan Perkerasan Jalan',
            'bobot_persen' => 45,
        ])->assertRedirect(route('engineering.wbs-boq', $this->proyek));

        $wbs = WbsItem::where('kode_wbs', '1.0')->firstOrFail();

        $this->actingAs($this->engineer)->post(route('engineering.boq.store', $this->proyek), [
            'wbs_item_id'    => $wbs->id,
            'material_id'    => $this->material->id,
            'kode_item'      => 'BOQ-1.1',
            'uraian'         => 'Lapis Pondasi Agregat Kelas A',
            'satuan'         => 'm3',
            'volume_kontrak' => 125.5,
            'harga_satuan'   => 300000,
        ])->assertRedirect(route('engineering.wbs-boq', $this->proyek));

        $boq = BoqItem::where('kode_item', 'BOQ-1.1')->firstOrFail();
        $this->assertEquals(37650000.00, (float) $boq->subtotal);
    }

    public function test_approved_rab_is_locked_and_revision_preserves_version_history(): void
    {
        $wbs = WbsItem::create([
            'proyek_id' => $this->proyek->id,
            'kode_wbs'  => '2.0',
            'nama'      => 'Pekerjaan Drainase',
        ]);

        // 1. Create RAB v1
        $this->actingAs($this->engineer)->post(route('engineering.rab.versions.store', $this->proyek), [
            'judul'   => 'RAB Awal Drainase',
            'catatan' => 'Baseline awal',
        ])->assertRedirect();

        $v1 = BudgetVersion::where('proyek_id', $this->proyek->id)->where('version_number', 1)->firstOrFail();

        // 2. Add item to draft v1
        $this->actingAs($this->engineer)->post(route('engineering.rab.items.store', $v1), [
            'wbs_item_id'   => $wbs->id,
            'cost_category' => 'material',
            'uraian'        => 'Beton Precast U-Ditch',
            'satuan'        => 'unit',
            'volume'        => 100,
            'harga_satuan'  => 500000,
        ])->assertRedirect();

        $this->assertEquals(50000000.00, (float) $v1->fresh()->total_anggaran);

        // 3. Submit v1 for approval -> Finance -> Director
        $this->actingAs($this->engineer)->post(route('engineering.rab.versions.submit', $v1))->assertRedirect();

        $approval1 = ApprovalRequest::where('approvable_type', BudgetVersion::class)
            ->where('approvable_id', $v1->id)
            ->firstOrFail();

        $this->actingAs($this->finance)->post(route('core.approvals.act', $approval1), [
            'decision' => 'approved',
            'comment'  => 'OK Finance',
        ]);
        $this->actingAs($this->director)->post(route('core.approvals.act', $approval1), [
            'decision' => 'approved',
            'comment'  => 'OK Director',
        ]);

        $v1->refresh();
        $this->assertEquals(BudgetVersion::STATUS_APPROVED, $v1->status);

        // 4. Attempting to modify approved v1 directly MUST fail
        $this->actingAs($this->engineer)->post(route('engineering.rab.items.store', $v1), [
            'wbs_item_id'   => $wbs->id,
            'cost_category' => 'labor',
            'uraian'        => 'Upah Ilegal',
            'satuan'        => 'oh',
            'volume'        => 10,
            'harga_satuan'  => 150000,
        ])->assertSessionHasErrors('status');

        $rabItem = RabItem::where('budget_version_id', $v1->id)->firstOrFail();
        $this->actingAs($this->engineer)->delete(route('engineering.rab.items.destroy', $rabItem))
            ->assertSessionHasErrors('status');

        // 5. Revise v1 -> creates draft v2 cloning items
        $this->actingAs($this->engineer)->post(route('engineering.rab.versions.revise', $v1), [
            'judul' => 'Revisi RAB Drainase #1',
        ])->assertRedirect();

        $v2 = BudgetVersion::where('proyek_id', $this->proyek->id)->where('version_number', 2)->firstOrFail();
        $this->assertEquals($v1->id, $v2->parent_version_id);
        $this->assertEquals(50000000.00, (float) $v2->total_anggaran);

        // Add additional cost to v2
        $this->actingAs($this->engineer)->post(route('engineering.rab.items.store', $v2), [
            'wbs_item_id'   => $wbs->id,
            'cost_category' => 'equipment',
            'uraian'        => 'Sewa Excavator Mini',
            'satuan'        => 'jam',
            'volume'        => 40,
            'harga_satuan'  => 350000,
        ])->assertRedirect();

        $this->assertEquals(64000000.00, (float) $v2->fresh()->total_anggaran);

        // Submit & approve v2 -> v1 becomes superseded, v2 becomes approved
        $this->actingAs($this->engineer)->post(route('engineering.rab.versions.submit', $v2));
        $approval2 = ApprovalRequest::where('approvable_type', BudgetVersion::class)
            ->where('approvable_id', $v2->id)
            ->firstOrFail();

        $this->actingAs($this->finance)->post(route('core.approvals.act', $approval2), ['decision' => 'approved']);
        $this->actingAs($this->director)->post(route('core.approvals.act', $approval2), ['decision' => 'approved']);

        $this->assertEquals(BudgetVersion::STATUS_SUPERSEDED, $v1->fresh()->status);
        $this->assertEquals(BudgetVersion::STATUS_APPROVED, $v2->fresh()->status);
    }

    public function test_schedule_gantt_and_circular_dependency_prevention(): void
    {
        $this->actingAs($this->engineer)->post(route('engineering.tasks.store', $this->proyek), [
            'nama'          => 'Pembersihan Lahan',
            'planned_start' => '2026-05-01',
            'planned_end'   => '2026-05-10',
            'bobot_rencana' => 20,
        ])->assertRedirect();

        $taskA = ProjectTask::where('nama', 'Pembersihan Lahan')->firstOrFail();

        $this->actingAs($this->engineer)->post(route('engineering.tasks.store', $this->proyek), [
            'nama'                => 'Galian Tanah',
            'planned_start'       => '2026-05-11',
            'planned_end'         => '2026-05-25',
            'bobot_rencana'       => 30,
            'predecessor_task_id' => $taskA->id,
            'dependency_type'     => 'FS',
        ])->assertRedirect();

        $taskB = ProjectTask::where('nama', 'Galian Tanah')->firstOrFail();

        // Adding B as predecessor of A creates cycle A -> B -> A -> must fail
        $this->actingAs($this->engineer)->post(route('engineering.tasks.dependencies.store', $taskA), [
            'predecessor_task_id' => $taskB->id,
            'type'                => 'FS',
        ])->assertSessionHasErrors('predecessor_task_id');

        $ganttResp = $this->actingAs($this->engineer)->get(route('engineering.schedule', $this->proyek));
        $ganttResp->assertStatus(200);
        $ganttResp->assertSee('Visualisasi Gantt Chart Rencana');
    }

    public function test_rbac_and_pbac_protect_engineering_routes(): void
    {
        // Outsider engineer cannot access unassigned project
        $this->actingAs($this->outsiderEngineer)->get(route('engineering.wbs-boq', $this->proyek))->assertForbidden();

        // Warehouse admin lacks engineering.manage permission
        $warehouse = User::factory()->create(['is_active' => true]);
        $warehouse->roles()->attach(Role::where('code', 'warehouse_admin')->firstOrFail());
        app(AccessControlService::class)->assignUserToProject($warehouse, $this->proyek, 'Warehouse');

        $this->actingAs($warehouse)->get(route('engineering.index'))->assertForbidden();
    }
}
