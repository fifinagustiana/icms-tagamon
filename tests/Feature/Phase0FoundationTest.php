<?php

namespace Tests\Feature;

use App\Domain\Core\Models\Role;
use App\Exports\LaporanMaterialExport;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\MaterialKeluar;
use App\Models\MaterialMasuk;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class Phase0FoundationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Material $materialA;
    private Material $materialB;
    private Supplier $supplier;
    private Proyek $proyek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->user->roles()->attach(Role::where('code', Role::SUPER_ADMIN)->first());

        $kategori = KategoriMaterial::create(['nama' => 'Besi & Baja']);

        $this->materialA = Material::create([
            'kode_material' => 'MAT-A',
            'nama' => 'Besi Ulir D16',
            'kategori_material_id' => $kategori->id,
            'satuan' => 'batang',
            'stok' => 50,
            'stok_minimum' => 10,
            'harga' => 175000,
        ]);

        $this->materialB = Material::create([
            'kode_material' => 'MAT-B',
            'nama' => 'Besi Polos D10',
            'kategori_material_id' => $kategori->id,
            'satuan' => 'batang',
            'stok' => 40,
            'stok_minimum' => 10,
            'harga' => 85000,
        ]);

        $this->supplier = Supplier::create(['nama' => 'PT Krakatau Steel']);
        $this->proyek = Proyek::create(['nama' => 'Proyek Jembatan', 'status' => 'aktif']);
    }

    public function test_posted_material_masuk_cannot_be_edited_or_deleted(): void
    {
        $inbound = MaterialMasuk::create([
            'no_referensi' => 'IN-20261210-ABCD',
            'material_id' => $this->materialA->id,
            'supplier_id' => $this->supplier->id,
            'proyek_id' => $this->proyek->id,
            'jumlah' => 20,
            'tanggal' => now()->toDateString(),
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)->get(route('material-masuk.edit', $inbound))->assertForbidden();

        $this->actingAs($this->user)->put(route('material-masuk.update', $inbound), [
            'material_id' => $this->materialA->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 999,
            'tanggal' => now()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($this->user)->delete(route('material-masuk.destroy', $inbound))->assertForbidden();

        $this->assertDatabaseHas('material_masuks', ['id' => $inbound->id, 'jumlah' => 20]);
        $this->assertEquals(50, $this->materialA->fresh()->stok);
    }

    public function test_posted_material_keluar_cannot_be_edited_or_deleted(): void
    {
        $outbound = MaterialKeluar::create([
            'no_referensi' => 'OUT-20261210-WXYZ',
            'material_id' => $this->materialA->id,
            'proyek_id' => $this->proyek->id,
            'jumlah' => 10,
            'tanggal' => now()->toDateString(),
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)->get(route('material-keluar.edit', $outbound))->assertForbidden();

        $this->actingAs($this->user)->put(route('material-keluar.update', $outbound), [
            'material_id' => $this->materialA->id,
            'proyek_id' => $this->proyek->id,
            'jumlah' => 5,
            'tanggal' => now()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($this->user)->delete(route('material-keluar.destroy', $outbound))->assertForbidden();

        $this->assertDatabaseHas('material_keluars', ['id' => $outbound->id, 'jumlah' => 10]);
        $this->assertEquals(50, $this->materialA->fresh()->stok);
    }

    public function test_laporan_export_respects_material_id_filter(): void
    {
        MaterialMasuk::create([
            'no_referensi' => 'IN-20261210-0001',
            'material_id' => $this->materialA->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 10,
            'tanggal' => now()->toDateString(),
            'user_id' => $this->user->id,
        ]);

        MaterialMasuk::create([
            'no_referensi' => 'IN-20261210-0002',
            'material_id' => $this->materialB->id,
            'supplier_id' => $this->supplier->id,
            'jumlah' => 15,
            'tanggal' => now()->toDateString(),
            'user_id' => $this->user->id,
        ]);

        Excel::fake();

        $response = $this->actingAs($this->user)->get(route('laporan.export', [
            'format' => 'excel',
            'tanggal_dari' => now()->toDateString(),
            'tanggal_sampai' => now()->toDateString(),
            'material_id' => $this->materialA->id,
        ]));

        $response->assertStatus(200);

        Excel::assertDownloaded('laporan-material-' . now()->toDateString() . '_sampai_' . now()->toDateString() . '.xlsx', function (LaporanMaterialExport $export) {
            $rows = $export->collection();

            return $rows->count() === 1 && $rows->first()['referensi'] === 'IN-20261210-0001';
        });
    }

    public function test_laporan_pdf_export_succeeds_with_material_filter(): void
    {
        MaterialKeluar::create([
            'no_referensi' => 'OUT-20261210-0001',
            'material_id' => $this->materialA->id,
            'proyek_id' => $this->proyek->id,
            'jumlah' => 5,
            'tanggal' => now()->toDateString(),
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('laporan.export', [
            'format' => 'pdf',
            'tanggal_dari' => now()->toDateString(),
            'tanggal_sampai' => now()->toDateString(),
            'material_id' => $this->materialA->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }
}
