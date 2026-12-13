<?php

namespace Database\Seeders;

use App\Domain\Core\Models\ApprovalRequest;
use App\Domain\Core\Models\Document;
use App\Domain\Core\Models\ProjectUser;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\ApprovalService;
use App\Domain\Core\Services\AuditService;
use App\Domain\Engineering\Models\BoqItem;
use App\Domain\Engineering\Models\BudgetVersion;
use App\Domain\Engineering\Models\WbsItem;
use App\Domain\Engineering\Services\EngineeringService;
use App\Domain\Equipment\Models\Equipment;
use App\Domain\Equipment\Models\EquipmentCategory;
use App\Domain\Equipment\Models\EquipmentRental;
use App\Domain\Equipment\Services\EquipmentService;
use App\Domain\Execution\Services\ExecutionService;
use App\Domain\Finance\Models\CostCode;
use App\Domain\Finance\Services\FinanceService;
use App\Domain\Logistics\Models\Warehouse;
use App\Domain\Logistics\Services\StockMutationService;
use App\Domain\Logistics\Services\WarehouseLedgerService;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Services\ProcurementService;
use App\Domain\Project\Models\ProjectMilestone;
use App\Domain\Project\Services\ContractService;
use App\Models\KategoriMaterial;
use App\Models\Material;
use App\Models\Proyek;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class IcmsComprehensiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Proyek::where('kode_proyek', 'PRJ-TAS-10')->exists()) {
            $this->command?->info('IcmsComprehensiveDemoSeeder sudah pernah dijalankan (PRJ-TAS-10 ditemukan). Dilewati agar idempoten.');
            return;
        }

        $this->call([
            RolePermissionSeeder::class,
            RealDataSeeder::class,
            EnterpriseDemoUserSeeder::class,
        ]);

        /** @var ContractService $contractService */
        $contractService = app(ContractService::class);
        /** @var EngineeringService $engineeringService */
        $engineeringService = app(EngineeringService::class);
        /** @var WarehouseLedgerService $warehouseLedger */
        $warehouseLedger = app(WarehouseLedgerService::class);
        /** @var StockMutationService $stockMutation */
        $stockMutation = app(StockMutationService::class);
        /** @var ProcurementService $procurementService */
        $procurementService = app(ProcurementService::class);
        /** @var EquipmentService $equipmentService */
        $equipmentService = app(EquipmentService::class);
        /** @var ExecutionService $executionService */
        $executionService = app(ExecutionService::class);
        /** @var FinanceService $financeService */
        $financeService = app(FinanceService::class);
        /** @var ApprovalService $approvalService */
        $approvalService = app(ApprovalService::class);
        /** @var AuditService $auditService */
        $auditService = app(AuditService::class);

        $roles = Role::all()->keyBy('code');

        // 1. Users (>= 11 total active/demo accounts)
        $admin = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin Logistik',
                'jabatan' => 'Administrator Sistem & Logistik',
                'is_active' => true,
                'password' => Hash::make('password'),
            ]
        );
        if (isset($roles[Role::SUPER_ADMIN])) {
            $admin->roles()->syncWithoutDetaching([$roles[Role::SUPER_ADMIN]->id]);
        }
        $director = User::where('email', 'director@tagamon.co.id')->firstOrFail();
        $pm = User::where('email', 'pm@tagamon.co.id')->firstOrFail();
        $site = User::where('email', 'site@tagamon.co.id')->firstOrFail();
        $gudang = User::where('email', 'gudang@tagamon.co.id')->firstOrFail();
        $procurement = User::where('email', 'procurement@tagamon.co.id')->firstOrFail();
        $finance = User::where('email', 'finance@tagamon.co.id')->firstOrFail();

        $extraUsers = [
            ['email' => 'hse@tagamon.co.id', 'name' => 'Fajar Nugroho, ST', 'jabatan' => 'QC / HSE Officer', 'role' => 'qc_hse_officer', 'telepon' => '0812-2201-1001'],
            ['email' => 'equipment@tagamon.co.id', 'name' => 'Hendra Wijaya', 'jabatan' => 'Equipment Coordinator', 'role' => 'equipment_coordinator', 'telepon' => '0812-2201-1002'],
            ['email' => 'site2@tagamon.co.id', 'name' => 'Raka Maulana, ST', 'jabatan' => 'Site Engineer Jalan & Jembatan', 'role' => 'site_engineer', 'telepon' => '0812-2201-1003'],
            ['email' => 'pm2@tagamon.co.id', 'name' => 'Ir.Bagus Santika', 'jabatan' => 'Senior Project Manager', 'role' => 'project_manager', 'telepon' => '0812-2201-1004'],
        ];

        $createdExtraUsers = [];
        foreach ($extraUsers as $uData) {
            $u = User::firstOrCreate(
                ['email' => $uData['email']],
                [
                    'name' => $uData['name'],
                    'jabatan' => $uData['jabatan'],
                    'telepon' => $uData['telepon'],
                    'is_active' => true,
                    'password' => Hash::make('password'),
                ]
            );
            if (isset($roles[$uData['role']])) {
                $u->roles()->syncWithoutDetaching([$roles[$uData['role']]->id]);
            }
            $createdExtraUsers[$uData['email']] = $u;
        }
        $hse = $createdExtraUsers['hse@tagamon.co.id'];
        $equipCoord = $createdExtraUsers['equipment@tagamon.co.id'];
        $site2 = $createdExtraUsers['site2@tagamon.co.id'];
        $pm2 = $createdExtraUsers['pm2@tagamon.co.id'];

        $roleActors = [
            'project_manager' => $pm,
            'finance_controller' => $finance,
            'project_director' => $director,
            'procurement_officer' => $procurement,
        ];

        $approveAll = function (ApprovalRequest $req, string $comment) use ($approvalService, $roleActors): void {
            $req = $req->fresh(['workflow.steps.role']);
            while ($req->status === ApprovalRequest::STATUS_PENDING) {
                $step = $req->workflow->steps->firstWhere('step_order', $req->current_step);
                if (! $step) {
                    break;
                }
                $actor = $roleActors[$step->role->code] ?? $roleActors['project_director'];
                $req = $approvalService->act($req, $actor, 'approved', $comment);
            }
        };

        $approveFirstStepOnly = function (ApprovalRequest $req, string $comment) use ($approvalService, $roleActors): void {
            $req = $req->fresh(['workflow.steps.role']);
            if ($req->status === ApprovalRequest::STATUS_PENDING) {
                $step = $req->workflow->steps->firstWhere('step_order', $req->current_step);
                if ($step) {
                    $actor = $roleActors[$step->role->code] ?? $roleActors['project_manager'];
                    $approvalService->act($req, $actor, 'approved', $comment);
                }
            }
        };

        // 2. Kategori Material (>= 10)
        $categoriesInput = [
            ['nama' => 'Semen & Perekat', 'deskripsi' => 'Semen PCC, OPC, mortar instan, dan grouting'],
            ['nama' => 'Besi & Baja', 'deskripsi' => 'Besi beton polos/ulir, wiremesh, H-Beam, WF'],
            ['nama' => 'Batu & Pasir', 'deskripsi' => 'Pasir pasang, pasir cor, batu split, sirtu, agregat A/B'],
            ['nama' => 'Kayu & Bekisting', 'deskripsi' => 'Multiplek film, kaso, balok kayu, scaffolding'],
            ['nama' => 'Finishing & Cat', 'deskripsi' => 'Cat eksterior, primer epoxy, waterproofing'],
            ['nama' => 'Aspal & Perkerasan Jalan', 'deskripsi' => 'Hotmix AC-WC, AC-BC, aspal emulsi tack coat'],
            ['nama' => 'Pipa & Drainase', 'deskripsi' => 'Gorong-gorong RCP, U-Ditch precast, pipa HDPE'],
            ['nama' => 'Beton Ready Mix & Precast', 'deskripsi' => 'Beton K-250, K-350, Bored Pile, Box Culvert'],
            ['nama' => 'Geotekstil & Stabilisasi Tanah', 'deskripsi' => 'Geotextile non-woven/woven, bronjong kawat galvanis'],
            ['nama' => 'BBM, Pelumas & K3', 'deskripsi' => 'Solar industri B35 alat berat, oli hidrolik, perlengkapan K3'],
        ];
        $categories = [];
        foreach ($categoriesInput as $cat) {
            $categories[$cat['nama']] = KategoriMaterial::firstOrCreate(['nama' => $cat['nama']], ['deskripsi' => $cat['deskripsi']]);
        }

        // 3. Supplier (>= 10)
        $suppliersInput = [
            ['nama' => 'PT Semen Gresik Distribusi', 'kontak_person' => 'Bpk. Hendra Pratama', 'telepon' => '0812-3456-7890', 'email' => 'hendra@semengresik.co.id', 'alamat' => 'Kawasan Industri Gresik, Jawa Timur'],
            ['nama' => 'PT Krakatau Steel Trading', 'kontak_person' => 'Ibu Maya Lestari', 'telepon' => '0821-9876-5432', 'email' => 'sales@krakatausteel.com', 'alamat' => 'Cilegon, Banten'],
            ['nama' => 'CV Sumber Pasir Berkah', 'kontak_person' => 'H. Rahmat Hidayat', 'telepon' => '0813-1122-3344', 'email' => 'pasirberkah@gmail.com', 'alamat' => 'Padalarang, Bandung Barat'],
            ['nama' => 'PT Caturkarsa Mega Pratama', 'kontak_person' => 'Dedi Setiawan', 'telepon' => '0819-5566-7788', 'email' => 'order@caturkarsa.com', 'alamat' => 'Soekarno-Hatta No. 412, Bandung'],
            ['nama' => 'Dulux Paint Centre', 'kontak_person' => 'Toko Cat Sentosa', 'telepon' => '0856-4433-2211', 'email' => 'sentosa.paint@yahoo.com', 'alamat' => 'Jl. Pahlawan No. 45, Bandung'],
            ['nama' => 'PT Adhimix RMC Indonesia', 'kontak_person' => 'Wahyu Kurnia', 'telepon' => '022-7534110', 'email' => 'plant.gedebage@adhimix.co.id', 'alamat' => 'Batching Plant Gedebage, Bandung'],
            ['nama' => 'PT Wika Beton Tbk (Plant Majalengka)', 'kontak_person' => 'Dimas Pratama', 'telepon' => '022-7809123', 'email' => 'precast@wikabeton.co.id', 'alamat' => 'Jl. Raya Jatiwangi KM 14, Majalengka'],
            ['nama' => 'PT Karya Aspal Nusantara', 'kontak_person' => 'Taufik Hidayat', 'telepon' => '022-6643210', 'email' => 'amp@karyaaspal.co.id', 'alamat' => 'AMP Batujajar, Kabupaten Bandung Barat'],
            ['nama' => 'PT Multindo Geoteknik Utama', 'kontak_person' => 'Sari Wulandari', 'telepon' => '021-8890123', 'email' => 'sales@multindogeo.co.id', 'alamat' => 'Cikarang Barat, Bekasi'],
            ['nama' => 'PT Energi Niaga Jawa Barat', 'kontak_person' => 'Antonius Susanto', 'telepon' => '022-5208877', 'email' => 'solar.industri@energiniaga.id', 'alamat' => 'Depo Ujung Berung, Bandung'],
        ];
        $suppliers = [];
        foreach ($suppliersInput as $sup) {
            $suppliers[] = Supplier::firstOrCreate(['nama' => $sup['nama']], $sup);
        }

        // 4. Master Material (>= 15 items, some intentionally low stock for Low Stock alert)
        $materialsInput = [
            ['kode_material' => 'MAT-SMN-01', 'nama' => 'Semen Tiga Roda 50kg', 'kat' => 'Semen & Perekat', 'satuan' => 'sak', 'stok' => 15, 'stok_minimum' => 50, 'harga' => 68000, 'deskripsi' => 'Semen PCC 50kg untuk cor struktural dan pasangan'],
            ['kode_material' => 'MAT-BSI-02', 'nama' => 'Besi Beton Ulir D16 SNI', 'kat' => 'Besi & Baja', 'satuan' => 'batang', 'stok' => 8, 'stok_minimum' => 30, 'harga' => 175000, 'deskripsi' => 'Besi tulangan ulir D16 panjang 12m SNI'],
            ['kode_material' => 'MAT-PSR-03', 'nama' => 'Pasir Cor Lumajang', 'kat' => 'Batu & Pasir', 'satuan' => 'm3', 'stok' => 120, 'stok_minimum' => 25, 'harga' => 320000, 'deskripsi' => 'Pasir cor kadar lumpur < 3% mutu beton K-300'],
            ['kode_material' => 'MAT-SPL-04', 'nama' => 'Batu Split 2/3 Cor', 'kat' => 'Batu & Pasir', 'satuan' => 'm3', 'stok' => 5, 'stok_minimum' => 20, 'harga' => 285000, 'deskripsi' => 'Batu pecah mesin ukuran 20-30mm'],
            ['kode_material' => 'MAT-PLY-05', 'nama' => 'Multiplek Film 18mm 4x8', 'kat' => 'Kayu & Bekisting', 'satuan' => 'lembar', 'stok' => 4, 'stok_minimum' => 25, 'harga' => 245000, 'deskripsi' => 'Film faced plywood 18mm bekisting struktur'],
            ['kode_material' => 'MAT-ASP-06', 'nama' => 'Aspal Hotmix AC-WC Grade 60/70', 'kat' => 'Aspal & Perkerasan Jalan', 'satuan' => 'ton', 'stok' => 0, 'stok_minimum' => 20, 'harga' => 1450000, 'deskripsi' => 'Asphalt Concrete Wearing Course untuk perkerasan jalan raya'],
            ['kode_material' => 'MAT-ASP-07', 'nama' => 'Aspal Emulsi Tack Coat CSS-1', 'kat' => 'Aspal & Perkerasan Jalan', 'satuan' => 'drum', 'stok' => 0, 'stok_minimum' => 10, 'harga' => 1850000, 'deskripsi' => 'Aspal cair perekat antar lapis perkerasan 200L/drum'],
            ['kode_material' => 'MAT-BET-08', 'nama' => 'Beton Ready Mix K-350 Slump 12', 'kat' => 'Beton Ready Mix & Precast', 'satuan' => 'm3', 'stok' => 0, 'stok_minimum' => 15, 'harga' => 1050000, 'deskripsi' => 'Ready mix struktur jembatan dan retaining wall'],
            ['kode_material' => 'MAT-RCP-09', 'nama' => 'Pipa Gorong-Gorong Beton RCP DN800', 'kat' => 'Pipa & Drainase', 'satuan' => 'batang', 'stok' => 0, 'stok_minimum' => 12, 'harga' => 1620000, 'deskripsi' => 'Reinforced Concrete Pipe panjang 2.44m heavy duty'],
            ['kode_material' => 'MAT-UDC-10', 'nama' => 'U-Ditch Precast 80x80x120cm', 'kat' => 'Pipa & Drainase', 'satuan' => 'unit', 'stok' => 0, 'stok_minimum' => 15, 'harga' => 980000, 'deskripsi' => 'Saluran beton bertulang precast lengkap cover'],
            ['kode_material' => 'MAT-GEO-11', 'nama' => 'Geotextile Non-Woven 250 gr/m2', 'kat' => 'Geotekstil & Stabilisasi Tanah', 'satuan' => 'roll', 'stok' => 0, 'stok_minimum' => 8, 'harga' => 3250000, 'deskripsi' => 'Separasi & filtrasi tanah lunak timbunan (4m x 100m)'],
            ['kode_material' => 'MAT-GAB-12', 'nama' => 'Kawat Bronjong Galvanis 2x1x0.5m', 'kat' => 'Geotekstil & Stabilisasi Tanah', 'satuan' => 'unit', 'stok' => 0, 'stok_minimum' => 25, 'harga' => 295000, 'deskripsi' => 'Anyaman kawat PVC/galvanis penahan tebing dan sungai'],
            ['kode_material' => 'MAT-BRD-13', 'nama' => 'Baja Profil H-Beam 300x300x12m', 'kat' => 'Besi & Baja', 'satuan' => 'batang', 'stok' => 0, 'stok_minimum' => 6, 'harga' => 18500000, 'deskripsi' => 'Baja struktur jembatan & abutment SNI 07-7178'],
            ['kode_material' => 'MAT-AGR-14', 'nama' => 'Agregat Base Course Kelas A', 'kat' => 'Batu & Pasir', 'satuan' => 'm3', 'stok' => 0, 'stok_minimum' => 40, 'harga' => 265000, 'deskripsi' => 'Batu pecah gradasi lapis pondasi atas jalan'],
            ['kode_material' => 'MAT-SOL-15', 'nama' => 'Solar Industri B35 Alat Berat', 'kat' => 'BBM, Pelumas & K3', 'satuan' => 'liter', 'stok' => 0, 'stok_minimum' => 1000, 'harga' => 14800, 'deskripsi' => 'Bahan bakar armada excavator, dozer, dan dump truck'],
            ['kode_material' => 'MAT-K3-16', 'nama' => 'Paket Rambu K3, Barikade & APD Set', 'kat' => 'BBM, Pelumas & K3', 'satuan' => 'set', 'stok' => 0, 'stok_minimum' => 10, 'harga' => 420000, 'deskripsi' => 'Safety cone, traffic barrier, helm, rompi reflektif'],
        ];

        $materials = [];
        foreach ($materialsInput as $mData) {
            $mat = Material::firstOrCreate(
                ['kode_material' => $mData['kode_material']],
                [
                    'nama' => $mData['nama'],
                    'kategori_material_id' => $categories[$mData['kat']]->id,
                    'satuan' => $mData['satuan'],
                    'stok' => $mData['stok'],
                    'stok_minimum' => $mData['stok_minimum'],
                    'harga' => $mData['harga'],
                    'is_stockable' => true,
                    'deskripsi' => $mData['deskripsi'],
                ]
            );
            $warehouseLedger->initializeMaterialStock($mat, $admin->id);
            $materials[$mData['kode_material']] = $mat;
        }

        // 5. 10 Proyek Konstruksi PT Tagamon Artha Selaras
        $proyekConfigs = [
            ['existing_name' => 'Pembangunan Gedung Kantor PT TAS Tower', 'kode_proyek' => 'PRJ-TAS-01', 'nama' => 'Pembangunan Gedung Kantor PT TAS Tower', 'lokasi' => 'Jl. Soekarno-Hatta No. 210, Bandung', 'klien' => 'PT Tagamon Properti Investama', 'jenis_pekerjaan' => 'civil', 'nilai_kontrak' => 12500000000, 'retensi_persen' => 5.00, 'pm' => $pm->id, 'start' => -90, 'end' => 180, 'status' => 'aktif'],
            ['existing_name' => 'Proyek Perumahan Graha Asri Blok C', 'kode_proyek' => 'PRJ-TAS-02', 'nama' => 'Land Development & Cut and Fill Graha Asri Blok C', 'lokasi' => 'Cimahi Utara, Jawa Barat', 'klien' => 'PT Graha Asri Land Development', 'jenis_pekerjaan' => 'land_development', 'nilai_kontrak' => 8400000000, 'retensi_persen' => 5.00, 'pm' => $pm->id, 'start' => -75, 'end' => 150, 'status' => 'aktif'],
            ['existing_name' => 'Renovasi Jembatan Akses Tol Legundi', 'kode_proyek' => 'PRJ-TAS-03', 'nama' => 'Pembangunan & Rehabilitasi Jembatan Akses Ciwidey', 'lokasi' => 'Soreang - Ciwidey KM 18, Kab. Bandung', 'klien' => 'Dinas Bina Marga Provinsi Jawa Barat', 'jenis_pekerjaan' => 'bridge', 'nilai_kontrak' => 15200000000, 'retensi_persen' => 5.00, 'pm' => $pm2->id, 'start' => -60, 'end' => 210, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-04', 'nama' => 'Pekerjaan Cut & Fill Kawasan Industri Majalaya', 'lokasi' => 'Majalaya, Kab. Bandung', 'klien' => 'PT Sentra Tekstil Industri', 'jenis_pekerjaan' => 'cut_and_fill', 'nilai_kontrak' => 6800000000, 'retensi_persen' => 5.00, 'pm' => $pm->id, 'start' => -50, 'end' => 120, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-05', 'nama' => 'Peningkatan Struktur Jalan Hotmix Ruas Lembang-Maribaya', 'lokasi' => 'Lembang, Kab. Bandung Barat', 'klien' => 'Dinas PUPR Kab. Bandung Barat', 'jenis_pekerjaan' => 'road', 'nilai_kontrak' => 9750000000, 'retensi_persen' => 5.00, 'pm' => $pm2->id, 'start' => -45, 'end' => 140, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-06', 'nama' => 'Normalisasi & Drainase U-Ditch Kawasan Gedebage', 'lokasi' => 'Gedebage, Kota Bandung', 'klien' => 'DSDABM Kota Bandung', 'jenis_pekerjaan' => 'drainage', 'nilai_kontrak' => 5300000000, 'retensi_persen' => 5.00, 'pm' => $pm->id, 'start' => -40, 'end' => 110, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-07', 'nama' => 'Konstruksi Retaining Wall Lereng Dago Pakar', 'lokasi' => 'Dago Atas, Kab. Bandung', 'klien' => 'PT Bukit Dago Resort', 'jenis_pekerjaan' => 'retaining_wall', 'nilai_kontrak' => 4950000000, 'retensi_persen' => 5.00, 'pm' => $pm2->id, 'start' => -35, 'end' => 95, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-08', 'nama' => 'Pekerjaan Earthwork Zona Logistik Padalarang', 'lokasi' => 'Padalarang, Bandung Barat', 'klien' => 'PT Logistik Nusantara Barat', 'jenis_pekerjaan' => 'earthwork', 'nilai_kontrak' => 7200000000, 'retensi_persen' => 5.00, 'pm' => $pm->id, 'start' => -25, 'end' => 130, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-09', 'nama' => 'General Contractor Gudang Pabrik Pangan Rancaekek', 'lokasi' => 'Rancaekek KM 24, Sumedang', 'klien' => 'PT Agrifood Sejahtera', 'jenis_pekerjaan' => 'general_contractor', 'nilai_kontrak' => 11400000000, 'retensi_persen' => 5.00, 'pm' => $pm2->id, 'start' => -20, 'end' => 170, 'status' => 'aktif'],
            ['kode_proyek' => 'PRJ-TAS-10', 'nama' => 'Sewa & Mobilisasi Armada Alat Berat Proyek Tol Cisumdawu', 'lokasi' => 'Sumedang - Cimalaka', 'klien' => 'PT Wijaya Infrastruktur KSO', 'jenis_pekerjaan' => 'equipment_rental', 'nilai_kontrak' => 3600000000, 'retensi_persen' => 0.00, 'pm' => $pm->id, 'start' => -15, 'end' => 90, 'status' => 'aktif'],
        ];

        $proyeks = [];
        $allTeamUsers = [$pm, $pm2, $site, $site2, $gudang, $procurement, $hse, $equipCoord];

        foreach ($proyekConfigs as $idx => $cfg) {
            $proyek = null;
            if (! empty($cfg['existing_name'])) {
                $proyek = Proyek::where('nama', $cfg['existing_name'])->first();
            }
            if (! $proyek) {
                $proyek = Proyek::where('kode_proyek', $cfg['kode_proyek'])->first();
            }

            $payload = [
                'kode_proyek' => $cfg['kode_proyek'],
                'nama' => $cfg['nama'],
                'lokasi' => $cfg['lokasi'],
                'klien' => $cfg['klien'],
                'jenis_pekerjaan' => $cfg['jenis_pekerjaan'],
                'nilai_kontrak' => $cfg['nilai_kontrak'],
                'retensi_persen' => $cfg['retensi_persen'],
                'project_manager_id' => $cfg['pm'],
                'tanggal_mulai' => now()->addDays($cfg['start'])->toDateString(),
                'tanggal_selesai' => now()->addDays($cfg['end'])->toDateString(),
                'status' => $cfg['status'],
                'deskripsi' => 'Proyek konstruksi sipil & infrastruktur terintegrasi PT Tagamon Artha Selaras.',
            ];

            if ($proyek) {
                $proyek->update($payload);
            } else {
                $proyek = Proyek::create($payload);
            }
            $proyeks[] = $proyek;

            foreach ($allTeamUsers as $member) {
                ProjectUser::updateOrCreate(
                    ['proyek_id' => $proyek->id, 'user_id' => $member->id],
                    [
                        'project_role' => $member->jabatan ?: 'Project Team',
                        'is_active' => true,
                        'assigned_by' => $admin->id,
                    ]
                );
            }
        }

        // 6. 10 Warehouses (2 central + 8 site warehouses)
        $centralWh = $warehouseLedger->ensureDefaultWarehouse();
        $warehouseConfigs = [
            ['kode' => 'WH-BDG-02', 'nama' => 'Gudang Workshop & Material Gedebage', 'tipe' => 'central', 'proyek_id' => null, 'lokasi' => 'Jl. Rumah Sakit No. 12, Gedebage, Bandung', 'pic_name' => 'Dedi Supriyadi'],
            ['kode' => 'WH-SITE-01', 'nama' => 'Gudang Site PT TAS Tower', 'tipe' => 'site', 'proyek_id' => $proyeks[0]->id, 'lokasi' => 'Soekarno-Hatta, Bandung', 'pic_name' => 'Andi Kurniawan'],
            ['kode' => 'WH-SITE-02', 'nama' => 'Gudang Site Graha Asri Cimahi', 'tipe' => 'site', 'proyek_id' => $proyeks[1]->id, 'lokasi' => 'Cimahi Utara', 'pic_name' => 'Andi Kurniawan'],
            ['kode' => 'WH-SITE-03', 'nama' => 'Gudang Site Jembatan Ciwidey', 'tipe' => 'site', 'proyek_id' => $proyeks[2]->id, 'lokasi' => 'Soreang KM 18', 'pic_name' => 'Raka Maulana'],
            ['kode' => 'WH-SITE-04', 'nama' => 'Gudang Site Cut & Fill Majalaya', 'tipe' => 'site', 'proyek_id' => $proyeks[3]->id, 'lokasi' => 'Majalaya', 'pic_name' => 'Dedi Supriyadi'],
            ['kode' => 'WH-SITE-05', 'nama' => 'Gudang Site Jalan Lembang', 'tipe' => 'site', 'proyek_id' => $proyeks[4]->id, 'lokasi' => 'Lembang, KBB', 'pic_name' => 'Raka Maulana'],
            ['kode' => 'WH-SITE-06', 'nama' => 'Gudang Site Drainase Gedebage', 'tipe' => 'site', 'proyek_id' => $proyeks[5]->id, 'lokasi' => 'Gedebage, Bandung', 'pic_name' => 'Andi Kurniawan'],
            ['kode' => 'WH-SITE-07', 'nama' => 'Gudang Site Retaining Wall Dago', 'tipe' => 'site', 'proyek_id' => $proyeks[6]->id, 'lokasi' => 'Dago Pakar', 'pic_name' => 'Raka Maulana'],
            ['kode' => 'WH-SITE-08', 'nama' => 'Gudang Site Earthwork Padalarang', 'tipe' => 'site', 'proyek_id' => $proyeks[7]->id, 'lokasi' => 'Padalarang, KBB', 'pic_name' => 'Dedi Supriyadi'],
        ];
        $warehouses = [$centralWh];
        foreach ($warehouseConfigs as $wCfg) {
            $warehouses[] = Warehouse::firstOrCreate(['kode' => $wCfg['kode']], array_merge($wCfg, ['is_active' => true]));
        }

        // 7. Contracts (10), Addendums (10), Milestones (15)
        $contracts = [];
        foreach ($proyeks as $idx => $proyek) {
            $contract = $contractService->createContract($proyek, [
                'no_kontrak' => sprintf('KTR-TAS-%02d', $idx + 1),
                'judul' => 'Kontrak Induk ' . $proyek->nama,
                'pihak_klien' => $proyek->klien,
                'nilai_kontrak' => $proyek->nilai_kontrak,
                'tanggal_kontrak' => $proyek->tanggal_mulai->toDateString(),
                'tanggal_mulai' => $proyek->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $proyek->tanggal_selesai->toDateString(),
            ], $pm);
            if ($idx < 9) {
                $contract = $contractService->activateContract($contract, $director);
            }
            $contracts[] = $contract;
        }

        for ($i = 0; $i < 10; $i++) {
            $targetContract = $contracts[$i % 9]; // All active contracts
            $addendum = $contractService->createAddendum($targetContract, [
                'no_addendum' => sprintf('ADD-TAS-%02d', $i + 1),
                'judul' => "Addendum VO #" . ($i + 1) . " Penyesuaian Volume & Desain " . $targetContract->proyek->kode_proyek,
                'perubahan_nilai' => ($i % 3 === 0 ? -120000000 : 285000000 + ($i * 35000000)),
                'perubahan_hari' => ($i % 2 === 0 ? 14 : 7),
                'tanggal_addendum' => now()->subDays(25 - $i * 2)->toDateString(),
                'alasan' => 'Penyesuaian elevasi lapangan & tambahan pekerjaan pengaman lereng berdasarkan hasil joint survey.',
            ], $pm);

            if ($i < 7) {
                $req = $contractService->submitAddendumForApproval($addendum, $pm);
                $approveAll($req, 'Disetujui sesuai evaluasi teknis dan persetujuan manajemen.');
            } elseif ($i < 9) {
                $contractService->submitAddendumForApproval($addendum, $pm);
            }
        }

        $milestoneStatuses = ['achieved', 'achieved', 'in_progress', 'pending', 'delayed'];
        for ($i = 0; $i < 15; $i++) {
            $pr = $proyeks[$i % 10];
            $st = $milestoneStatuses[$i % count($milestoneStatuses)];
            ProjectMilestone::create([
                'proyek_id' => $pr->id,
                'judul' => match ($i % 5) {
                    0 => 'Mobilisasi Peralatan & Pematokan Bowplank Awal',
                    1 => 'Penyelesaian Pekerjaan Tanah (Cut & Fill / Subgrade)',
                    2 => 'Pekerjaan Struktur Utama & Beton Bertulang',
                    3 => 'Pekerjaan Perkerasan / Drainase & Utilitas',
                    default => 'Finishing, Joint Inspection & Serah Terima (PHO)',
                },
                'target_tanggal' => now()->addDays(($i - 5) * 14)->toDateString(),
                'bobot_persen' => 20.00,
                'status' => $st,
                'tanggal_capai' => $st === 'achieved' ? now()->subDays(10 + $i)->toDateString() : null,
                'keterangan' => 'Milestone pengendalian kontrak ' . $pr->kode_proyek,
            ]);
        }

        // 8. Engineering: WBS (>= 20), BOQ (>= 20), Budget Versions (12), RAB Items (30+), Gantt Tasks (18), Dependencies (12)
        $wbsMap = [];
        $boqMap = [];
        $budgetVersions = [];
        $taskMap = [];

        $wbsTemplates = [
            ['kode' => '1.0', 'nama' => 'Pekerjaan Persiapan, Survey & K3', 'bobot' => 10.00],
            ['kode' => '2.0', 'nama' => 'Pekerjaan Tanah & Cut and Fill', 'bobot' => 35.00],
            ['kode' => '3.0', 'nama' => 'Pekerjaan Struktur / Perkerasan Utama', 'bobot' => 40.00],
            ['kode' => '4.0', 'nama' => 'Pekerjaan Drainase & Finishing', 'bobot' => 15.00],
        ];

        $boqMaterialPool = [
            ['mat' => 'MAT-SOL-15', 'uraian' => 'Pengadaan & Konsumsi Solar Operasional Alat Tanah', 'vol' => 12000, 'harga' => 15500],
            ['mat' => 'MAT-AGR-14', 'uraian' => 'Penghamparan & Pemadatan Agregat Base Course Kelas A', 'vol' => 650, 'harga' => 310000],
            ['mat' => 'MAT-BET-08', 'uraian' => 'Pengecoran Beton Ready Mix Struktur K-350', 'vol' => 420, 'harga' => 1180000],
            ['mat' => 'MAT-UDC-10', 'uraian' => 'Pemasangan Saluran Precast U-Ditch 80x80cm', 'vol' => 280, 'harga' => 1120000],
        ];

        foreach ($proyeks as $pIdx => $pr) {
            $wbsMap[$pr->id] = [];
            $boqMap[$pr->id] = [];
            $taskMap[$pr->id] = [];

            foreach ($wbsTemplates as $wIdx => $wTpl) {
                $wbs = $engineeringService->createWbs($pr, [
                    'kode_wbs' => $wTpl['kode'],
                    'nama' => $wTpl['nama'],
                    'bobot_persen' => $wTpl['bobot'],
                    'urutan' => $wIdx + 1,
                ], $site);
                $wbsMap[$pr->id][] = $wbs;

                $poolItem = $boqMaterialPool[$wIdx];
                $mat = $materials[$poolItem['mat']];
                $boq = $engineeringService->createBoqItem($pr, [
                    'wbs_item_id' => $wbs->id,
                    'material_id' => $mat->id,
                    'kode_item' => sprintf('BOQ-%02d-%d', $pIdx + 1, $wIdx + 1),
                    'uraian' => $poolItem['uraian'] . ' (' . $pr->kode_proyek . ')',
                    'satuan' => $mat->satuan,
                    'volume_kontrak' => $poolItem['vol'] + ($pIdx * 10),
                    'harga_satuan' => $poolItem['harga'],
                ], $site);
                $boqMap[$pr->id][] = $boq;
            }

            // Create Budget Version v1
            $bv = $engineeringService->createBudgetVersion($pr, "RAB Pelaksanaan Awal {$pr->kode_proyek}", 'Baseline anggaran pengendalian biaya proyek.', $site);
            $categoriesList = ['material', 'equipment', 'subcon', 'labor', 'overhead'];
            foreach ($wbsMap[$pr->id] as $wIdx => $wbs) {
                $boq = $boqMap[$pr->id][$wIdx];
                $engineeringService->addRabItem($bv, [
                    'wbs_item_id' => $wbs->id,
                    'boq_item_id' => $boq->id,
                    'cost_category' => $categoriesList[$wIdx % count($categoriesList)],
                    'uraian' => 'Biaya ' . $wbs->nama,
                    'satuan' => $boq->satuan,
                    'volume' => $boq->volume_kontrak,
                    'harga_satuan' => round((float) $boq->harga_satuan * 0.85, 2),
                ], $site);
            }
            // Extra overhead line
            $engineeringService->addRabItem($bv, [
                'wbs_item_id' => $wbsMap[$pr->id][0]->id,
                'boq_item_id' => null,
                'cost_category' => 'overhead',
                'uraian' => 'Manajemen Lapangan, Lab Uji Mutu & HSE Site',
                'satuan' => 'ls',
                'volume' => 1,
                'harga_satuan' => 185000000 + ($pIdx * 15000000),
            ], $site);

            if ($pIdx < 9) {
                $appReq = $engineeringService->submitBudgetForApproval($bv, $site);
                $approveAll($appReq, 'Volume dan harga satuan sesuai baseline pengendalian biaya proyek.');
            }
            $budgetVersions[$pr->id] = $bv->fresh();

            // Create revisions for first 2 projects (v2 approved for p0, v2 submitted for p1)
            if ($pIdx < 2) {
                $rev = $engineeringService->reviseBudgetVersion($bv->fresh(), "Revisi RAB v2 Penyesuaian Lapangan {$pr->kode_proyek}", 'Penyesuaian harga beton & solar.', $site);
                $engineeringService->addRabItem($rev, [
                    'wbs_item_id' => $wbsMap[$pr->id][2]->id,
                    'boq_item_id' => $boqMap[$pr->id][2]->id,
                    'cost_category' => 'material',
                    'uraian' => 'Tambahan Admixture Beton & Proteksi Cuaca',
                    'satuan' => 'ls',
                    'volume' => 1,
                    'harga_satuan' => 95000000,
                ], $site);
                $revApp = $engineeringService->submitBudgetForApproval($rev, $site);
                if ($pIdx === 0) {
                    $approveAll($revApp, 'Revisi v2 disetujui, baseline v1 menjadi superseded.');
                    $budgetVersions[$pr->id] = $rev->fresh();
                }
            }

            // Create 2 Gantt Tasks per project for first 9 projects (= 18 tasks, 9+ dependencies)
            if ($pIdx < 9) {
                $t1 = $engineeringService->createTask($pr, [
                    'wbs_item_id' => $wbsMap[$pr->id][0]->id,
                    'nama' => 'Mobilisasi & Pekerjaan Tanah ' . $pr->kode_proyek,
                    'planned_start' => now()->subDays(30)->toDateString(),
                    'planned_end' => now()->addDays(15)->toDateString(),
                    'bobot_rencana' => 45.00,
                ], $site);

                $t2 = $engineeringService->createTask($pr, [
                    'wbs_item_id' => $wbsMap[$pr->id][2]->id,
                    'nama' => 'Struktur / Perkerasan Utama ' . $pr->kode_proyek,
                    'planned_start' => now()->addDays(16)->toDateString(),
                    'planned_end' => now()->addDays(75)->toDateString(),
                    'bobot_rencana' => 55.00,
                    'predecessor_task_id' => $t1->id,
                    'dependency_type' => 'FS',
                ], $site);

                $t3 = $engineeringService->createTask($pr, [
                    'wbs_item_id' => $wbsMap[$pr->id][3]->id,
                    'nama' => 'Drainase & Finishing ' . $pr->kode_proyek,
                    'planned_start' => now()->addDays(60)->toDateString(),
                    'planned_end' => now()->addDays(105)->toDateString(),
                    'bobot_rencana' => 20.00,
                    'predecessor_task_id' => $t2->id,
                    'dependency_type' => 'SS',
                ], $site);

                $taskMap[$pr->id] = [$t1, $t2, $t3];
            }
        }

        // 9. Logistics Multi-Warehouse: Abundant Inbound (`material_masuks` >= 12), Outbound (`material_keluars` >= 10),
        // Reservations (10), Issues (10), Returns (10), Stock Opnames (10)
        $stockablePool = [
            ['mat' => $materials['MAT-PSR-03'], 'qty' => 220],
            ['mat' => $materials['MAT-AGR-14'], 'qty' => 300],
            ['mat' => $materials['MAT-ASP-06'], 'qty' => 140],
            ['mat' => $materials['MAT-ASP-07'], 'qty' => 65],
            ['mat' => $materials['MAT-BET-08'], 'qty' => 180],
            ['mat' => $materials['MAT-RCP-09'], 'qty' => 75],
            ['mat' => $materials['MAT-UDC-10'], 'qty' => 95],
            ['mat' => $materials['MAT-GAB-12'], 'qty' => 120],
            ['mat' => $materials['MAT-BRD-13'], 'qty' => 45],
            ['mat' => $materials['MAT-SOL-15'], 'qty' => 15000],
            ['mat' => $materials['MAT-K3-16'],  'qty' => 60],
            ['mat' => $materials['MAT-GEO-11'], 'qty' => 4], // Low stock (stok_minimum = 8)
        ];

        // 12 Inbound transactions distributed across warehouses & projects
        foreach ($stockablePool as $idx => $entry) {
            $wh = $warehouses[$idx % count($warehouses)];
            $pr = $wh->proyek_id ? Proyek::find($wh->proyek_id) : $proyeks[$idx % count($proyeks)];
            $sup = $suppliers[$idx % count($suppliers)];

            $stockMutation->recordInbound([
                'material_id' => $entry['mat']->id,
                'supplier_id' => $sup->id,
                'proyek_id' => $pr->id,
                'warehouse_id' => $wh->id,
                'jumlah' => $entry['qty'],
                'unit_price' => $entry['mat']->harga,
                'tanggal' => now()->subDays(15 - ($idx % 10))->toDateString(),
                'keterangan' => "Penerimaan stok operasional {$wh->kode} untuk {$pr->kode_proyek}",
            ], $gudang->id);

            // Also ensure central warehouse has extra buffer for reservations & opnames
            if ($wh->id !== $centralWh->id && $entry['mat']->kode_material !== 'MAT-GEO-11') {
                $stockMutation->recordInbound([
                    'material_id' => $entry['mat']->id,
                    'supplier_id' => $sup->id,
                    'proyek_id' => $pr->id,
                    'warehouse_id' => $centralWh->id,
                    'jumlah' => max(10, round($entry['qty'] * 0.4, 2)),
                    'unit_price' => $entry['mat']->harga,
                    'tanggal' => now()->subDays(12)->toDateString(),
                    'keterangan' => "Buffer stok Gudang Pusat Bandung ({$entry['mat']->kode_material})",
                ], $gudang->id);
            }
        }

        // 10 Legacy Material Keluar (keep qty small so plenty of available stock remains)
        for ($i = 0; $i < 10; $i++) {
            $entry = $stockablePool[$i];
            $wh = $warehouses[$i % count($warehouses)];
            $pr = $proyeks[$i % count($proyeks)];
            $outQty = $entry['mat']->kode_material === 'MAT-SOL-15' ? 500 : 5;

            $stockMutation->recordOutbound([
                'material_id' => $entry['mat']->id,
                'proyek_id' => $pr->id,
                'warehouse_id' => $wh->id,
                'jumlah' => $outQty,
                'tanggal' => now()->subDays(9 - ($i % 7))->toDateString(),
                'keterangan' => "Pengeluaran langsung lapangan {$pr->kode_proyek}",
            ], $gudang->id);
        }

        // 10 Stock Reservations + 10 Material Issues
        $reservations = [];
        for ($i = 0; $i < 10; $i++) {
            $entry = $stockablePool[$i];
            $wh = $warehouses[$i % count($warehouses)];
            $pr = $wh->proyek_id ? Proyek::find($wh->proyek_id) : $proyeks[$i % count($proyeks)];
            $wbs = $wbsMap[$pr->id][2] ?? null;
            $rsvQty = $entry['mat']->kode_material === 'MAT-SOL-15' ? 600 : 6;

            $rsv = $warehouseLedger->reserveStock(
                $wh->id,
                $entry['mat']->id,
                $pr->id,
                $wbs?->id,
                $rsvQty,
                now()->addDays(7 + $i)->toDateString(),
                "Booking material WBS {$wbs?->kode_wbs} untuk {$pr->kode_proyek}",
                $gudang
            );
            $reservations[] = $rsv;

            // Release 2 reservations so statuses show active, partial, fulfilled, released
            if ($i >= 8) {
                $warehouseLedger->releaseReservation($rsv, $gudang);
                $issueQty = $entry['mat']->kode_material === 'MAT-SOL-15' ? 200 : 2;
                $issueLine = ['material_id' => $entry['mat']->id, 'qty' => $issueQty];
            } else {
                // Consume half or full of the reservation
                $issueQty = ($i % 2 === 0) ? $rsvQty : ($rsvQty / 2);
                $issueLine = ['material_id' => $entry['mat']->id, 'qty' => $issueQty, 'stock_reservation_id' => $rsv->id];
            }

            $warehouseLedger->createAndPostIssue([
                'warehouse_id' => $wh->id,
                'proyek_id' => $pr->id,
                'wbs_item_id' => $wbs?->id,
                'tanggal' => now()->subDays(6 - ($i % 5))->toDateString(),
                'issued_to' => $i % 2 === 0 ? 'Mandor Asep Suryana' : 'Pelaksana Dadan',
                'notes' => "Material Issue ke tim pelaksana {$pr->kode_proyek}",
            ], [$issueLine], $gudang);
        }

        // 10 Material Returns (7 good, 3 damaged -> quarantine)
        for ($i = 0; $i < 10; $i++) {
            $entry = $stockablePool[$i];
            $wh = $warehouses[$i % count($warehouses)];
            $pr = $wh->proyek_id ? Proyek::find($wh->proyek_id) : $proyeks[$i % count($proyeks)];
            $retQty = $entry['mat']->kode_material === 'MAT-SOL-15' ? 50 : 1.5;

            $warehouseLedger->createAndPostReturn([
                'warehouse_id' => $wh->id,
                'proyek_id' => $pr->id,
                'tanggal' => now()->subDays(3)->toDateString(),
                'returned_by' => 'Tim Lapangan ' . $pr->kode_proyek,
                'notes' => $i < 7 ? 'Sisa material layak pakai dikembalikan ke gudang' : 'Material rusak kemasan dikarantina (QC)',
            ], [[
                'material_id' => $entry['mat']->id,
                'qty' => $retQty,
                'condition_status' => $i < 7 ? 'good' : 'damaged',
            ]], $gudang);
        }

        // 10 Stock Opnames (8 posted, 2 draft)
        for ($i = 0; $i < 10; $i++) {
            $wh = $warehouses[$i % count($warehouses)];
            $mat = $stockablePool[$i]['mat'];
            $stockRow = $warehouseLedger->lockStockRow($wh->id, $mat->id);
            $sysQty = (float) $stockRow->qty_on_hand;
            $delta = ($i % 3 === 0) ? 2 : (($i % 3 === 1 && ($sysQty - 1) >= (float) $stockRow->qty_reserved) ? -1 : 0);

            $opname = $warehouseLedger->createOpnameDraft(
                $wh->id,
                now()->subDays(10 - $i)->toDateString(),
                [[
                    'material_id' => $mat->id,
                    'physical_qty' => round($sysQty + $delta, 3),
                    'notes' => $delta === 0 ? 'Fisik sesuai catatan sistem' : 'Penyesuaian selisih hitung fisik berkala',
                ]],
                "Stock Opname Rutin {$wh->kode}",
                $gudang
            );
            if ($i < 8) {
                $warehouseLedger->postOpname($opname, $gudang);
            }
        }

        // 10. Procurement Cycle: 11 MR, 10+ PR, 11 Quotations, 11 PO, 10 GRN, 10 QC Inspections
        $purchaseOrders = [];
        for ($i = 0; $i < 11; $i++) {
            $pr = $proyeks[$i % 10];
            $wh = $warehouses[($i % (count($warehouses) - 1)) + 1];
            $mat1 = $stockablePool[$i % count($stockablePool)]['mat'];
            $mat2 = $stockablePool[($i + 2) % count($stockablePool)]['mat'];
            $qty1 = $mat1->kode_material === 'MAT-SOL-15' ? 2000 : 25;
            $qty2 = $mat2->kode_material === 'MAT-SOL-15' ? 1000 : 15;

            $mr = $procurementService->createMaterialRequest([
                'proyek_id' => $pr->id,
                'wbs_item_id' => $wbsMap[$pr->id][2]->id ?? null,
                'warehouse_id' => $wh->id,
                'needed_date' => now()->addDays(10 + $i)->toDateString(),
                'notes' => "Permintaan kebutuhan material konstruksi {$pr->kode_proyek}",
            ], [
                ['material_id' => $mat1->id, 'qty_requested' => $qty1, 'notes' => 'Prioritas pekerjaan utama'],
                ['material_id' => $mat2->id, 'qty_requested' => $qty2, 'notes' => 'Stok pengaman proyek'],
            ], $site);

            if ($i < 9) {
                // Submit MR -> approve 1-step by PM -> convert to PR
                $mrApp = $procurementService->submitMaterialRequest($mr, $site);
                $approvalService->act($mrApp, $pm, 'approved', 'Kebutuhan sesuai jadwal kerja.');
                $prDoc = $procurementService->convertMrToPr($mr->fresh(), $procurement);

                // Supplier Quotation
                $sup = $suppliers[$i % count($suppliers)];
                $quo = $procurementService->createQuotation($prDoc, [
                    'supplier_id' => $sup->id,
                    'tanggal' => now()->subDays(12 - ($i % 6))->toDateString(),
                    'valid_until' => now()->addDays(20)->toDateString(),
                    'notes' => "Penawaran harga resmi {$sup->nama}",
                ], [
                    ['material_id' => $mat1->id, 'qty' => $qty1, 'unit_price' => round((float) $mat1->harga * 0.98, 2)],
                    ['material_id' => $mat2->id, 'qty' => $qty2, 'unit_price' => round((float) $mat2->harga * 0.99, 2)],
                ], $procurement);
                $procurementService->selectQuotation($quo, $procurement);

                // Add competing quotation for first 2 PRs so quotation comparison is clearly demonstrated (>= 11 quotations total)
                if ($i < 2) {
                    $altSup = $suppliers[($i + 3) % count($suppliers)];
                    $procurementService->createQuotation($prDoc, [
                        'supplier_id' => $altSup->id,
                        'tanggal' => now()->subDays(13)->toDateString(),
                        'valid_until' => now()->addDays(15)->toDateString(),
                        'notes' => "Penawaran pembanding dari {$altSup->nama}",
                    ], [
                        ['material_id' => $mat1->id, 'qty' => $qty1, 'unit_price' => round((float) $mat1->harga * 1.05, 2)],
                        ['material_id' => $mat2->id, 'qty' => $qty2, 'unit_price' => round((float) $mat2->harga * 1.04, 2)],
                    ], $procurement);
                }

                // Create Purchase Order
                $po = $procurementService->createPurchaseOrder([
                    'proyek_id' => $pr->id,
                    'supplier_id' => $sup->id,
                    'warehouse_id' => $wh->id,
                    'purchase_requisition_id' => $prDoc->id,
                    'supplier_quotation_id' => $quo->id,
                    'tanggal' => now()->subDays(10 - ($i % 5))->toDateString(),
                    'expected_date' => now()->addDays(7)->toDateString(),
                    'tax_percent' => 11,
                    'notes' => "PO Pengadaan {$pr->kode_proyek} ke {$sup->nama}",
                ], [
                    ['material_id' => $mat1->id, 'qty_ordered' => $qty1, 'unit_price' => round((float) $mat1->harga * 0.98, 2)],
                    ['material_id' => $mat2->id, 'qty_ordered' => $qty2, 'unit_price' => round((float) $mat2->harga * 0.99, 2)],
                ], $procurement);

                $poApp = $procurementService->submitPoForApproval($po, $procurement);
                if ($i < 8) {
                    $approveAll($poApp, 'Disetujui penuh untuk rilis Purchase Order ke vendor.');
                } else {
                    $approveFirstStepOnly($poApp, 'Verifikasi awal PM selesai, menunggu Finance Controller.');
                }
                $purchaseOrders[] = $po->fresh('items');
            } elseif ($i === 9) {
                // Pending MR in Approval Inbox
                $procurementService->submitMaterialRequest($mr, $site);
            }
        }

        // Add 2 extra POs (so 11 POs total & 10 PRs total): 1 approved receivable PO + 1 draft PO
        $extraPr = \App\Domain\Procurement\Models\PurchaseRequisition::create([
            'no_pr' => 'PR-TAS-EXTRA-10',
            'proyek_id' => $proyeks[9]->id,
            'requested_by' => $procurement->id,
            'tanggal' => now()->subDays(8)->toDateString(),
            'status' => 'approved',
            'notes' => 'PR Pengadaan Solar Armada Tol Cisumdawu',
        ]);
        \App\Domain\Procurement\Models\PurchaseRequisitionItem::create([
            'purchase_requisition_id' => $extraPr->id,
            'material_id' => $materials['MAT-SOL-15']->id,
            'qty' => 5000,
            'estimated_unit_price' => 14800,
        ]);

        $poExtra1 = $procurementService->createPurchaseOrder([
            'proyek_id' => $proyeks[9]->id,
            'supplier_id' => $suppliers[9]->id,
            'warehouse_id' => $centralWh->id,
            'purchase_requisition_id' => $extraPr->id,
            'tanggal' => now()->subDays(7)->toDateString(),
            'expected_date' => now()->addDays(5)->toDateString(),
            'tax_percent' => 11,
            'notes' => 'PO Solar Industri Armada Rental Proyek Tol Cisumdawu',
        ], [
            ['material_id' => $materials['MAT-SOL-15']->id, 'qty_ordered' => 5000, 'unit_price' => 14600],
        ], $procurement);
        $poExtraApp = $procurementService->submitPoForApproval($poExtra1, $procurement);
        $approveAll($poExtraApp, 'Disetujui untuk pengadaan BBM solar armada.');
        $purchaseOrders[] = $poExtra1->fresh('items');

        $poDraft = $procurementService->createPurchaseOrder([
            'proyek_id' => $proyeks[8]->id,
            'supplier_id' => $suppliers[1]->id,
            'warehouse_id' => $centralWh->id,
            'tanggal' => now()->toDateString(),
            'expected_date' => now()->addDays(14)->toDateString(),
            'tax_percent' => 11,
            'notes' => 'Draft PO Besi H-Beam Tambahan Gudang Pangan Rancaekek',
        ], [
            ['material_id' => $materials['MAT-BRD-13']->id, 'qty_ordered' => 20, 'unit_price' => 18400000],
        ], $procurement);
        $purchaseOrders[] = $poDraft->fresh('items');

        // 10 GRNs + 10 QC Inspections across approved POs (mix of partial receipt, full receipt, and QC partial rejection to quarantine)
        $approvedPos = collect($purchaseOrders)->filter(fn (PurchaseOrder $po) => $po->status === PurchaseOrder::STATUS_APPROVED)->values();
        for ($g = 0; $g < 10; $g++) {
            $targetPo = $approvedPos[$g % $approvedPos->count()]->fresh('items');
            $grnLines = [];
            $qcModes = [];
            foreach ($targetPo->items as $lIdx => $poItem) {
                $rem = $poItem->remainingQty();
                if ($rem <= 0) {
                    continue;
                }
                // Partial receive on half of GRNs to keep real Open Commitments in Cost Control
                $recv = ($g % 2 === 0) ? round($rem * 0.6, 3) : $rem;
                if ($recv > 0) {
                    $grnLines[] = [
                        'purchase_order_item_id' => $poItem->id,
                        'qty_received_raw' => $recv,
                    ];
                    $qcModes[] = ['qty' => $recv, 'index' => $lIdx];
                }
            }
            if (empty($grnLines)) {
                continue;
            }

            $grn = $procurementService->receiveGoods($targetPo, [
                'tanggal' => now()->subDays(5 - ($g % 5))->toDateString(),
                'surat_jalan_no' => sprintf('SJ-SUP-%04d', 100 + $g),
                'notes' => "Penerimaan tahap ke-" . ($g + 1) . " untuk {$targetPo->no_po}",
            ], $grnLines, $gudang);

            $qcItemResults = [];
            foreach ($grn->items as $giIdx => $grnItem) {
                $raw = (float) $grnItem->qty_received_raw;
                if ($g === 3 && $giIdx === 0 && $raw >= 2) {
                    // Partial QC rejection -> quarantined stock (Rule #6)
                    $rej = 2.0;
                    $acc = round($raw - $rej, 3);
                    $qcItemResults[$grnItem->id] = [
                        'qty_accepted' => $acc,
                        'qty_rejected' => $rej,
                        'finding_notes' => '2 unit mengalami cacat fisik saat pengiriman, dikarantina untuk klaim retur vendor.',
                    ];
                } elseif ($g === 7 && $giIdx === 0) {
                    // Full item rejection -> quarantined stock
                    $qcItemResults[$grnItem->id] = [
                        'qty_accepted' => 0,
                        'qty_rejected' => $raw,
                        'finding_notes' => 'Mutu tidak sesuai spesifikasi teknis kontrak (dikarantina).',
                    ];
                } else {
                    $qcItemResults[$grnItem->id] = [
                        'qty_accepted' => $raw,
                        'qty_rejected' => 0,
                        'finding_notes' => 'Lolos inspeksi dimensi, label, dan kualitas visual.',
                    ];
                }
            }

            $procurementService->postQcInspection($grn, [
                'tanggal' => now()->subDays(4 - ($g % 4))->toDateString(),
                'notes' => "Hasil Pemeriksaan QC Mutu Lapangan {$grn->no_grn}",
            ], $qcItemResults, $hse);
        }

        // 11. Heavy Equipment: 10 Categories, 12 Equipments, 10 Assignments, 10 Rentals, 14 Operation Logs, 10 Maintenances
        $eqCatNames = [
            ['nama' => 'Hydraulic Excavator', 'deskripsi' => 'Alat gali & muat tanah kapasitas 20-30 Ton'],
            ['nama' => 'Bulldozer', 'deskripsi' => 'Peralatan kupas lahan & dorong material cut and fill'],
            ['nama' => 'Vibratory Compactor Roller', 'deskripsi' => 'Pemadat tanah & perkerasan aspal 10-12 Ton'],
            ['nama' => 'Dump Truck', 'deskripsi' => 'Angkutan material timbunan & agregat 20 m3'],
            ['nama' => 'Motor Grader', 'deskripsi' => 'Pembentukan elevasi & kemiringan badan jalan'],
            ['nama' => 'Mobile Crane', 'deskripsi' => 'Pengangkatan balok girder jembatan & baja struktur'],
            ['nama' => 'Wheel Loader', 'deskripsi' => 'Loading agregat, pasir, dan split ke dump truck'],
            ['nama' => 'Concrete Mixer Truck', 'deskripsi' => 'Pengangkutan & pengadukan beton ready mix'],
            ['nama' => 'Bored Pile Drilling Rig', 'deskripsi' => 'Alat pengeboran pondasi tiang jembatan & gedung'],
            ['nama' => 'Dewatering Pump & Generator', 'deskripsi' => 'Pompa kuras galian drainase & genset site'],
        ];
        $eqCats = [];
        foreach ($eqCatNames as $ec) {
            $eqCats[] = EquipmentCategory::firstOrCreate(['nama' => $ec['nama']], ['deskripsi' => $ec['deskripsi']]);
        }

        $equipSpecs = [
            ['kode' => 'ALT-EXC-01', 'nama' => 'Excavator Komatsu PC200-8 #01', 'cat' => 0, 'merk' => 'Komatsu', 'model' => 'PC200-8MO', 'thn' => 2022, 'serial' => 'KMT-PC200-8812', 'own' => 'owned', 'hr' => 385000, 'dr' => 3000000, 'hm' => 1420.50],
            ['kode' => 'ALT-EXC-02', 'nama' => 'Excavator CAT 320 Next Gen #02', 'cat' => 0, 'merk' => 'Caterpillar', 'model' => '320GC', 'thn' => 2023, 'serial' => 'CAT-320-9011', 'own' => 'owned', 'hr' => 410000, 'dr' => 3200000, 'hm' => 980.00],
            ['kode' => 'ALT-DZ-03',  'nama' => 'Bulldozer Komatsu D65P-12', 'cat' => 1, 'merk' => 'Komatsu', 'model' => 'D65P-12', 'thn' => 2021, 'serial' => 'KMT-D65-4421', 'own' => 'owned', 'hr' => 450000, 'dr' => 3500000, 'hm' => 2150.00],
            ['kode' => 'ALT-VBR-04', 'nama' => 'Vibro Roller Sakai SV512D', 'cat' => 2, 'merk' => 'Sakai', 'model' => 'SV512D', 'thn' => 2022, 'serial' => 'SK-512-7730', 'own' => 'owned', 'hr' => 295000, 'dr' => 2350000, 'hm' => 1180.00],
            ['kode' => 'ALT-DT-05',  'nama' => 'Dump Truck Hino FM260JD #01', 'cat' => 3, 'merk' => 'Hino', 'model' => 'FM260JD', 'thn' => 2023, 'serial' => 'D 9104 TAS', 'own' => 'owned', 'hr' => 225000, 'dr' => 1800000, 'hm' => 3100.00],
            ['kode' => 'ALT-DT-06',  'nama' => 'Dump Truck Hino FM260JD #02', 'cat' => 3, 'merk' => 'Hino', 'model' => 'FM260JD', 'thn' => 2023, 'serial' => 'D 9105 TAS', 'own' => 'owned', 'hr' => 225000, 'dr' => 1800000, 'hm' => 2890.00],
            ['kode' => 'ALT-MGR-07', 'nama' => 'Motor Grader Komatsu GD535-5', 'cat' => 4, 'merk' => 'Komatsu', 'model' => 'GD535-5', 'thn' => 2021, 'serial' => 'KMT-GD535-3301', 'own' => 'owned', 'hr' => 430000, 'dr' => 3400000, 'hm' => 1640.00],
            ['kode' => 'ALT-CRN-08', 'nama' => 'Mobile Crane Tadano GR-500EX', 'cat' => 5, 'merk' => 'Tadano', 'model' => 'GR-500EX', 'thn' => 2020, 'serial' => 'TDN-500-2218', 'own' => 'vendor_rented', 'hr' => 650000, 'dr' => 5200000, 'hm' => 1910.00],
            ['kode' => 'ALT-WL-09',  'nama' => 'Wheel Loader SDLG L956F', 'cat' => 6, 'merk' => 'SDLG', 'model' => 'L956F', 'thn' => 2022, 'serial' => 'SDLG-956-6102', 'own' => 'owned', 'hr' => 310000, 'dr' => 2450000, 'hm' => 1325.00],
            ['kode' => 'ALT-CMX-10', 'nama' => 'Concrete Mixer Hino FM260JM', 'cat' => 7, 'merk' => 'Hino', 'model' => 'FM260JM', 'thn' => 2022, 'serial' => 'D 9208 TAS', 'own' => 'vendor_rented', 'hr' => 275000, 'dr' => 2200000, 'hm' => 2050.00],
            ['kode' => 'ALT-DRL-11', 'nama' => 'Drilling Rig SANY SR220C', 'cat' => 8, 'merk' => 'SANY', 'model' => 'SR220C', 'thn' => 2021, 'serial' => 'SNY-220-5091', 'own' => 'vendor_rented', 'hr' => 780000, 'dr' => 6200000, 'hm' => 1540.00],
            ['kode' => 'ALT-PMP-12', 'nama' => 'Dewatering Pump & Genset 60kVA', 'cat' => 9, 'merk' => 'Denyo', 'model' => 'DCA-60ESI', 'thn' => 2023, 'serial' => 'DNY-60-8841', 'own' => 'owned', 'hr' => 145000, 'dr' => 1100000, 'hm' => 860.00],
        ];
        $equipments = [];
        foreach ($equipSpecs as $eq) {
            $equipments[] = Equipment::firstOrCreate(['kode_alat' => $eq['kode']], [
                'nama' => $eq['nama'],
                'equipment_category_id' => $eqCats[$eq['cat']]->id,
                'merk' => $eq['merk'],
                'model' => $eq['model'],
                'tahun_buat' => $eq['thn'],
                'no_polisi_serial' => $eq['serial'],
                'ownership_type' => $eq['own'],
                'status' => Equipment::STATUS_AVAILABLE,
                'hourly_rate' => $eq['hr'],
                'daily_rate' => $eq['dr'],
                'hour_meter_current' => $eq['hm'],
            ]);
        }

        // 10 Equipment Assignments (strictly non-overlapping periods per equipment)
        $assignments = [];
        $operators = ['Ujang Hermawan', 'Cecep Suryadi', 'Maman Abdurrahman', 'Yadi Supriadi', 'Tatang Koswara'];
        for ($i = 0; $i < 10; $i++) {
            $eq = $equipments[$i]; // Equipments 0..9 each get 1 distinct assignment; 10..11 left free for outbound rental!
            $pr = $proyeks[$i % 9];
            $asgn = $equipmentService->assignToProject([
                'equipment_id' => $eq->id,
                'proyek_id' => $pr->id,
                'start_date' => now()->subDays(20 - $i)->toDateString(),
                'end_date' => now()->addDays(20 + $i)->toDateString(),
                'operator_name' => $operators[$i % count($operators)],
                'notes' => "Penugasan alat berat di {$pr->kode_proyek}",
            ], $equipCoord);
            $assignments[] = $asgn;

            // Complete 2 assignments so status completed also appears
            if ($i >= 8) {
                $equipmentService->completeAssignment($asgn, $equipCoord);
            }
        }

        // 10 Equipment Rentals (5 inbound_from_vendor + 5 outbound_to_client with non-overlapping windows)
        $rentals = [];
        for ($i = 0; $i < 10; $i++) {
            if ($i < 5) {
                // Inbound rental from vendor
                $eq = $equipments[7 + ($i % 4)]; // vendor_rented & pump
                $pr = $proyeks[$i % 9];
                $rentals[] = $equipmentService->createRental([
                    'direction' => EquipmentRental::DIRECTION_INBOUND_VENDOR,
                    'proyek_id' => $pr->id,
                    'supplier_id' => $suppliers[($i + 5) % count($suppliers)]->id,
                    'equipment_id' => $eq->id,
                    'start_date' => now()->subDays(15 - $i * 2)->toDateString(),
                    'end_date' => now()->addDays(15 + $i * 2)->toDateString(),
                    'rate_type' => $i % 2 === 0 ? 'daily' : 'monthly',
                    'rate_amount' => $i % 2 === 0 ? $eq->daily_rate : round((float) $eq->daily_rate * 22, 2),
                    'notes' => "Sewa alat berat eksternal mendukung {$pr->kode_proyek}",
                ], $equipCoord);
            } else {
                // Outbound rental to external client using non-overlapping dates / free equipments 8,9,10,11
                $eqIdx = 8 + (($i - 5) % 4); // Equipments 8,9 have completed assignments above; 10,11 have none!
                $eq = $equipments[$eqIdx];
                // Place outbound dates safely AFTER any assignment window for eq 8,9, or current for eq 10,11
                $offsetStart = ($eqIdx < 10) ? 35 + ($i * 15) : -5 + (($i - 5) * 20);
                $rentals[] = $equipmentService->createRental([
                    'direction' => EquipmentRental::DIRECTION_OUTBOUND_CLIENT,
                    'proyek_id' => $proyeks[9]->id,
                    'client_name' => $i % 2 === 0 ? 'PT Wijaya Infrastruktur KSO' : 'PT Bandung Karya Mandiri',
                    'equipment_id' => $eq->id,
                    'start_date' => now()->addDays($offsetStart)->toDateString(),
                    'end_date' => now()->addDays($offsetStart + 12)->toDateString(),
                    'rate_type' => 'daily',
                    'rate_amount' => round((float) $eq->daily_rate * 1.15, 2),
                    'notes' => 'Sewa outbound armada PT Tagamon Artha Selaras ke pihak ketiga',
                ], $equipCoord);
            }
        }

        // 14 Equipment Operation Logs (valid HM start -> end, <= 24h/day)
        for ($i = 0; $i < 14; $i++) {
            $eq = $equipments[$i % 10]->fresh();
            $hmStart = (float) $eq->hour_meter_current;
            $opHours = 6.5 + ($i % 3); // 6.5 .. 8.5 hours
            $hmEnd = round($hmStart + $opHours, 2);
            $asgn = $assignments[$i % count($assignments)];

            $equipmentService->recordOperationLog([
                'equipment_id' => $eq->id,
                'assignment_id' => $asgn->id,
                'proyek_id' => $asgn->proyek_id,
                'tanggal' => now()->subDays(13 - $i)->toDateString(),
                'hm_start' => $hmStart,
                'hm_end' => $hmEnd,
                'idle_hours' => 1.0,
                'fuel_used_liter' => round($opHours * 18.5, 2),
                'operator_name' => $asgn->operator_name,
                'notes' => 'Pekerjaan galian, pemadatan & hauling harian sesuai target',
            ], $equipCoord);
        }

        // 10 Equipment Maintenances (7 completed, 2 in_progress, 1 scheduled)
        for ($i = 0; $i < 10; $i++) {
            $eq = $equipments[$i % count($equipments)];
            $status = $i < 7 ? 'completed' : ($i < 9 ? 'in_progress' : 'scheduled');
            $maint = $equipmentService->recordMaintenance([
                'equipment_id' => $eq->id,
                'tipe' => $i % 3 === 0 ? 'corrective' : 'preventive',
                'tanggal_mulai' => now()->subDays(18 - $i)->toDateString(),
                'tanggal_selesai' => $status === 'completed' ? now()->subDays(16 - $i)->toDateString() : null,
                'biaya' => 2500000 + ($i * 450000),
                'vendor_name' => $i % 2 === 0 ? 'Workshop Internal TAS Gedebage' : 'PT United Tractors Service',
                'status' => $status === 'scheduled' ? 'scheduled' : 'in_progress',
                'deskripsi' => $i % 3 === 0 ? 'Penggantian seal silinder boom & selang hidrolik bertekanan tinggi' : 'Servis berkala 500 HM: ganti oli mesin, filter solar & hidrolik',
            ], $equipCoord);

            if ($status === 'completed') {
                $equipmentService->completeMaintenance($maint, $equipCoord);
            }
        }

        // 12. Execution, Quality & HSE: 12 Daily Reports, 11 Progress Verifications, 10 HSE Inspections, 10 NCRs
        $verifiedReports = [];
        for ($i = 0; $i < 12; $i++) {
            $pr = $proyeks[$i % 9];
            $wbs = $wbsMap[$pr->id][2];
            $boq = $boqMap[$pr->id][2];
            $task = $taskMap[$pr->id][1] ?? null;

            $dr = $executionService->createDailyReport([
                'proyek_id' => $pr->id,
                'tanggal' => now()->subDays(14 - $i)->toDateString(),
                'cuaca' => ['cerah', 'berawan', 'hujan_ringan', 'cerah'][$i % 4],
                'tenaga_kerja_count' => 18 + ($i * 2),
                'ringkasan_pekerjaan' => "Pelaksanaan {$wbs->nama} pada {$pr->kode_proyek} berjalan lancar sesuai gambar kerja.",
                'kendala' => $i % 4 === 2 ? 'Hujan gerimis sore hari selama 45 menit memperlambat pemadatan' : 'Tidak ada kendala berarti.',
            ], [[
                'wbs_item_id' => $wbs->id,
                'boq_item_id' => $boq->id,
                'project_task_id' => $task?->id,
                'uraian_aktivitas' => 'Realisasi harian ' . $boq->uraian,
                'volume_harian' => 12.5 + $i,
                'satuan' => $boq->satuan,
            ]], $site);

            if ($i < 11) {
                $dr = $executionService->submitDailyReport($dr, $site);
            }
            if ($i < 9) {
                $dr = $executionService->verifyDailyReport($dr, 'verified', 'Volume & jumlah pekerja terverifikasi di lapangan.', $pm);
                $verifiedReports[] = $dr;
            }
        }

        $approvedProgressList = [];
        for ($i = 0; $i < 11; $i++) {
            $pr = $proyeks[$i % 9];
            $wbs = $wbsMap[$pr->id][2];
            $boq = $boqMap[$pr->id][2];
            $daily = $verifiedReports[$i % count($verifiedReports)];
            if ($daily->proyek_id !== $pr->id) {
                $daily = collect($verifiedReports)->firstWhere('proyek_id', $pr->id) ?? $verifiedReports[0];
            }

            $pv = $executionService->submitProgressVerification([
                'proyek_id' => $pr->id,
                'wbs_item_id' => $wbs->id,
                'boq_item_id' => $boq->id,
                'daily_report_id' => $daily->proyek_id === $pr->id ? $daily->id : null,
                'periode_akhir' => now()->subDays(10 - $i)->toDateString(),
                'volume_periode' => round((float) $boq->volume_kontrak * (0.12 + ($i % 3) * 0.05), 3),
                'catatan' => "Opname progres fisik periode ke-" . ($i + 1) . " ({$pr->kode_proyek})",
            ], $site);

            if ($i < 9) {
                $pv = $executionService->approveProgressVerification($pv, 'approved', 'Disetujui sesuai opname bersama konsultan pengawas.', $pm);
                $approvedProgressList[] = $pv;
            }
        }

        $hseInspections = [];
        for ($i = 0; $i < 10; $i++) {
            $pr = $proyeks[$i % 10];
            $hseStatus = $i < 6 ? 'safe' : ($i < 9 ? 'needs_attention' : 'critical');
            $hseInsp = $executionService->recordHseInspection([
                'proyek_id' => $pr->id,
                'tanggal' => now()->subDays(12 - $i)->toDateString(),
                'lokasi_area' => 'Zona Kerja Utama ' . $pr->lokasi,
                'status' => $hseStatus,
                'ringkasan' => $hseStatus === 'safe'
                    ? 'Seluruh pekerja memakai APD lengkap, rambu K3 & barikade galian terpasang baik.'
                    : 'Ditemukan pelanggaran ringan/sedang pada kelengkapan APD atau proteksi tepi galian.',
            ], [[
                'kategori_temuan' => $i % 2 === 0 ? 'APD & Alat Pelindung' : 'Proteksi Galian & Rambu',
                'deskripsi' => $hseStatus === 'safe' ? 'Kepatuhan APD > 98% saat toolbox meeting pagi' : 'Perlu penambahan safety line pada tepi lereng cut & fill',
                'tingkat_risiko' => $hseStatus === 'critical' ? 'high' : ($hseStatus === 'needs_attention' ? 'medium' : 'low'),
                'tindakan_perbaikan' => 'Sudah dilakukan briefing ulang dan pemasangan safety barrier tambahan',
            ]], $hse);
            $hseInspections[] = $hseInsp;
        }

        $ncrList = [];
        for ($i = 0; $i < 10; $i++) {
            $pr = $proyeks[$i % 10];
            $ncr = $executionService->createNcr([
                'proyek_id' => $pr->id,
                'source_type' => $hseInspections[$i]->getMorphClass(),
                'source_id' => $hseInspections[$i]->id,
                'judul' => 'NCR #' . ($i + 1) . ' - ' . ($i % 2 === 0 ? 'Deviasi Slump/Kepadatan Lapisan' : 'Ketidaksesuaian Proteksi Lereng / Drainase'),
                'severity' => ['minor', 'major', 'critical'][$i % 3],
                'temuan' => "Ditemukan deviasi teknis lapangan pada paket kerja {$pr->kode_proyek} saat inspeksi quality & safety.",
                'tindakan_korektif' => 'Dilakukan pemadatan ulang / perbaikan mutu & dokumentasi uji ulang.',
                'target_selesai' => now()->addDays(7 + $i)->toDateString(),
            ], $hse);

            if ($i < 4) {
                $ncr = $executionService->updateNcrStatus($ncr, 'verified', 'Perbaikan telah diuji ulang dan memenuhi syarat mutu SNI.', $pm);
            } elseif ($i < 7) {
                $ncr = $executionService->updateNcrStatus($ncr, 'closed', 'Pekerjaan perbaikan selesai, menunggu verifikasi akhir PM.', $hse);
            } elseif ($i < 9) {
                $ncr = $executionService->updateNcrStatus($ncr, 'in_progress', 'Sedang dalam proses rework tim pelaksana.', $site);
            }
            $ncrList[] = $ncr;
        }

        // 13. Finance & Cost Control: 10 Cost Codes, 12 AP Invoices, 10 AP Payments, 11 AR Billings, 10 AR Receipts
        $costCodesInput = [
            ['kode' => 'MAT-STR', 'nama' => 'Material Struktur, Beton & Besi', 'kategori' => 'material'],
            ['kode' => 'MAT-ASP', 'nama' => 'Material Aspal, Agregat & Jalan', 'kategori' => 'material'],
            ['kode' => 'MAT-DRN', 'nama' => 'Material Precast Drainase & Geotekstil', 'kategori' => 'material'],
            ['kode' => 'LAB-SIP', 'nama' => 'Upah Tenaga Kerja & Mandor Sipil', 'kategori' => 'labor'],
            ['kode' => 'LAB-FIN', 'nama' => 'Upah Finishing & Infrastruktur', 'kategori' => 'labor'],
            ['kode' => 'EQP-HEV', 'nama' => 'Operasional & BBM Alat Berat Sendiri', 'kategori' => 'equipment'],
            ['kode' => 'EQP-RNT', 'nama' => 'Sewa Alat Berat Eksternal', 'kategori' => 'equipment'],
            ['kode' => 'SUB-ASP', 'nama' => 'Subkontraktor Pengaspalan & Uji Lab', 'kategori' => 'subcon'],
            ['kode' => 'OVH-HSE', 'nama' => 'Biaya Keselamatan K3 & Lingkungan', 'kategori' => 'overhead'],
            ['kode' => 'OVH-ADM', 'nama' => 'Operasional Direksi Keet & Administrasi Proyek', 'kategori' => 'overhead'],
        ];
        $costCodes = [];
        foreach ($costCodesInput as $cc) {
            $costCodes[] = CostCode::firstOrCreate(['kode' => $cc['kode']], $cc);
        }

        // 12 AP Invoices (4 PO-linked, 3 Inbound-Rental-linked, 5 non-PO/non-rental Subcon/Labor/Overhead)
        $apInvoices = [];
        $inboundRentals = collect($rentals)->where('direction', EquipmentRental::DIRECTION_INBOUND_VENDOR)->values();

        for ($i = 0; $i < 12; $i++) {
            if ($i < 4 && isset($approvedPos[$i])) {
                $po = $approvedPos[$i];
                $apInvoices[] = $financeService->createApInvoice([
                    'supplier_id' => $po->supplier_id,
                    'proyek_id' => $po->proyek_id,
                    'purchase_order_id' => $po->id,
                    'cost_code_id' => $costCodes[$i % 3]->id,
                    'tanggal' => now()->subDays(12 - $i)->toDateString(),
                    'jatuh_tempo' => now()->addDays(18 + $i)->toDateString(),
                    'total_amount' => round((float) $po->total_amount * 0.55, 2),
                    'notes' => "Tagihan Supplier PO {$po->no_po}",
                ], $finance);
            } elseif ($i < 7 && isset($inboundRentals[$i - 4])) {
                $rnt = $inboundRentals[$i - 4];
                $apInvoices[] = $financeService->createApInvoice([
                    'supplier_id' => $rnt->supplier_id,
                    'proyek_id' => $rnt->proyek_id,
                    'equipment_rental_id' => $rnt->id,
                    'cost_code_id' => $costCodes[6]->id,
                    'tanggal' => now()->subDays(10 - $i)->toDateString(),
                    'jatuh_tempo' => now()->addDays(20)->toDateString(),
                    'total_amount' => $rnt->estimated_total,
                    'notes' => "Tagihan Sewa Alat Vendor {$rnt->no_rental}",
                ], $finance);
            } else {
                // Non-PO/non-rental direct costs -> reflected as Actual Other in Cost Control without double-counting
                $pr = $proyeks[$i % 9];
                $apInvoices[] = $financeService->createApInvoice([
                    'supplier_id' => $suppliers[$i % count($suppliers)]->id,
                    'proyek_id' => $pr->id,
                    'cost_code_id' => $costCodes[[3, 4, 7, 8, 9][$i % 5]]->id,
                    'tanggal' => now()->subDays(8 - ($i % 5))->toDateString(),
                    'jatuh_tempo' => now()->addDays(14 + $i)->toDateString(),
                    'total_amount' => 45000000 + ($i * 12500000),
                    'notes' => "Tagihan Opname Upah / Subkon / Operasional {$pr->kode_proyek}",
                ], $finance);
            }
        }

        // 10 AP Payments (6 full paid, 4 partial)
        for ($i = 0; $i < 10; $i++) {
            $inv = $apInvoices[$i];
            $payAmt = $i < 6 ? (float) $inv->total_amount : round((float) $inv->total_amount * 0.5, 2);
            $financeService->recordApPayment($inv, [
                'tanggal_bayar' => now()->subDays(4 - ($i % 4))->toDateString(),
                'amount' => $payAmt,
                'metode' => ['transfer', 'giro', 'transfer', 'cash'][$i % 4],
                'referensi_bank' => 'BCA-TRX-' . (881200 + $i),
                'notes' => $i < 6 ? 'Pelunasan penuh tagihan vendor' : 'Pembayaran termin 50% tagihan vendor',
            ], $finance);
        }

        // 11 AR Billings (8 project progress termin billings + 3 outbound rental billings)
        $arBillings = [];
        $outboundRentals = collect($rentals)->where('direction', EquipmentRental::DIRECTION_OUTBOUND_CLIENT)->values();

        for ($i = 0; $i < 11; $i++) {
            if ($i < 8 && isset($approvedProgressList[$i])) {
                $pv = $approvedProgressList[$i];
                $pr = Proyek::findOrFail($pv->proyek_id);
                $arBillings[] = $financeService->createArBilling([
                    'proyek_id' => $pr->id,
                    'progress_verification_id' => $pv->id,
                    'client_name' => $pr->klien,
                    'tanggal' => now()->subDays(11 - $i)->toDateString(),
                    'jatuh_tempo' => now()->addDays(19 + $i)->toDateString(),
                    'nilai_bruto' => 450000000 + ($i * 75000000),
                    'tax_amount' => round((450000000 + ($i * 75000000)) * 0.11, 2),
                    'notes' => "Penagihan Termin Progres {$pv->no_opname_progres} ({$pr->kode_proyek})",
                ], $finance);
            } else {
                $rnt = $outboundRentals[($i - 8) % $outboundRentals->count()];
                $arBillings[] = $financeService->createArBilling([
                    'proyek_id' => $rnt->proyek_id,
                    'equipment_rental_id' => $rnt->id,
                    'client_name' => $rnt->client_name,
                    'tanggal' => now()->subDays(5)->toDateString(),
                    'jatuh_tempo' => now()->addDays(25)->toDateString(),
                    'nilai_bruto' => $rnt->estimated_total,
                    'retensi_amount' => 0,
                    'tax_amount' => round((float) $rnt->estimated_total * 0.11, 2),
                    'notes' => "Penagihan Sewa Alat Berat Outbound {$rnt->no_rental}",
                ], $finance);
            }
        }

        // 10 AR Receipts (6 full paid, 4 partial)
        for ($i = 0; $i < 10; $i++) {
            $bill = $arBillings[$i];
            $rcvAmt = $i < 6 ? (float) $bill->nilai_netto : round((float) $bill->nilai_netto * 0.6, 2);
            $financeService->recordArReceipt($bill, [
                'tanggal_terima' => now()->subDays(3 - ($i % 3))->toDateString(),
                'amount' => $rcvAmt,
                'metode' => $i % 3 === 0 ? 'giro' : 'transfer',
                'referensi_bank' => 'MDR-IN-' . (440100 + $i),
                'notes' => $i < 6 ? 'Penerimaan pelunasan termin klien' : 'Penerimaan cicilan pembayaran klien',
            ], $finance);
        }

        // 14. 12 Downloadable Documents attached across Projects, Contracts, POs, HSE & NCR
        $docSpecs = [
            ['entity' => $contracts[0], 'proyek_id' => $proyeks[0]->id, 'cat' => 'contract', 'title' => 'Dokumen Kontrak Induk KTR-TAS-01'],
            ['entity' => $contracts[1], 'proyek_id' => $proyeks[1]->id, 'cat' => 'contract', 'title' => 'Dokumen Kontrak Land Development Cimahi'],
            ['entity' => $contracts[2], 'proyek_id' => $proyeks[2]->id, 'cat' => 'contract', 'title' => 'Kontrak Infrastruktur Jembatan Ciwidey'],
            ['entity' => $proyeks[0], 'proyek_id' => $proyeks[0]->id, 'cat' => 'drawing', 'title' => 'Shop Drawing Struktur Pondasi & Kolom'],
            ['entity' => $proyeks[2], 'proyek_id' => $proyeks[2]->id, 'cat' => 'drawing', 'title' => 'As-Built & Shop Drawing Abutment Jembatan'],
            ['entity' => $proyeks[4], 'proyek_id' => $proyeks[4]->id, 'cat' => 'lab_test', 'title' => 'Hasil Uji Marshall & Kepadatan CBR Jalan'],
            ['entity' => $proyeks[6], 'proyek_id' => $proyeks[6]->id, 'cat' => 'engineering', 'title' => 'Laporan Geoteknik & Stabilitas Lereng Dago'],
            ['entity' => $purchaseOrders[0], 'proyek_id' => $purchaseOrders[0]->proyek_id, 'cat' => 'procurement', 'title' => 'Salinan Resmi Purchase Order ' . $purchaseOrders[0]->no_po],
            ['entity' => $purchaseOrders[1], 'proyek_id' => $purchaseOrders[1]->proyek_id, 'cat' => 'procurement', 'title' => 'Berita Acara & Surat Jalan ' . $purchaseOrders[1]->no_po],
            ['entity' => $hseInspections[0], 'proyek_id' => $hseInspections[0]->proyek_id, 'cat' => 'hse', 'title' => 'Checklist Inspeksi K3 Harian ' . $hseInspections[0]->no_hse],
            ['entity' => $ncrList[0], 'proyek_id' => $ncrList[0]->proyek_id, 'cat' => 'quality', 'title' => 'Laporan Penyelesaian & Foto Perbaikan ' . $ncrList[0]->no_ncr],
            ['entity' => $proyeks[9], 'proyek_id' => $proyeks[9]->id, 'cat' => 'equipment', 'title' => 'Berita Acara Mobilisasi Armada Alat Berat'],
        ];

        foreach ($docSpecs as $idx => $ds) {
            $fileName = sprintf('TAS-DOC-%02d.txt', $idx + 1);
            $path = 'documents/demo/' . $fileName;
            $content = "PT TAGAMON ARTHA SELARAS - INTEGRATED CONSTRUCTION MANAGEMENT SYSTEM\n"
                . "Judul Dokumen : {$ds['title']}\n"
                . "Kategori      : {$ds['cat']}\n"
                . "Tanggal Cetak : " . now()->toDateTimeString() . "\n"
                . "Referensi     : DEMO-ICMS-" . ($idx + 1) . "\n";

            Storage::disk('local')->put($path, $content);

            $doc = Document::create([
                'documentable_type' => $ds['entity']->getMorphClass(),
                'documentable_id' => $ds['entity']->id,
                'proyek_id' => $ds['proyek_id'],
                'title' => $ds['title'],
                'category' => $ds['cat'],
                'file_path' => $path,
                'original_name' => $fileName,
                'mime_type' => 'text/plain',
                'file_size' => strlen($content),
                'uploaded_by' => $pm->id,
            ]);

            $auditService->log('document.uploaded', $doc, null, [
                'title' => $doc->title,
                'category' => $doc->category,
            ], $doc->proyek_id, $pm);
        }

        $this->command?->info('IcmsComprehensiveDemoSeeder berhasil mengisi contoh data lengkap (>= 10 data per fitur) di semua 8 domain ICMS.');
    }
}
