<?php

namespace Tests\Feature;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Logistics\Models\InventoryLedger;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Models\WarehouseStock;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\MaterialRequest;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Models\SupplierQuotation;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5ProcurementTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyek;
    private Warehouse $warehouse;
    private Material $material;
    private Supplier $supplierA;
    private Supplier $supplierB;
    private User $engineer;
    private User $pm;
    private User $procurement;
    private User $qc;
    private User $finance;
    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->proyek = Proyek::create([
            'kode_proyek' => 'PRJ-PROC-01',
            'nama'        => 'Proyek Jembatan Padalarang',
            'status'      => 'aktif',
        ]);

        $this->warehouse = Warehouse::where('kode', 'WH-BDG-01')->firstOrFail();

        $kat = KategoriMaterial::create(['nama' => 'Besi']);
        $this->material = Material::create([
            'kode_material'        => 'MAT-BSI-99',
            'nama'                 => 'Besi Beton D19',
            'kategori_material_id' => $kat->id,
            'satuan'               => 'batang',
            'stok'                 => 0,
            'stok_minimum'         => 10,
            'harga'                => 200000,
        ]);

        $this->supplierA = Supplier::create(['nama' => 'PT Baja Mandiri']);
        $this->supplierB = Supplier::create(['nama' => 'CV Besi Jaya']);

        $access = app(AccessControlService::class);

        $this->engineer = User::factory()->create(['is_active' => true]);
        $this->engineer->roles()->attach(Role::where('code', 'site_engineer')->firstOrFail());
        $access->assignUserToProject($this->engineer, $this->proyek, 'Site Engineer');

        $this->pm = User::factory()->create(['is_active' => true]);
        $this->pm->roles()->attach(Role::where('code', 'project_manager')->firstOrFail());
        $access->assignUserToProject($this->pm, $this->proyek, 'Project Manager');

        $this->procurement = User::factory()->create(['is_active' => true]);
        $this->procurement->roles()->attach(Role::where('code', 'procurement_officer')->firstOrFail());
        $access->assignUserToProject($this->procurement, $this->proyek, 'Procurement');

        $this->qc = User::factory()->create(['is_active' => true]);
        $this->qc->roles()->attach(Role::where('code', 'qc_hse_officer')->firstOrFail());
        $access->assignUserToProject($this->qc, $this->proyek, 'QC Officer');

        $this->finance = User::factory()->create(['is_active' => true]);
        $this->finance->roles()->attach(Role::where('code', 'finance_controller')->firstOrFail());

        $this->director = User::factory()->create(['is_active' => true]);
        $this->director->roles()->attach(Role::where('code', Role::PROJECT_DIRECTOR)->firstOrFail());
    }

    public function test_full_procurement_cycle_with_partial_grn_and_qc_rejection_quarantine(): void
    {
        // 1. Site Engineer creates MR for 100 batang & submits
        $this->actingAs($this->engineer)->post(route('procurement.mr.store'), [
            'proyek_id'     => $this->proyek->id,
            'warehouse_id'  => $this->warehouse->id,
            'material_id'   => $this->material->id,
            'qty_requested' => 100,
            'needed_date'   => now()->addDays(7)->toDateString(),
        ])->assertRedirect(route('procurement.mr.index'));

        $mr = MaterialRequest::firstOrFail();
        $this->actingAs($this->engineer)->post(route('procurement.mr.submit', $mr))->assertRedirect();

        $mrApproval = ApprovalRequest::where('approvable_type', MaterialRequest::class)
            ->where('approvable_id', $mr->id)
            ->firstOrFail();

        $this->actingAs($this->pm)->post(route('core.approvals.act', $mrApproval), ['decision' => 'approved']);
        $this->assertEquals(MaterialRequest::STATUS_APPROVED, $mr->fresh()->status);

        // 2. Procurement converts MR -> PR and logs 2 quotations (Supplier A: 550,000, Supplier B: 520,000)
        $this->actingAs($this->procurement)->post(route('procurement.mr.convert-pr', $mr))->assertRedirect();
        $pr = PurchaseRequisition::firstOrFail();

        $this->actingAs($this->procurement)->post(route('procurement.quotations.store', $pr), [
            'supplier_id' => $this->supplierA->id,
            'tanggal'     => now()->toDateString(),
            'material_id' => $this->material->id,
            'qty'         => 100,
            'unit_price'  => 550000,
        ]);

        $this->actingAs($this->procurement)->post(route('procurement.quotations.store', $pr), [
            'supplier_id' => $this->supplierB->id,
            'tanggal'     => now()->toDateString(),
            'material_id' => $this->material->id,
            'qty'         => 100,
            'unit_price'  => 520000,
        ]);

        $winningQuote = SupplierQuotation::where('supplier_id', $this->supplierB->id)->firstOrFail();
        $this->actingAs($this->procurement)->post(route('procurement.quotations.select', $winningQuote));

        // 3. Create PO from selected quotation (100 * 520,000 = 52,000,000 + 11% tax = 57,720,000 -> 3-step PO approval)
        $this->actingAs($this->procurement)->post(route('procurement.po.from-quotation', $winningQuote), [
            'warehouse_id' => $this->warehouse->id,
            'tax_percent'  => 11,
        ])->assertRedirect();

        $po = PurchaseOrder::with('items')->firstOrFail();
        $this->assertEquals(57720000.00, (float) $po->total_amount);

        $this->actingAs($this->procurement)->post(route('procurement.po.submit', $po));
        $poApproval = ApprovalRequest::where('approvable_type', PurchaseOrder::class)
            ->where('approvable_id', $po->id)
            ->firstOrFail();

        $this->actingAs($this->pm)->post(route('core.approvals.act', $poApproval), ['decision' => 'approved']);
        $this->actingAs($this->finance)->post(route('core.approvals.act', $poApproval), ['decision' => 'approved']);
        $this->actingAs($this->director)->post(route('core.approvals.act', $poApproval), ['decision' => 'approved']);

        $po->refresh();
        $this->assertEquals(PurchaseOrder::STATUS_APPROVED, $po->status);

        // Master price changes later — PO unit_price (520,000) must remain snapshot in ledger!
        $this->material->update(['harga' => 999000]);

        $poItem = $po->items->first();

        // 4. Partial GRN #1: Receive 60 units -> pending QC, stock must remain 0!
        $this->actingAs($this->procurement)->post(route('procurement.grn.store', $po), [
            'tanggal'        => now()->toDateString(),
            'surat_jalan_no' => 'SJ-001',
            'items'          => [
                ['purchase_order_item_id' => $poItem->id, 'qty_received_raw' => 60],
            ],
        ])->assertRedirect();

        $grn1 = GoodsReceipt::with('items')->firstOrFail();
        $this->assertEquals(0, $this->material->fresh()->stok);

        // 5. QC Inspection on GRN #1: 50 accepted, 10 rejected (corroded)
        $grn1Item = $grn1->items->first();
        $this->actingAs($this->qc)->post(route('procurement.grn.qc', $grn1), [
            'tanggal' => now()->toDateString(),
            'results' => [
                $grn1Item->id => [
                    'qty_accepted'  => 50,
                    'qty_rejected'  => 10,
                    'finding_notes' => '10 batang berkarat berat',
                ],
            ],
        ])->assertRedirect();

        $stock = WarehouseStock::where('warehouse_id', $this->warehouse->id)
            ->where('material_id', $this->material->id)
            ->firstOrFail();

        // Rule #6: ONLY 50 accepted enter usable stock, 10 rejected go to quarantine!
        $this->assertEquals(50, $stock->qty_on_hand);
        $this->assertEquals(10, $stock->qty_quarantine);
        $this->assertEquals(50, $this->material->fresh()->stok);
        $this->assertEquals(PurchaseOrder::STATUS_PARTIAL_RECEIVED, $po->fresh()->status);

        // Rule #17: Ledger snapshot price uses PO unit_price (520,000), not current master price (999,000)
        $ledger = InventoryLedger::where('no_referensi', $grn1->no_grn)->firstOrFail();
        $this->assertEquals(520000.00, (float) $ledger->unit_cost);

        // 6. Over-receiving check: remaining PO qty is 50 (100 ordered - 50 QC accepted). Attempting 60 must fail!
        $this->actingAs($this->procurement)->post(route('procurement.grn.store', $po), [
            'tanggal' => now()->toDateString(),
            'items'   => [
                ['purchase_order_item_id' => $poItem->id, 'qty_received_raw' => 60],
            ],
        ])->assertSessionHasErrors('qty');

        // 7. Partial GRN #2 for remaining 50 -> QC passes all 50 -> PO becomes RECEIVED & usable stock = 100
        $this->actingAs($this->procurement)->post(route('procurement.grn.store', $po), [
            'tanggal'        => now()->toDateString(),
            'surat_jalan_no' => 'SJ-002',
            'items'          => [
                ['purchase_order_item_id' => $poItem->id, 'qty_received_raw' => 50],
            ],
        ])->assertRedirect();

        $grn2 = GoodsReceipt::with('items')->where('id', '!=', $grn1->id)->firstOrFail();
        $grn2Item = $grn2->items->first();

        $this->actingAs($this->qc)->post(route('procurement.grn.qc', $grn2), [
            'tanggal' => now()->toDateString(),
            'results' => [
                $grn2Item->id => ['qty_accepted' => 50, 'qty_rejected' => 0],
            ],
        ])->assertRedirect();

        $this->assertEquals(100, $stock->fresh()->qty_on_hand);
        $this->assertEquals(10, $stock->fresh()->qty_quarantine);
        $this->assertEquals(PurchaseOrder::STATUS_RECEIVED, $po->fresh()->status);
    }
}
