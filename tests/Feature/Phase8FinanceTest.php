<?php

namespace Tests\Feature;

use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\RabItem;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentCategory;
use App\Domain\Equipment\Models\EquipmentOperationLog;
use App\Domain\Execution\Models\ProgressVerification;
use App\Domain\Finance\Models\ApInvoice;
use App\Domain\Finance\Models\ArBilling;
use App\Domain\Finance\Models\CostCode;
use App\Domain\Finance\Services\CostControlService;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use App\Domain\Procurement\Services\ProcurementService;
use App\Exports\CostControlExport;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class Phase8FinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $finance;
    private Proyek $proyek;
    private Material $material;
    private Supplier $supplier;
    private Warehouse $warehouse;
    private WbsItem $wbs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->finance = User::factory()->create(['is_active' => true]);
        $this->finance->roles()->attach(Role::where('code', 'finance_controller')->firstOrFail());

        $this->proyek = Proyek::create([
            'kode_proyek'    => 'PRJ-FIN-01',
            'nama'           => 'Jalan Tol Buah Batu - Gedebage',
            'nilai_kontrak'  => 500000000,
            'retensi_persen' => 5,
            'status'         => 'aktif',
        ]);

        $this->warehouse = Warehouse::where('kode', 'WH-BDG-01')->firstOrFail();
        $this->supplier = Supplier::create(['nama' => 'PT Asphalt Nusantara']);

        $kat = KategoriMaterial::create(['nama' => 'Aspal & Beton']);
        $this->material = Material::create([
            'kode_material'        => 'MAT-FIN-01',
            'nama'                 => 'Aspal Curah Drum',
            'kategori_material_id' => $kat->id,
            'satuan'               => 'drum',
            'stok'                 => 0,
            'stok_minimum'         => 5,
            'harga'                => 500000,
        ]);

        $this->wbs = WbsItem::create([
            'proyek_id'    => $this->proyek->id,
            'kode_wbs'     => '1.0',
            'nama'         => 'Pengaspalan',
            'bobot_persen' => 100,
        ]);
    }

    public function test_cost_control_prevents_double_counting_between_commitments_and_actuals(): void
    {
        // 1. Approved RAB Budget = 100,000,000 (60M material, 20M equipment, 20M subcon)
        $budget = BudgetVersion::create([
            'proyek_id'      => $this->proyek->id,
            'version_number' => 1,
            'judul'          => 'RAB Resmi',
            'status'         => BudgetVersion::STATUS_APPROVED,
            'total_anggaran' => 100000000,
            'created_by'     => $this->finance->id,
            'approved_by'    => $this->finance->id,
            'approved_at'    => now(),
        ]);

        RabItem::create([
            'budget_version_id' => $budget->id,
            'wbs_item_id'       => $this->wbs->id,
            'cost_category'     => 'material',
            'uraian'            => 'Aspal Curah',
            'satuan'            => 'drum',
            'volume'            => 120,
            'harga_satuan'      => 500000,
            'subtotal'          => 60000000,
        ]);
        RabItem::create([
            'budget_version_id' => $budget->id,
            'wbs_item_id'       => $this->wbs->id,
            'cost_category'     => 'equipment',
            'uraian'            => 'Alat Paver',
            'satuan'            => 'jam',
            'volume'            => 50,
            'harga_satuan'      => 400000,
            'subtotal'          => 20000000,
        ]);
        RabItem::create([
            'budget_version_id' => $budget->id,
            'wbs_item_id'       => $this->wbs->id,
            'cost_category'     => 'subcon',
            'uraian'            => 'Subcon Marka Jalan',
            'satuan'            => 'ls',
            'volume'            => 1,
            'harga_satuan'      => 20000000,
            'subtotal'          => 20000000,
        ]);

        // 2. Approved PO for 100 drums @ 500,000 = 50,000,000 -> Open Commitment = 50,000,000
        $po = PurchaseOrder::create([
            'no_po'        => 'PO-FIN-001',
            'proyek_id'    => $this->proyek->id,
            'supplier_id'  => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'tanggal'      => now()->toDateString(),
            'status'       => PurchaseOrder::STATUS_APPROVED,
            'subtotal'     => 50000000,
            'tax_amount'   => 0,
            'total_amount' => 50000000,
            'created_by'   => $this->finance->id,
        ]);
        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'material_id'       => $this->material->id,
            'qty_ordered'       => 100,
            'qty_received'      => 0,
            'unit_price'        => 500000,
            'subtotal'          => 50000000,
        ]);

        $costControl = app(CostControlService::class);
        $beforeGrn = $costControl->projectSummary($this->proyek);

        $this->assertEquals(100000000.00, $beforeGrn['budget_total']);
        $this->assertEquals(50000000.00, $beforeGrn['commitment_total']);
        $this->assertEquals(0.00, $beforeGrn['actual_total']);
        $this->assertEquals(50000000.00, $beforeGrn['remaining_budget']);

        // 3. Receive 60 drums via GRN + QC Pass -> Open PO Commitment drops to 40 * 500,000 = 20,000,000
        $procService = app(ProcurementService::class);
        $grn = $procService->receiveGoods($po, ['tanggal' => now()->toDateString()], [
            ['purchase_order_item_id' => $poItem->id, 'qty_received_raw' => 60],
        ], $this->finance);
        $procService->postQcInspection($grn, ['tanggal' => now()->toDateString()], [
            $grn->items->first()->id => ['qty_accepted' => 60, 'qty_rejected' => 0],
        ], $this->finance);

        // Issue 40 drums to project = 20,000,000 Actual Material Cost
        app(WarehouseLedgerService::class)->createAndPostIssue([
            'warehouse_id' => $this->warehouse->id,
            'proyek_id'    => $this->proyek->id,
            'wbs_item_id'  => $this->wbs->id,
            'tanggal'      => now()->toDateString(),
        ], [
            ['material_id' => $this->material->id, 'qty' => 40],
        ], $this->finance);

        // Create AP Invoice linked to PO (30,000,000) -> MUST NOT be double-counted on top of MaterialIssue/PO!
        $this->actingAs($this->finance)->post(route('finance.ap.store'), [
            'supplier_id'       => $this->supplier->id,
            'proyek_id'         => $this->proyek->id,
            'purchase_order_id' => $po->id,
            'tanggal'           => now()->toDateString(),
            'jatuh_tempo'       => now()->addDays(30)->toDateString(),
            'total_amount'      => 30000000,
        ])->assertRedirect(route('finance.ap.index'));

        // Create non-PO Subcon AP Invoice = 10,000,000
        $ccSubcon = CostCode::create(['kode' => 'CC-SUB-01', 'nama' => 'Subkontraktor', 'kategori' => 'subcon']);
        $this->actingAs($this->finance)->post(route('finance.ap.store'), [
            'supplier_id'  => $this->supplier->id,
            'proyek_id'    => $this->proyek->id,
            'cost_code_id' => $ccSubcon->id,
            'tanggal'      => now()->toDateString(),
            'jatuh_tempo'  => now()->addDays(14)->toDateString(),
            'total_amount' => 10000000,
        ])->assertRedirect(route('finance.ap.index'));

        // Record Equipment Operation Log (5 hours * 400,000 = 2,000,000)
        $eqCat = EquipmentCategory::create(['nama' => 'Asphalt Paver']);
        $eq = Equipment::create([
            'kode_alat'             => 'PVR-01',
            'nama'                  => 'Vogele Super 1800',
            'equipment_category_id' => $eqCat->id,
            'hourly_rate'           => 400000,
            'daily_rate'            => 3000000,
            'hour_meter_current'    => 100,
        ]);
        EquipmentOperationLog::create([
            'equipment_id'    => $eq->id,
            'proyek_id'       => $this->proyek->id,
            'tanggal'         => now()->toDateString(),
            'hm_start'        => 100,
            'hm_end'          => 105,
            'operating_hours' => 5,
            'created_by'      => $this->finance->id,
        ]);

        $afterOps = $costControl->projectSummary($this->proyek);

        // Open Commitment = 40 remaining drums * 500,000 = 20,000,000
        $this->assertEquals(20000000.00, $afterOps['commitment_total']);
        // Actual = 20M (material issue) + 2M (equipment log) + 10M (non-PO subcon AP) = 32,000,000
        $this->assertEquals(32000000.00, $afterOps['actual_total']);
        // Remaining = 100M - 20M - 32M = 48,000,000
        $this->assertEquals(48000000.00, $afterOps['remaining_budget']);
        // AP Outstanding = 30M + 10M = 40,000,000
        $this->assertEquals(40000000.00, $afterOps['ap_outstanding']);
    }

    public function test_ap_payments_ar_billings_and_cost_control_exports(): void
    {
        $inv = ApInvoice::create([
            'no_invoice'   => 'API-TEST-01',
            'supplier_id'  => $this->supplier->id,
            'proyek_id'    => $this->proyek->id,
            'tanggal'      => now()->toDateString(),
            'jatuh_tempo'  => now()->addDays(15)->toDateString(),
            'total_amount' => 10000000,
            'paid_amount'  => 0,
            'status'       => ApInvoice::STATUS_UNPAID,
        ]);

        // Overpayment rejected
        $this->actingAs($this->finance)->post(route('finance.ap.payments.store', $inv), [
            'tanggal_bayar' => now()->toDateString(),
            'amount'        => 12000000,
            'metode'        => 'transfer',
        ])->assertSessionHasErrors('amount');

        // Partial 4M + Final 6M -> status paid
        $this->actingAs($this->finance)->post(route('finance.ap.payments.store', $inv), [
            'tanggal_bayar' => now()->toDateString(),
            'amount'        => 4000000,
            'metode'        => 'transfer',
        ])->assertRedirect();
        $this->assertEquals(ApInvoice::STATUS_PARTIAL, $inv->fresh()->status);

        $this->actingAs($this->finance)->post(route('finance.ap.payments.store', $inv), [
            'tanggal_bayar' => now()->toDateString(),
            'amount'        => 6000000,
            'metode'        => 'transfer',
        ])->assertRedirect();
        $this->assertEquals(ApInvoice::STATUS_PAID, $inv->fresh()->status);

        // AR Billing requires approved progress verification if linked
        $unapprovedPv = ProgressVerification::create([
            'no_opname_progres'   => 'PRG-UNAPP-1',
            'proyek_id'           => $this->proyek->id,
            'wbs_item_id'         => $this->wbs->id,
            'periode_akhir'       => now()->toDateString(),
            'volume_periode'      => 10,
            'volume_kumulatif'    => 10,
            'persen_progres_item' => 20,
            'status'              => ProgressVerification::STATUS_SUBMITTED,
            'submitted_by'        => $this->finance->id,
        ]);

        $this->actingAs($this->finance)->post(route('finance.ar.store'), [
            'proyek_id'                => $this->proyek->id,
            'progress_verification_id' => $unapprovedPv->id,
            'client_name'              => 'Pemprov Jabar',
            'tanggal'                  => now()->toDateString(),
            'jatuh_tempo'              => now()->addDays(30)->toDateString(),
            'nilai_bruto'              => 100000000,
        ])->assertSessionHasErrors('progress_verification_id');

        $unapprovedPv->update(['status' => ProgressVerification::STATUS_APPROVED]);

        $this->actingAs($this->finance)->post(route('finance.ar.store'), [
            'proyek_id'                => $this->proyek->id,
            'progress_verification_id' => $unapprovedPv->id,
            'client_name'              => 'Pemprov Jabar',
            'tanggal'                  => now()->toDateString(),
            'jatuh_tempo'              => now()->addDays(30)->toDateString(),
            'nilai_bruto'              => 100000000,
            'tax_amount'               => 11000000,
        ])->assertRedirect();

        $billing = ArBilling::firstOrFail();
        // Auto retensi 5% = 5,000,000 -> netto = 100M - 5M + 11M = 106,000,000
        $this->assertEquals(106000000.00, (float) $billing->nilai_netto);

        $this->actingAs($this->finance)->post(route('finance.ar.receipts.store', $billing), [
            'tanggal_terima' => now()->toDateString(),
            'amount'         => 106000000,
            'metode'         => 'transfer',
        ])->assertRedirect();
        $this->assertEquals(ArBilling::STATUS_PAID, $billing->fresh()->status);

        // Cost control PDF & Excel export + Executive Dashboard
        Excel::fake();
        $this->actingAs($this->finance)
            ->get(route('finance.cost-control.export', [$this->proyek, 'format' => 'excel']))
            ->assertStatus(200);

        $this->actingAs($this->finance)
            ->get(route('finance.cost-control.export', [$this->proyek, 'format' => 'pdf']))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $dash = $this->actingAs($this->finance)->get(route('dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Ringkasan Eksekutif ICMS');
    }
}
