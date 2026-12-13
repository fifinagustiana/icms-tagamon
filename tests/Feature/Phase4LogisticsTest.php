<?php

namespace Tests\Feature;

use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Logistics\Models\InventoryLedger;
use App\Domain\Logistics\Models\StockOpname;
use App\Domain\Logistics\Models\StockReservation;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Models\WarehouseStock;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\MaterialKeluar;
use App\Models\MaterialMasuk;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4LogisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $warehouseAdmin;
    private Proyek $proyek;
    private Supplier $supplier;
    private Material $material;
    private Warehouse $centralWh;
    private Warehouse $siteWh;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->proyek = Proyek::create([
            'kode_proyek' => 'PRJ-LOG-01',
            'nama'        => 'Proyek Jalan Lingkar Bandung',
            'status'      => 'aktif',
        ]);

        $this->warehouseAdmin = User::factory()->create(['is_active' => true]);
        $this->warehouseAdmin->roles()->attach(Role::where('code', 'warehouse_admin')->firstOrFail());
        app(AccessControlService::class)->assignUserToProject($this->warehouseAdmin, $this->proyek, 'Warehouse Admin');

        $this->supplier = Supplier::create(['nama' => 'PT Semen Jawa']);
        $kat = KategoriMaterial::create(['nama' => 'Semen']);

        $this->material = Material::create([
            'kode_material'        => 'MAT-LOG-01',
            'nama'                 => 'Semen PCC 50kg',
            'kategori_material_id' => $kat->id,
            'satuan'               => 'sak',
            'stok'                 => 0,
            'stok_minimum'         => 10,
            'harga'                => 70000,
        ]);

        $this->centralWh = Warehouse::where('kode', 'WH-BDG-01')->firstOrFail();
        $this->siteWh = Warehouse::create([
            'kode'      => 'WH-SITE-01',
            'nama'      => 'Gudang Site Lingkar',
            'tipe'      => 'site',
            'proyek_id' => $this->proyek->id,
            'is_active' => true,
        ]);
    }

    public function test_multi_warehouse_stock_isolation_and_decimal_quantities(): void
    {
        // Inbound 12.5 to site warehouse
        $this->actingAs($this->warehouseAdmin)->post(route('material-masuk.store'), [
            'material_id'  => $this->material->id,
            'supplier_id'  => $this->supplier->id,
            'proyek_id'    => $this->proyek->id,
            'warehouse_id' => $this->siteWh->id,
            'jumlah'       => 12.5,
            'tanggal'      => now()->toDateString(),
        ])->assertRedirect(route('material-masuk.index'));

        // Outbound from central warehouse must fail because stock is only in siteWh
        $this->actingAs($this->warehouseAdmin)->post(route('material-keluar.store'), [
            'material_id'  => $this->material->id,
            'proyek_id'    => $this->proyek->id,
            'warehouse_id' => $this->centralWh->id,
            'jumlah'       => 5,
            'tanggal'      => now()->toDateString(),
        ])->assertSessionHasErrors('jumlah');

        // Outbound 4.25 from siteWh succeeds -> leaves 8.25
        $this->actingAs($this->warehouseAdmin)->post(route('material-keluar.store'), [
            'material_id'  => $this->material->id,
            'proyek_id'    => $this->proyek->id,
            'warehouse_id' => $this->siteWh->id,
            'jumlah'       => 4.25,
            'tanggal'      => now()->toDateString(),
        ])->assertRedirect(route('material-keluar.index'));

        $siteStock = WarehouseStock::where('warehouse_id', $this->siteWh->id)
            ->where('material_id', $this->material->id)
            ->firstOrFail();

        $this->assertEquals(8.25, $siteStock->qty_on_hand);
        $this->assertEquals(8.25, $this->material->fresh()->stok);
    }

    public function test_stock_reservation_separates_reserved_from_available_inventory(): void
    {
        $this->actingAs($this->warehouseAdmin)->post(route('material-masuk.store'), [
            'material_id'  => $this->material->id,
            'supplier_id'  => $this->supplier->id,
            'warehouse_id' => $this->centralWh->id,
            'jumlah'       => 50,
            'tanggal'      => now()->toDateString(),
        ]);

        // Reserve 30 -> on_hand=50, reserved=30, available=20
        $this->actingAs($this->warehouseAdmin)->post(route('logistics.reservations.store'), [
            'warehouse_id' => $this->centralWh->id,
            'material_id'  => $this->material->id,
            'proyek_id'    => $this->proyek->id,
            'qty_reserved' => 30,
        ])->assertRedirect(route('logistics.reservations.index'));

        $stock = WarehouseStock::where('warehouse_id', $this->centralWh->id)
            ->where('material_id', $this->material->id)
            ->firstOrFail();

        $this->assertEquals(50, $stock->qty_on_hand);
        $this->assertEquals(30, $stock->qty_reserved);
        $this->assertEquals(20, $stock->availableQty());
        $this->assertEquals(20, $this->material->fresh()->stok);

        // Free outbound of 25 must fail (only 20 available!)
        $this->actingAs($this->warehouseAdmin)->post(route('material-keluar.store'), [
            'material_id'  => $this->material->id,
            'proyek_id'    => $this->proyek->id,
            'warehouse_id' => $this->centralWh->id,
            'jumlah'       => 25,
            'tanggal'      => now()->toDateString(),
        ])->assertSessionHasErrors('jumlah');

        // Issue 15 against the reservation succeeds -> on_hand=35, reserved=15, available=20
        $reservation = StockReservation::firstOrFail();
        $this->actingAs($this->warehouseAdmin)->post(route('logistics.issues.store'), [
            'warehouse_id'         => $this->centralWh->id,
            'proyek_id'            => $this->proyek->id,
            'material_id'          => $this->material->id,
            'stock_reservation_id' => $reservation->id,
            'qty'                  => 15,
            'tanggal'              => now()->toDateString(),
        ])->assertRedirect(route('logistics.issues.index'));

        $stock->refresh();
        $this->assertEquals(35, $stock->qty_on_hand);
        $this->assertEquals(15, $stock->qty_reserved);
        $this->assertEquals(20, $stock->availableQty());
        $this->assertEquals(StockReservation::STATUS_PARTIAL, $reservation->fresh()->status);
    }

    public function test_historical_price_snapshot_remains_unchanged_when_master_price_changes(): void
    {
        $this->actingAs($this->warehouseAdmin)->post(route('material-masuk.store'), [
            'material_id'  => $this->material->id,
            'supplier_id'  => $this->supplier->id,
            'warehouse_id' => $this->centralWh->id,
            'jumlah'       => 10,
            'tanggal'      => now()->toDateString(),
        ]);

        // Master price increases from 70,000 to 95,000
        $this->material->update(['harga' => 95000]);

        $inbound = MaterialMasuk::firstOrFail();
        $ledger = InventoryLedger::where('reference_type', MaterialMasuk::class)
            ->where('reference_id', $inbound->id)
            ->firstOrFail();

        $this->assertEquals(70000.00, (float) $inbound->unit_price);
        $this->assertEquals(700000.00, (float) $inbound->total_price);
        $this->assertEquals(70000.00, (float) $ledger->unit_cost);
    }

    public function test_transaction_reversal_return_quarantine_and_stock_opname(): void
    {
        // Inbound 40
        $this->actingAs($this->warehouseAdmin)->post(route('material-masuk.store'), [
            'material_id'  => $this->material->id,
            'supplier_id'  => $this->supplier->id,
            'warehouse_id' => $this->centralWh->id,
            'jumlah'       => 40,
            'tanggal'      => now()->toDateString(),
        ]);

        // Outbound 15 -> remaining 25
        $this->actingAs($this->warehouseAdmin)->post(route('material-keluar.store'), [
            'material_id'  => $this->material->id,
            'proyek_id'    => $this->proyek->id,
            'warehouse_id' => $this->centralWh->id,
            'jumlah'       => 15,
            'tanggal'      => now()->toDateString(),
        ]);

        $outbound = MaterialKeluar::firstOrFail();

        // Reverse outbound 15 -> restores to 40
        $this->actingAs($this->warehouseAdmin)->post(route('material-keluar.reverse', $outbound), [
            'reason' => 'Salah input tujuan proyek',
        ])->assertRedirect(route('material-keluar.show', $outbound));

        $this->assertEquals(MaterialKeluar::STATUS_REVERSED, $outbound->fresh()->status);
        $this->assertEquals(40, $this->material->fresh()->stok);

        // Return 5 damaged -> enters quarantine, NOT usable stock
        $this->actingAs($this->warehouseAdmin)->post(route('logistics.returns.store'), [
            'warehouse_id'     => $this->centralWh->id,
            'proyek_id'        => $this->proyek->id,
            'material_id'      => $this->material->id,
            'qty'              => 5,
            'condition_status' => 'damaged',
            'tanggal'          => now()->toDateString(),
        ])->assertRedirect(route('logistics.returns.index'));

        $stock = WarehouseStock::where('warehouse_id', $this->centralWh->id)
            ->where('material_id', $this->material->id)
            ->firstOrFail();

        $this->assertEquals(40, $stock->qty_on_hand);
        $this->assertEquals(5, $stock->qty_quarantine);
        $this->assertEquals(40, $this->material->fresh()->stok);

        // Stock Opname: physical count 38 -> variance -2 -> posts adjustment
        $this->actingAs($this->warehouseAdmin)->post(route('logistics.opnames.store'), [
            'warehouse_id' => $this->centralWh->id,
            'tanggal'      => now()->toDateString(),
            'material_id'  => $this->material->id,
            'physical_qty' => 38,
            'notes'        => 'Selisih susut karung',
        ])->assertRedirect();

        $opname = StockOpname::firstOrFail();
        $this->actingAs($this->warehouseAdmin)->post(route('logistics.opnames.post', $opname))->assertRedirect();

        $this->assertEquals(StockOpname::STATUS_POSTED, $opname->fresh()->status);
        $this->assertEquals(38, $stock->fresh()->qty_on_hand);
        $this->assertEquals(38, $this->material->fresh()->stok);
        $this->assertTrue(InventoryLedger::where('trx_type', 'opname_adj')->where('qty_out', 2)->exists());
    }
}
