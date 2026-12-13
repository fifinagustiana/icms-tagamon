<?php

namespace Tests\Feature;

use App\Domain\Core\Models\Role;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsLogicAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected KategoriMaterial $kategori;
    protected Material $material;
    protected Supplier $supplier;
    protected Proyek $proyek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create([
            'email' => 'audit_test@tagamon.com',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);
        $this->user->roles()->attach(Role::where('code', Role::SUPER_ADMIN)->first());

        $this->kategori = KategoriMaterial::create([
            'nama' => 'Semen & Perekat',
            'deskripsi' => 'Kategori uji',
        ]);

        $this->material = Material::create([
            'kode_material' => 'MAT-TEST-01',
            'nama' => 'Semen Portland 50kg',
            'kategori_material_id' => $this->kategori->id,
            'satuan' => 'sak',
            'stok' => 25,
            'stok_minimum' => 10,
            'harga' => 68000,
        ]);

        $this->supplier = Supplier::create([
            'nama' => 'PT Semen Test',
            'kontak_person' => 'Budi',
            'telepon' => '0812000000',
        ]);

        $this->proyek = Proyek::create([
            'nama' => 'Proyek Jalan Bandung',
            'lokasi' => 'Bandung',
            'status' => 'aktif',
        ]);
    }

    /** 1. Test Dashboard Logic & Metrics */
    public function test_dashboard_renders_with_real_metrics(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Pusat Logistik & Material Kontraktor');
        $response->assertSee('Arus Material Mingguan');
    }

    /** 2. Test Material CRUD */
    public function test_material_index_and_creation(): void
    {
        $response = $this->actingAs($this->user)->get('/data-material');
        $response->assertStatus(200);

        $kodeTest = 'TEST-9001';
        $createResponse = $this->actingAs($this->user)->post('/data-material', [
            'kode_material'        => $kodeTest,
            'nama'                 => 'Paku Payung Seng 5cm',
            'kategori_material_id' => $this->kategori->id,
            'satuan'               => 'dus',
            'stok'                 => 10,
            'stok_minimum'         => 5,
            'harga'                => 45000,
            'deskripsi'            => 'Paku seng anti karat',
        ]);

        $createResponse->assertRedirect(route('data-material.index'));
        $this->assertDatabaseHas('materials', ['kode_material' => $kodeTest]);
    }

    /** 3. Test Material Masuk (Stock Increment Logic) */
    public function test_material_masuk_increments_stock(): void
    {
        $initialStock = $this->material->stok;
        $addQuantity  = 15;

        $response = $this->actingAs($this->user)->post('/material-masuk', [
            'material_id' => $this->material->id,
            'supplier_id' => $this->supplier->id,
            'proyek_id'   => $this->proyek->id,
            'jumlah'      => $addQuantity,
            'tanggal'     => now()->toDateString(),
            'keterangan'  => 'Uji penerimaan penambahan stok',
        ]);

        $response->assertRedirect(route('material-masuk.index'));

        $this->material->refresh();
        $this->assertEquals($initialStock + $addQuantity, $this->material->stok);
    }

    /** 4. Test Material Keluar (Stock Decrement Logic) */
    public function test_material_keluar_decrements_stock(): void
    {
        $initialStock = $this->material->stok;
        $takeQuantity = 3;

        $response = $this->actingAs($this->user)->post('/material-keluar', [
            'material_id' => $this->material->id,
            'proyek_id'   => $this->proyek->id,
            'jumlah'      => $takeQuantity,
            'tanggal'     => now()->toDateString(),
            'keterangan'  => 'Uji pengeluaran material proyek',
        ]);

        $response->assertRedirect(route('material-keluar.index'));

        $this->material->refresh();
        $this->assertEquals($initialStock - $takeQuantity, $this->material->stok);
    }

    /** 5. Test Stock Shortage Protection Logic (Validation Prevents Negative Stock) */
    public function test_material_keluar_fails_when_stock_insufficient(): void
    {
        $excessiveQuantity = $this->material->stok + 99999;

        $response = $this->actingAs($this->user)->post('/material-keluar', [
            'material_id' => $this->material->id,
            'proyek_id'   => $this->proyek->id,
            'jumlah'      => $excessiveQuantity,
            'tanggal'     => now()->toDateString(),
            'keterangan'  => 'Uji proteksi stok tidak boleh minus',
        ]);

        $response->assertSessionHasErrors('jumlah');
    }

    /** 6. Test Stok Material Page & Filter */
    public function test_stok_material_page_filters(): void
    {
        $responseAll = $this->actingAs($this->user)->get('/stok-material');
        $responseAll->assertStatus(200);

        $responseMenipis = $this->actingAs($this->user)->get('/stok-material?status=menipis');
        $responseMenipis->assertStatus(200);
    }

    /** 7. Test Proyek and Supplier Modules */
    public function test_proyek_and_supplier_pages(): void
    {
        $responseProyek = $this->actingAs($this->user)->get('/data-proyek');
        $responseProyek->assertStatus(200);

        $responseSupplier = $this->actingAs($this->user)->get('/data-supplier');
        $responseSupplier->assertStatus(200);

        $responseKategori = $this->actingAs($this->user)->get('/kategori-material');
        $responseKategori->assertStatus(200);
    }

    /** 8. Test Laporan Module */
    public function test_laporan_page(): void
    {
        $response = $this->actingAs($this->user)->get('/laporan');
        $response->assertStatus(200);
        $response->assertSee('Laporan Arus Material');
    }

    /** 9. Test Profil Page */
    public function test_profil_page(): void
    {
        $response = $this->actingAs($this->user)->get('/profil');
        $response->assertStatus(200);
    }
}
