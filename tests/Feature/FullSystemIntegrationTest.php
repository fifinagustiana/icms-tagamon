<?php

namespace Tests\Feature;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\Document;
use App\Domain\Core\Models\Role;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentAssignment;
use App\Domain\Equipment\Models\EquipmentCategory;
use App\Domain\Equipment\Models\EquipmentMaintenance;
use App\Domain\Execution\Models\DailyReport;
use App\Domain\Execution\Models\Ncr;
use App\Domain\Execution\Models\ProgressVerification;
use App\Domain\Finance\Models\ApInvoice;
use App\Domain\Finance\Models\ArBilling;
use App\Domain\Logistics\Models\StockOpname;
use App\Domain\Logistics\Models\StockReservation;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Models\WarehouseStock;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\MaterialRequest;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Models\SupplierQuotation;
use App\Domain\Project\Models\ProjectContract;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\IcmsComprehensiveDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullSystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_pages_render_without_error_when_populated_with_demo_data(): void
    {
        $this->seed(IcmsComprehensiveDemoSeeder::class);

        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $proyek = Proyek::where('kode_proyek', 'PRJ-TAS-01')->firstOrFail();
        $material = Material::firstOrFail();
        $kategori = KategoriMaterial::firstOrFail();
        $supplier = Supplier::firstOrFail();
        $role = Role::firstOrFail();
        $warehouse = Warehouse::firstOrFail();
        $opname = StockOpname::firstOrFail();
        $po = PurchaseOrder::firstOrFail();
        $grn = GoodsReceipt::firstOrFail();
        $approval = ApprovalRequest::firstOrFail();
        $document = Document::firstOrFail();
        $userSample = User::where('email', 'pm@tagamon.co.id')->firstOrFail();

        $getRoutes = [
            route('dashboard'),
            route('profil.edit'),
            route('core.users.index'),
            route('core.users.create'),
            route('core.users.edit', $userSample),
            route('core.roles.index'),
            route('core.roles.create'),
            route('core.roles.edit', $role),
            route('core.approvals.index'),
            route('core.approvals.show', $approval),
            route('core.audit-logs.index'),
            route('core.documents.index'),
            route('data-proyek.index'),
            route('data-proyek.create'),
            route('data-proyek.show', $proyek),
            route('data-proyek.edit', $proyek),
            route('data-material.index'),
            route('data-material.create'),
            route('data-material.show', $material),
            route('data-material.edit', $material),
            route('kategori-material.index'),
            route('kategori-material.create'),
            route('kategori-material.show', $kategori),
            route('kategori-material.edit', $kategori),
            route('data-supplier.index'),
            route('data-supplier.create'),
            route('data-supplier.show', $supplier),
            route('data-supplier.edit', $supplier),
            route('stok-material.index'),
            route('material-masuk.index'),
            route('material-masuk.create'),
            route('material-keluar.index'),
            route('material-keluar.create'),
            route('laporan.index'),
            route('engineering.index'),
            route('engineering.wbs-boq', $proyek),
            route('engineering.rab', $proyek),
            route('engineering.schedule', $proyek),
            route('logistics.warehouses.index'),
            route('logistics.warehouses.show', $warehouse),
            route('logistics.ledger.index'),
            route('logistics.reservations.index'),
            route('logistics.issues.index'),
            route('logistics.returns.index'),
            route('logistics.opnames.index'),
            route('logistics.opnames.show', $opname),
            route('procurement.mr.index'),
            route('procurement.po.index'),
            route('procurement.po.show', $po),
            route('procurement.grn.index'),
            route('procurement.grn.show', $grn),
            route('equipment.index'),
            route('equipment.operations.index'),
            route('execution.daily-reports.index'),
            route('execution.progress.index'),
            route('execution.hse-ncr.index'),
            route('finance.cost-control.index'),
            route('finance.ap.index'),
            route('finance.ar.index'),
        ];

        $this->actingAs($admin);

        foreach ($getRoutes as $url) {
            $resp = $this->get($url);
            $resp->assertOk();
        }

        // Verify downloadable documents & PDF/Excel exports return HTTP 200
        $this->get(route('core.documents.download', $document))->assertOk();
        $this->get(route('laporan.export', ['format' => 'pdf']))->assertOk();
        $this->get(route('laporan.export', ['format' => 'excel']))->assertOk();
        $this->get(route('finance.cost-control.export', [$proyek, 'format' => 'pdf']))->assertOk();
        $this->get(route('finance.cost-control.export', [$proyek, 'format' => 'excel']))->assertOk();
    }

    public function test_end_to_end_cross_domain_ui_buttons_and_workflow_integration(): void
    {
        $this->seed(IcmsComprehensiveDemoSeeder::class);

        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $pm = User::where('email', 'pm@tagamon.co.id')->firstOrFail();
        $finance = User::where('email', 'finance@tagamon.co.id')->firstOrFail();
        $director = User::where('email', 'director@tagamon.co.id')->firstOrFail();

        $supplier = Supplier::firstOrFail();
        $material = Material::where('kode_material', 'MAT-BET-08')->firstOrFail();
        $warehouse = Warehouse::where('kode', 'WH-BDG-01')->firstOrFail();

        $this->actingAs($admin);

        // 1. Domain 2: Create Project + Contract + Activate + Milestone
        $this->post(route('data-proyek.store'), [
            'kode_proyek' => 'PRJ-E2E-99',
            'nama' => 'Proyek Jembatan E2E Terpadu',
            'lokasi' => 'Bandung Selatan',
            'klien' => 'Pemprov Jabar',
            'jenis_pekerjaan' => 'bridge',
            'nilai_kontrak' => 5000000000,
            'retensi_persen' => 5,
            'project_manager_id' => $pm->id,
            'tanggal_mulai' => now()->subDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(120)->toDateString(),
            'status' => 'aktif',
        ])->assertRedirect();

        $proyek = Proyek::where('kode_proyek', 'PRJ-E2E-99')->firstOrFail();

        // Assign admin/team & create + activate contract
        $this->post(route('projects.contracts.store', $proyek), [
            'no_kontrak' => 'KTR-E2E-99',
            'judul' => 'Kontrak E2E Bridge',
            'pihak_klien' => 'Pemprov Jabar',
            'nilai_kontrak' => 5000000000,
            'tanggal_kontrak' => now()->subDays(10)->toDateString(),
            'tanggal_mulai' => now()->subDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(120)->toDateString(),
        ])->assertRedirect();

        $contract = ProjectContract::where('no_kontrak', 'KTR-E2E-99')->firstOrFail();
        $this->post(route('projects.contracts.activate', $contract))->assertRedirect();
        $this->assertEquals(ProjectContract::STATUS_ACTIVE, $contract->fresh()->status);

        $this->post(route('projects.milestones.store', $proyek), [
            'judul' => 'Abutment Jembatan Selesai',
            'target_tanggal' => now()->addDays(30)->toDateString(),
            'bobot_persen' => 50,
            'status' => 'in_progress',
        ])->assertRedirect();

        // 2. Domain 3: WBS + BOQ + RAB Version + Items + Submit + Approve + Gantt Task
        $this->post(route('engineering.wbs.store', $proyek), [
            'kode_wbs' => '1.1',
            'nama' => 'Pekerjaan Pondasi Abutment',
            'bobot_persen' => 100,
            'urutan' => 1,
        ])->assertRedirect();
        $wbs = WbsItem::where('proyek_id', $proyek->id)->firstOrFail();

        $this->post(route('engineering.boq.store', $proyek), [
            'wbs_item_id' => $wbs->id,
            'material_id' => $material->id,
            'kode_item' => 'BOQ-E2E-01',
            'uraian' => 'Cor Beton Abutment K-350',
            'satuan' => 'm3',
            'volume_kontrak' => 100,
            'harga_satuan' => 1200000,
        ])->assertRedirect();
        $boq = BoqItem::where('kode_item', 'BOQ-E2E-01')->firstOrFail();

        $this->post(route('engineering.rab.versions.store', $proyek), [
            'judul' => 'RAB Baseline E2E',
            'catatan' => 'Testing end to end',
        ])->assertRedirect();
        $rabVersion = BudgetVersion::where('proyek_id', $proyek->id)->firstOrFail();

        $this->post(route('engineering.rab.items.store', $rabVersion), [
            'wbs_item_id' => $wbs->id,
            'boq_item_id' => $boq->id,
            'cost_category' => 'material',
            'uraian' => 'Beton K-350 RAB',
            'satuan' => 'm3',
            'volume' => 100,
            'harga_satuan' => 1050000,
        ])->assertRedirect();

        $this->post(route('engineering.rab.versions.submit', $rabVersion))->assertRedirect();
        $rabApproval = ApprovalRequest::where('approvable_type', $rabVersion->getMorphClass())
            ->where('approvable_id', $rabVersion->id)
            ->firstOrFail();
        $this->actingAs($finance)->post(route('core.approvals.act', $rabApproval), ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($director)->post(route('core.approvals.act', $rabApproval->fresh()), ['decision' => 'approved'])->assertRedirect();
        $this->assertEquals(BudgetVersion::STATUS_APPROVED, $rabVersion->fresh()->status);

        $this->actingAs($admin)->post(route('engineering.tasks.store', $proyek), [
            'wbs_item_id' => $wbs->id,
            'nama' => 'Pengecoran Abutment',
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(20)->toDateString(),
            'bobot_rencana' => 100,
        ])->assertRedirect();

        // 3. Domain 4: MR -> Submit -> Approve -> PR -> Quotation -> Select -> PO -> Submit -> Approve -> Partial GRN -> QC
        $this->post(route('procurement.mr.store'), [
            'proyek_id' => $proyek->id,
            'warehouse_id' => $warehouse->id,
            'wbs_item_id' => $wbs->id,
            'material_id' => $material->id,
            'qty_requested' => 40,
            'needed_date' => now()->addDays(5)->toDateString(),
        ])->assertRedirect();
        $mr = MaterialRequest::where('proyek_id', $proyek->id)->firstOrFail();

        $this->post(route('procurement.mr.submit', $mr))->assertRedirect();
        $mrApproval = ApprovalRequest::where('approvable_type', $mr->getMorphClass())
            ->where('approvable_id', $mr->id)
            ->firstOrFail();
        $this->actingAs($pm)->post(route('core.approvals.act', $mrApproval), ['decision' => 'approved'])->assertRedirect();

        $this->actingAs($admin)->post(route('procurement.mr.convert-pr', $mr))->assertRedirect();
        $prDoc = PurchaseRequisition::where('material_request_id', $mr->id)->firstOrFail();

        $this->post(route('procurement.quotations.store', $prDoc), [
            'supplier_id' => $supplier->id,
            'tanggal' => now()->toDateString(),
            'material_id' => $material->id,
            'qty' => 40,
            'unit_price' => 1000000,
        ])->assertRedirect();
        $quotation = SupplierQuotation::where('purchase_requisition_id', $prDoc->id)->firstOrFail();

        $this->post(route('procurement.quotations.select', $quotation))->assertRedirect();
        $this->post(route('procurement.po.from-quotation', $quotation), [
            'warehouse_id' => $warehouse->id,
            'tanggal' => now()->toDateString(),
            'tax_percent' => 11,
        ])->assertRedirect();
        $po = PurchaseOrder::where('supplier_quotation_id', $quotation->id)->firstOrFail();

        $this->post(route('procurement.po.submit', $po))->assertRedirect();
        $poApproval = ApprovalRequest::where('approvable_type', $po->getMorphClass())
            ->where('approvable_id', $po->id)
            ->firstOrFail();
        $this->actingAs($pm)->post(route('core.approvals.act', $poApproval), ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($finance)->post(route('core.approvals.act', $poApproval->fresh()), ['decision' => 'approved'])->assertRedirect();

        // Since PO is < 50M (44.4M), step 3 (min_amount 50M) auto-completes or requires director; check and approve if still pending
        if ($poApproval->fresh()->status === ApprovalRequest::STATUS_PENDING) {
            $this->actingAs($director)->post(route('core.approvals.act', $poApproval->fresh()), ['decision' => 'approved'])->assertRedirect();
        }
        $this->assertEquals(PurchaseOrder::STATUS_APPROVED, $po->fresh()->status);

        $poItem = $po->items()->firstOrFail();
        $this->actingAs($admin)->post(route('procurement.grn.store', $po), [
            'tanggal' => now()->toDateString(),
            'surat_jalan_no' => 'SJ-E2E-001',
            'items' => [
                ['purchase_order_item_id' => $poItem->id, 'qty_received_raw' => 25],
            ],
        ])->assertRedirect();
        $grn = GoodsReceipt::where('purchase_order_id', $po->id)->firstOrFail();
        $grnItem = $grn->items()->firstOrFail();

        $this->post(route('procurement.grn.qc', $grn), [
            'tanggal' => now()->toDateString(),
            'results' => [
                $grnItem->id => [
                    'qty_accepted' => 20,
                    'qty_rejected' => 5,
                    'finding_notes' => '5 m3 ditolak masuk karantina',
                ],
            ],
        ])->assertRedirect();
        $this->assertEquals(PurchaseOrder::STATUS_PARTIAL_RECEIVED, $po->fresh()->status);

        // 4. Domain 5: Stock Reservation -> Material Issue -> Material Return -> Stock Opname
        $this->post(route('logistics.reservations.store'), [
            'warehouse_id' => $warehouse->id,
            'material_id' => $material->id,
            'proyek_id' => $proyek->id,
            'wbs_item_id' => $wbs->id,
            'qty_reserved' => 10,
        ])->assertRedirect();
        $reservation = StockReservation::where('proyek_id', $proyek->id)->firstOrFail();

        $this->post(route('logistics.issues.store'), [
            'warehouse_id' => $warehouse->id,
            'proyek_id' => $proyek->id,
            'wbs_item_id' => $wbs->id,
            'tanggal' => now()->toDateString(),
            'issued_to' => 'Mandor Uji E2E',
            'material_id' => $material->id,
            'stock_reservation_id' => $reservation->id,
            'qty' => 8,
        ])->assertRedirect();

        $this->post(route('logistics.returns.store'), [
            'warehouse_id' => $warehouse->id,
            'proyek_id' => $proyek->id,
            'tanggal' => now()->toDateString(),
            'returned_by' => 'Tim E2E',
            'material_id' => $material->id,
            'qty' => 1,
            'condition_status' => 'good',
        ])->assertRedirect();

        $stockRow = WarehouseStock::where('warehouse_id', $warehouse->id)
            ->where('material_id', $material->id)
            ->firstOrFail();
        $this->post(route('logistics.opnames.store'), [
            'warehouse_id' => $warehouse->id,
            'tanggal' => now()->toDateString(),
            'material_id' => $material->id,
            'physical_qty' => (float) $stockRow->qty_on_hand,
        ])->assertRedirect();
        $opname = StockOpname::where('warehouse_id', $warehouse->id)->latest('id')->firstOrFail();
        $this->post(route('logistics.opnames.post', $opname))->assertRedirect();
        $this->assertEquals(StockOpname::STATUS_POSTED, $opname->fresh()->status);

        // 5. Domain 6: Create Equipment -> Assignment -> Operation Log -> Maintenance -> Complete
        $eqCat = EquipmentCategory::firstOrFail();
        $this->post(route('equipment.store'), [
            'kode_alat' => 'ALT-E2E-99',
            'nama' => 'Excavator Uji E2E',
            'equipment_category_id' => $eqCat->id,
            'ownership_type' => 'owned',
            'hourly_rate' => 350000,
            'daily_rate' => 2800000,
            'hour_meter_current' => 100.00,
        ])->assertRedirect();
        $freeEquipment = Equipment::where('kode_alat', 'ALT-E2E-99')->firstOrFail();

        $this->post(route('equipment.assignments.store'), [
            'equipment_id' => $freeEquipment->id,
            'proyek_id' => $proyek->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
            'operator_name' => 'Operator E2E',
        ])->assertRedirect();
        $assignment = EquipmentAssignment::where('proyek_id', $proyek->id)->firstOrFail();

        $hmNow = (float) $freeEquipment->fresh()->hour_meter_current;
        $this->post(route('equipment.logs.store'), [
            'equipment_id' => $freeEquipment->id,
            'assignment_id' => $assignment->id,
            'proyek_id' => $proyek->id,
            'tanggal' => now()->toDateString(),
            'hm_start' => $hmNow,
            'hm_end' => $hmNow + 5,
            'idle_hours' => 1,
            'fuel_used_liter' => 60,
        ])->assertRedirect();

        $this->post(route('equipment.maintenances.store'), [
            'equipment_id' => $freeEquipment->id,
            'tipe' => 'preventive',
            'tanggal_mulai' => now()->toDateString(),
            'biaya' => 1500000,
            'deskripsi' => 'Servis E2E',
        ])->assertRedirect();
        $maint = EquipmentMaintenance::where('equipment_id', $freeEquipment->id)->latest('id')->firstOrFail();
        $this->post(route('equipment.maintenances.complete', $maint))->assertRedirect();

        // 6. Domain 7: Daily Report -> Submit -> Verify -> Progress Verification -> Approve -> HSE & NCR
        $this->post(route('execution.daily-reports.store'), [
            'proyek_id' => $proyek->id,
            'tanggal' => now()->toDateString(),
            'cuaca' => 'cerah',
            'tenaga_kerja_count' => 25,
            'ringkasan_pekerjaan' => 'Cor Abutment E2E 20 m3',
            'wbs_item_id' => $wbs->id,
            'uraian_aktivitas' => 'Cor Abutment',
            'volume_harian' => 20,
            'satuan' => 'm3',
        ])->assertRedirect();
        $report = DailyReport::where('proyek_id', $proyek->id)->firstOrFail();
        $this->post(route('execution.daily-reports.submit', $report))->assertRedirect();
        $this->post(route('execution.daily-reports.verify', $report), ['decision' => 'verified'])->assertRedirect();

        $this->post(route('execution.progress.store'), [
            'proyek_id' => $proyek->id,
            'wbs_item_id' => $wbs->id,
            'boq_item_id' => $boq->id,
            'daily_report_id' => $report->id,
            'periode_akhir' => now()->toDateString(),
            'volume_periode' => 20,
        ])->assertRedirect();
        $pv = ProgressVerification::where('proyek_id', $proyek->id)->firstOrFail();
        $this->post(route('execution.progress.approve', $pv), ['decision' => 'approved'])->assertRedirect();
        $this->assertEquals(20.0, $proyek->fresh()->officialPhysicalProgress());

        $this->post(route('execution.hse.store'), [
            'proyek_id' => $proyek->id,
            'tanggal' => now()->toDateString(),
            'lokasi_area' => 'Abutment Utama',
            'status' => 'safe',
            'ringkasan' => 'Kondisi K3 aman',
        ])->assertRedirect();

        $this->post(route('execution.ncr.store'), [
            'proyek_id' => $proyek->id,
            'judul' => 'NCR Test E2E',
            'severity' => 'minor',
            'temuan' => 'Kerapihan bekisting',
        ])->assertRedirect();
        $ncr = Ncr::where('proyek_id', $proyek->id)->firstOrFail();
        $this->patch(route('execution.ncr.status', $ncr), [
            'status' => 'verified',
            'tindakan_korektif' => 'Sudah dirapikan',
        ])->assertRedirect();
        $this->assertEquals(Ncr::STATUS_VERIFIED, $ncr->fresh()->status);

        // 7. Domain 8: AP Invoice + Payment, AR Billing + Receipt, Cost Control & Dashboard
        $this->post(route('finance.ap.store'), [
            'supplier_id' => $supplier->id,
            'proyek_id' => $proyek->id,
            'purchase_order_id' => $po->id,
            'tanggal' => now()->toDateString(),
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
            'total_amount' => 22200000,
        ])->assertRedirect();
        $apInv = ApInvoice::where('proyek_id', $proyek->id)->firstOrFail();

        $this->post(route('finance.ap.payments.store', $apInv), [
            'tanggal_bayar' => now()->toDateString(),
            'amount' => 22200000,
            'metode' => 'transfer',
            'referensi_bank' => 'E2E-PAY-01',
        ])->assertRedirect();
        $this->assertEquals(ApInvoice::STATUS_PAID, $apInv->fresh()->status);

        $this->post(route('finance.ar.store'), [
            'proyek_id' => $proyek->id,
            'progress_verification_id' => $pv->id,
            'client_name' => $proyek->klien,
            'tanggal' => now()->toDateString(),
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
            'nilai_bruto' => 100000000,
            'tax_amount' => 11000000,
        ])->assertRedirect();
        $arBill = ArBilling::where('proyek_id', $proyek->id)->firstOrFail();

        $this->post(route('finance.ar.receipts.store', $arBill), [
            'tanggal_terima' => now()->toDateString(),
            'amount' => (float) $arBill->nilai_netto,
            'metode' => 'transfer',
            'referensi_bank' => 'E2E-RCV-01',
        ])->assertRedirect();
        $this->assertEquals(ArBilling::STATUS_PAID, $arBill->fresh()->status);

        // Verify Cost Control & Dashboard integrate all figures without error
        $this->get(route('finance.cost-control.index', ['proyek_id' => $proyek->id]))
            ->assertOk()
            ->assertSee($proyek->nama);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($proyek->nama);
    }
}
