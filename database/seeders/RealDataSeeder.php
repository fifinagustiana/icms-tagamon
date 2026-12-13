<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KategoriMaterial;
use App\Models\Supplier;
use App\Models\Proyek;
use App\Models\Material;
use App\Models\MaterialMasuk;
use App\Models\MaterialKeluar;
use App\Models\User;

class RealDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kategori Material Konstruksi
        $katSemen = KategoriMaterial::firstOrCreate(['nama' => 'Semen & Perekat'], ['deskripsi' => 'Material semen, acian, dan mortar']);
        $katBesi  = KategoriMaterial::firstOrCreate(['nama' => 'Besi & Baja'], ['deskripsi' => 'Besi beton, wiremesh, dan profil baja']);
        $katBatu  = KategoriMaterial::firstOrCreate(['nama' => 'Batu & Pasir'], ['deskripsi' => 'Agregat kasar, pasir pasang, split']);
        $katKayu  = KategoriMaterial::firstOrCreate(['nama' => 'Kayu & Bekisting'], ['deskripsi' => 'Kayu kaso, multiplek bekisting']);
        $katCat   = KategoriMaterial::firstOrCreate(['nama' => 'Finishing & Cat'], ['deskripsi' => 'Cat dinding eksterior dan interior']);

        // 2. Supplier Vendor Lapangan
        $sup1 = Supplier::firstOrCreate(['nama' => 'PT Semen Gresik Distribusi'], [
            'kontak_person' => 'Bpk. Hendra Pratama',
            'telepon'       => '0812-3456-7890',
            'email'         => 'hendra@semengresik.co.id',
            'alamat'        => 'Kawasan Industri Gresik, Jawa Timur'
        ]);
        $sup2 = Supplier::firstOrCreate(['nama' => 'PT Krakatau Steel Trading'], [
            'kontak_person' => 'Ibu Maya Lestari',
            'telepon'       => '0821-9876-5432',
            'email'         => 'sales@krakatausteel.com',
            'alamat'        => 'Cilegon, Banten'
        ]);
        $sup3 = Supplier::firstOrCreate(['nama' => 'CV Sumber Pasir Berkah'], [
            'kontak_person' => 'H. Rahmat Hidayat',
            'telepon'       => '0813-1122-3344',
            'email'         => 'pasirberkah@gmail.com',
            'alamat'        => 'Kec. Pasirian, Lumajang, Jawa Timur'
        ]);
        $sup4 = Supplier::firstOrCreate(['nama' => 'PT Caturkarsa Mega Pratama'], [
            'kontak_person' => 'Dedi Setiawan',
            'telepon'       => '0819-5566-7788',
            'email'         => 'order@caturkarsa.com',
            'alamat'        => 'Margomulyo Permai Blok B, Surabaya'
        ]);
        $sup5 = Supplier::firstOrCreate(['nama' => 'Dulux Paint Centre'], [
            'kontak_person' => 'Toko Cat Sentosa',
            'telepon'       => '0856-4433-2211',
            'email'         => 'sentosa.paint@yahoo.com',
            'alamat'        => 'Jl. Pahlawan No. 45, Surabaya'
        ]);

        // 3. Data Proyek Lapangan
        $proy1 = Proyek::firstOrCreate(['nama' => 'Pembangunan Gedung Kantor PT TAS Tower'], [
            'lokasi' => 'Jl. HR Muhammad, Surabaya',
            'status' => 'aktif',
            'tanggal_mulai' => now()->subMonths(2)->format('Y-m-d'),
            'tanggal_selesai' => now()->addMonths(6)->format('Y-m-d')
        ]);
        $proy2 = Proyek::firstOrCreate(['nama' => 'Proyek Perumahan Graha Asri Blok C'], [
            'lokasi' => 'Sidoarjo, Jawa Timur',
            'status' => 'aktif',
            'tanggal_mulai' => now()->subMonth()->format('Y-m-d'),
            'tanggal_selesai' => now()->addMonths(4)->format('Y-m-d')
        ]);
        $proy3 = Proyek::firstOrCreate(['nama' => 'Renovasi Jembatan Akses Tol Legundi'], [
            'lokasi' => 'Krian - Legundi',
            'status' => 'aktif',
            'tanggal_mulai' => now()->subWeeks(3)->format('Y-m-d'),
            'tanggal_selesai' => now()->addMonths(2)->format('Y-m-d')
        ]);

        // 4. Lima Data Real Material
        $m1 = Material::updateOrCreate(['kode_material' => 'MAT-SMN-01'], [
            'nama' => 'Semen Tiga Roda 50kg',
            'kategori_material_id' => $katSemen->id,
            'satuan' => 'sak',
            'stok' => 15,
            'stok_minimum' => 50, // Peringatan Stok Menipis (Stok 15 < Min 50)
            'harga' => 68000,
            'deskripsi' => 'Semen Portland Komposit (PCC) untuk cor dan plesteran'
        ]);

        $m2 = Material::updateOrCreate(['kode_material' => 'MAT-BSI-02'], [
            'nama' => 'Besi Beton Ulir D16 SNI',
            'kategori_material_id' => $katBesi->id,
            'satuan' => 'batang',
            'stok' => 8,
            'stok_minimum' => 30, // Peringatan Stok Menipis (Stok 8 < Min 30)
            'harga' => 175000,
            'deskripsi' => 'Besi tulangan ulir diameter 16mm panjang 12m SNI'
        ]);

        $m3 = Material::updateOrCreate(['kode_material' => 'MAT-PSR-03'], [
            'nama' => 'Pasir Cor Lumajang',
            'kategori_material_id' => $katBatu->id,
            'satuan' => 'm3',
            'stok' => 120,
            'stok_minimum' => 25, // Stok Aman
            'harga' => 320000,
            'deskripsi' => 'Pasir hitam kualitas super bebas lumpur untuk mutu beton K-300'
        ]);

        $m4 = Material::updateOrCreate(['kode_material' => 'MAT-SPL-04'], [
            'nama' => 'Batu Split 2/3 Cor',
            'kategori_material_id' => $katBatu->id,
            'satuan' => 'm3',
            'stok' => 5,
            'stok_minimum' => 20, // Peringatan Stok Menipis (Stok 5 < Min 20)
            'harga' => 285000,
            'deskripsi' => 'Batu pecah mesin ukuran 20-30mm untuk struktur beton'
        ]);

        $m5 = Material::updateOrCreate(['kode_material' => 'MAT-PLY-05'], [
            'nama' => 'Multiplek Film 18mm 4x8',
            'kategori_material_id' => $katKayu->id,
            'satuan' => 'lembar',
            'stok' => 4,
            'stok_minimum' => 25, // Peringatan Stok Menipis (Stok 4 < Min 25)
            'harga' => 245000,
            'deskripsi' => 'Film faced plywood 18mm khusus bekisting kolom & slab lantai'
        ]);

        $user = User::first();

        // 5. Transaksi Material Masuk
        MaterialMasuk::firstOrCreate(['no_referensi' => 'IN-20261101-001'], [
            'material_id' => $m1->id,
            'supplier_id' => $sup1->id,
            'proyek_id'   => $proy1->id,
            'jumlah'      => 100,
            'tanggal'     => now()->subDays(2)->format('Y-m-d'),
            'keterangan'  => 'Penerimaan semen tahap 1 cor pondasi',
            'user_id'     => $user?->id
        ]);

        MaterialMasuk::firstOrCreate(['no_referensi' => 'IN-20261102-002'], [
            'material_id' => $m2->id,
            'supplier_id' => $sup2->id,
            'proyek_id'   => $proy1->id,
            'jumlah'      => 50,
            'tanggal'     => now()->subDay()->format('Y-m-d'),
            'keterangan'  => 'Kiriman besi beton ulir D16 armada tronton',
            'user_id'     => $user?->id
        ]);

        // 6. Transaksi Material Keluar
        MaterialKeluar::firstOrCreate(['no_referensi' => 'OUT-20261103-001'], [
            'material_id' => $m1->id,
            'proyek_id'   => $proy1->id,
            'jumlah'      => 85,
            'tanggal'     => now()->format('Y-m-d'),
            'keterangan'  => 'Distribusi semen cor kolom lantai 2',
            'user_id'     => $user?->id
        ]);

        MaterialKeluar::firstOrCreate(['no_referensi' => 'OUT-20261103-002'], [
            'material_id' => $m2->id,
            'proyek_id'   => $proy2->id,
            'jumlah'      => 42,
            'tanggal'     => now()->format('Y-m-d'),
            'keterangan'  => 'Pemasangan pembesian sloof perumahan Blok C',
            'user_id'     => $user?->id
        ]);
    }
}
