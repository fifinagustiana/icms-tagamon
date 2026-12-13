# Integrated Construction Management System (ICMS)
## PT Tagamon Artha Selaras — Bandung, Jawa Barat

Sistem Informasi Manajemen Konstruksi Terintegrasi (**ICMS**) yang dikembangkan dari aplikasi existing *Sistem Informasi Manajemen Logistik Material* menjadi platform operasional proyek konstruksi sipil, general contractor, dan penyewaan alat berat menggunakan pendekatan **Modular Monolith** di atas **Laravel 12**.

---

## Ringkasan Fitur & 8 Domain Bisnis

Aplikasi ini mempertahankan seluruh fitur logistik material yang sudah ada (*Authentication, Dashboard, Master Material, Kategori Material, Supplier, Master Proyek, Material Masuk/Keluar, Monitoring Stok, Low Stock Notification, Laporan PDF & Excel*) dan mengintegrasikannya ke dalam 8 domain utama:

1. **Core System & Enterprise Access** (`/core/*`)  
   RBAC (9 role, 39 permission), PBAC (`project_users`), Approval Workflow Engine multi-tahap (`MaterialRequest`, `PurchaseOrder`, `BudgetVersion`, `ContractAddendum`), Audit Trail, dan Manajemen Dokumen proyek.
2. **Project & Contract Management** (`/data-proyek`, `/contracts/*`, `/milestones/*`)  
   Manajemen proyek konstruksi (civil, earthwork, cut & fill, road, drainage, retaining wall, bridge, land development, equipment rental), kontrak terkunci setelah aktif, addendum resmi via approval, dan milestone proyek.
3. **Engineering, BOQ, RAB & Scheduling** (`/engineering/*`)  
   WBS hierarkis, BOQ per item pekerjaan, RAB dengan kontrol versi (*draft -> approved -> superseded* saat revisi), dan penjadwalan Gantt Chart beserta pencegahan *circular dependency*.
4. **Logistics & Multi-Warehouse Management** (`/logistics/*`, `/material-masuk`, `/material-keluar`, `/stok-material`)  
   Gudang pusat & gudang proyek (`central`/`site`), pemisahan `qty_on_hand`, `qty_reserved`, dan `qty_quarantine`, Inventory Ledger (*append-only*), Stock Reservation, Material Issue, Material Return, Stock Opname, serta Reversal transaksi (tanpa hapus permanen transaksi `posted`).
5. **Procurement Management** (`/procurement/*`)  
   Alur pengadaan lengkap: Material Request (MR) -> Purchase Requisition (PR) -> Perbandingan Supplier Quotation -> Purchase Order (PO) -> Partial Goods Receipt (GRN) -> QC Inspection (barang lolos masuk stok usable sesuai harga PO; barang ditolak masuk karantina).
6. **Heavy Equipment & Fleet Rental** (`/equipment`, `/equipment/operations`)  
   Master & kategori alat berat, penugasan proyek & penyewaan (*inbound* dari vendor maupun *outbound* ke klien) dengan proteksi anti-bentrok jadwal, pencatatan Hour Meter harian (batas 24 jam/hari), serta pemeliharaan alat (*preventive/corrective*).
7. **Project Execution, Quality & HSE** (`/execution/*`)  
   Daily Report lapangan, verifikasi progres fisik resmi (berbasis Daily Report terverifikasi yang otomatis memperbarui progres task & proyek), Inspeksi K3/HSE beserta temuan, dan Non-Conformance Report (NCR).
8. **Finance, Cost Control & Executive Reporting** (`/finance/*`, `/dashboard`, `/laporan`)  
   Cost Control **Budget vs Open Commitment vs Actual Cost** per proyek & kategori biaya tanpa *double-counting*, Accounts Payable (AP Invoice & Payment), Accounts Receivable (AR Billing berbasis progres `approved` / sewa outbound dengan perhitungan retensi otomatis), ekspor PDF & Excel, serta Executive Portfolio Summary di Dashboard.

---

## Teknologi Stack

- **Backend**: PHP 8.4 (`^8.2`), Laravel 12.x, Modular Monolith (Controllers, Domain Models, Domain Services, Form Requests, Policies)
- **Database**: MySQL 8.x (InnoDB Engine)
- **Frontend**: Blade, Tailwind CSS, Vite, Alpine.js, Chart.js
- **Reporting**: `barryvdh/laravel-dompdf` (PDF), `maatwebsite/excel` (Excel `.xlsx`)
- **Testing**: PHPUnit 11 (`php artisan test`)

---

## Cara Menjalankan Project (Instalasi Lokal)

### 1. Prasyarat
Pastikan di komputer sudah terpasang:
- PHP `>= 8.2` (disarankan PHP 8.4) dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`/`zip`
- Composer
- Node.js & NPM
- MySQL 8.x (misalnya via Laragon / MySQL Server lokal)

### 2. Konfigurasi Environment & Database
1. Salin file `.env.example` menjadi `.env` (jika belum ada):
   ```bash
   cp .env.example .env
   ```
2. Pastikan konfigurasi database pada `.env` sesuai dengan MySQL lokal Anda:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=aplikasi_logistik
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Buat dua database di MySQL (satu untuk aplikasi utama, satu untuk automated testing sesuai [phpunit.xml](phpunit.xml)):
   ```sql
   CREATE DATABASE IF NOT EXISTS aplikasi_logistik;
   CREATE DATABASE IF NOT EXISTS aplikasi_logistik_test;
   ```

### 3. Instalasi Dependensi, Migrasi & Data Awal
Jalankan perintah berikut di direktori project:
```bash
composer install
npm install
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
```
> **Catatan**: `php artisan db:seed` akan menjalankan `RolePermissionSeeder`, `RealDataSeeder`, `EnterpriseDemoUserSeeder`, dan `IcmsComprehensiveDemoSeeder` sehingga seluruh fitur sudah terisi contoh data siap pakai (>= 10 data per modul utama).

### 4. Menjalankan Server Aplikasi
Anda dapat menjalankan mode development menggunakan dua terminal (atau memakai `composer dev`):

- **Opsi A — Development Mode (Recommended saat pengembangan)**:
  - Terminal 1 (Server Laravel):
    ```bash
    php artisan serve --host=127.0.0.1 --port=8000
    ```
  - Terminal 2 (Vite Asset Bundler):
    ```bash
    npm run dev
    ```
- **Opsi B — Production Build Assets** (tanpa perlu terminal `npm run dev` terus menyala):
  ```bash
  npm run build
  php artisan serve --host=127.0.0.1 --port=8000
  ```

Buka browser dan akses: **`http://127.0.0.1:8000`**

---

## Akun Demo Tersedia

Seluruh akun demo di bawah ini menggunakan password: **`password`**

| Role | Email | Cakupan Akses Utama |
| :--- | :--- | :--- |
| **Super Admin** | `admin@gmail.com` | Akses penuh seluruh modul, manajemen user/role, dan seluruh proyek |
| **Project Director** | `director@tagamon.co.id` | Visibilitas seluruh proyek, Executive Dashboard, dan approval tingkat akhir |
| **Project Manager** | `pm@tagamon.co.id` / `pm2@tagamon.co.id` | Manajemen proyek ditugaskan, kontrak/addendum, engineering, verifikasi laporan & progres, approval level 1 |
| **Site Engineer** | `site@tagamon.co.id` / `site2@tagamon.co.id` | WBS/BOQ/RAB/Gantt, Material Request, Daily Report, Opname Progres, HSE |
| **Warehouse Admin** | `gudang@tagamon.co.id` | Multi-gudang, stok, reservasi, material issue/return, stock opname, GRN, reversal |
| **Procurement Officer** | `procurement@tagamon.co.id` | Konversi MR->PR, Supplier Quotation, Purchase Order, penerimaan barang |
| **QC / HSE Officer** | `hse@tagamon.co.id` | Inspeksi QC penerimaan barang (karantina item reject), inspeksi HSE K3, dan NCR |
| **Equipment Coordinator** | `equipment@tagamon.co.id` | Master alat berat, penugasan proyek, sewa alat, log operasi Hour Meter, maintenance |
| **Finance & Cost Controller** | `finance@tagamon.co.id` | Cost Control (Budget vs Commitment vs Actual), Cost Codes, AP/AR, approval anggaran/PO |

> **Catatan Registrasi Mandiri (`/register`)**: Akun baru yang mendaftar melalui form `/register` otomatis berstatus non-aktif (`is_active = false`) hingga diaktifkan serta diberi role dan akses proyek oleh Super Admin di menu **Manajemen User** (`/core/users`).

---

## Panduan Singkat Cara Menggunakan Sistem (Alur Operasional)

Panduan penggunaan lengkap juga terdokumentasi di bagian alur bisnis pada [VRD.md](VRD.md). Secara ringkas, urutan kerja sistem dari awal hingga akhir proyek adalah sebagai berikut:

1. **Inisiasi Proyek & Kontrak** (`/data-proyek`)  
   Admin/PM membuat data proyek dan menugaskan anggota tim melalui `/core/users` (PBAC). Pada halaman detail proyek, buat **Kontrak Proyek** lalu klik **Aktivasi** (setelah aktif, perubahan kontrak wajib lewat **Addendum** dan disetujui di `/core/approvals`).
2. **Perencanaan Engineering** (`/engineering`)  
   Susun **WBS & BOQ**, lanjutkan penyusunan **RAB** pada tab *RAB & Anggaran*, lalu ajukan approval (**Finance -> Director**). Buat jadwal kerja di tab *Jadwal & Gantt Chart* lengkap dengan dependensi antar-pekerjaan.
3. **Pengadaan Material (Procurement -> QC -> Gudang)** (`/procurement/material-requests`, `/procurement/purchase-orders`, `/procurement/goods-receipts`)  
   - Site Engineer membuat **Material Request (MR)** dan melakukan *Submit* -> PM menyetujui di `/core/approvals`.
   - Procurement mengonversi MR menjadi **PR**, mencatat **Quotation** vendor pembanding, memilih quotation terbaik, lalu membuat dan mengajukan **Purchase Order (PO)** untuk approval berjenjang.
   - Saat barang tiba, Warehouse mencatat **Goods Receipt (GRN)** (bisa parsial). Stok belum bisa dipakai sebelum **QC Officer** memposting **QC Inspection** (barang lolos masuk stok usable, barang ditolak masuk karantina).
4. **Operasional Gudang & Distribusi Proyek** (`/logistics/*`, `/material-masuk`, `/material-keluar`)  
   - Lakukan **Stock Reservation** agar stok aman untuk WBS tertentu -> keluarkan material via **Material Issue** -> catat pengembalian sisa proyek via **Material Return** (`good` masuk stok layak pakai, `damaged` masuk karantina) -> lakukan **Stock Opname** berkala untuk menyamakan saldo fisik.
   - Transaksi yang sudah `posted` pada Material Masuk/Keluar tidak bisa dihapus permanen; gunakan tombol **Reversal** jika perlu koreksi.
5. **Manajemen Armada Alat Berat** (`/equipment`, `/equipment/operations`)  
   Daftarkan unit alat berat, lakukan **Penugasan Proyek** atau **Kontrak Sewa** (sistem menolak periode yang tumpang tindih), catat **Log Operasi Harian** (HM awal/akhir & solar), serta kelola jadwal **Maintenance**.
6. **Eksekusi Lapangan, Progres Fisik & K3/HSE** (`/execution/*`)  
   - Site Engineer membuat & men-submit **Daily Report** -> PM memverifikasi (`verified`).
   - Site Engineer mengajukan **Opname Progres Fisik** mengacu pada Daily Report terverifikasi -> PM menyetujui (`approved`), sehingga progres resmi proyek & task Gantt ikut ter-update.
   - QC/HSE mencatat **Inspeksi K3** dan membuka/menutup **NCR** jika ditemukan ketidaksesuaian mutu atau keselamatan.
7. **Cost Control, Tagihan & Pelaporan** (`/finance/*`, `/dashboard`, `/laporan`)  
   - Finance mencatat **AP Invoice & Pembayaran** vendor serta menerbitkan **AR Billing & Penerimaan Termin Klien** (otomatis menghitung retensi berdasarkan proyek).
   - Pantau **Budget vs Open Commitment vs Actual Cost** di `/finance/cost-control` dan unduh laporan PDF/Excel di `/finance/cost-control` maupun `/laporan`.

---

## Menjalankan Pengujian Otomatis

Aplikasi telah dilengkapi suite PHPUnit (Unit, Legacy Regression, Domain 1–8, dan End-to-End Cross-Domain Integration) yang terisolasi pada database `aplikasi_logistik_test`:

```bash
php artisan test
```

Atau jalankan subset pengujian tertentu, misalnya:
```bash
php artisan test --filter=FullSystemIntegrationTest
```

---

## Struktur Direktori Proyek

```text
Aplikasi-Logistik/
├── app/
│   ├── Domain/                 # Modular Monolith Domains (Models, Services, Contracts)
│   │   ├── Core/               # RBAC, PBAC, Approval Workflow, Audit Log, Documents
│   │   ├── Engineering/        # WBS, BOQ, RAB Versioning, Scheduling & Gantt
│   │   ├── Equipment/          # Fleet Master, Assignment, Rental, Op Log, Maintenance
│   │   ├── Execution/          # Daily Report, Progress Verification, HSE, NCR
│   │   ├── Finance/            # Cost Codes, Cost Control, AP/AR
│   │   ├── Logistics/          # Warehouses, Stocks, Ledger, Reservation, Issue/Return, Opname
│   │   ├── Procurement/        # MR, PR, Supplier Quotation, PO, GRN, QC Inspection
│   │   └── Project/            # Project Contracts, Addendums, Milestones
│   ├── Exports/                # Handler ekspor Excel (CostControlExport, LaporanMaterialExport)
│   ├── Http/
│   │   ├── Controllers/        # Controller per domain + controller legacy
│   │   ├── Middleware/         # CheckPermission, EnsureUserIsActive
│   │   └── Requests/           # Form Request validation
│   ├── Models/                 # Model inti/legacy (User, Proyek, Material, Supplier, dll.)
│   └── Policies/               # Kebijakan otorisasi proyek & immutability transaksi
├── database/
│   ├── migrations/             # 24 file migrasi (tabel legacy + 15 migrasi domain ICMS)
│   └── seeders/                # RolePermissionSeeder, RealDataSeeder, EnterpriseDemoUserSeeder, IcmsComprehensiveDemoSeeder
├── docs/                       # Dokumentasi Capstone, SRS, & Diagram terorganisir (lihat docs/README.md)
│   ├── capstone/               # Project Charter, Kontrak Kerja Tim, & WBS (.docx)
│   ├── diagrams/               # Diagram Draw.io & gambar PNG (AD, SD, Class, Usecase)
│   └── specs/                  # Dokumen SRS awal & final
├── resources/views/            # Blade views terstruktur per modul
├── routes/web.php              # Pemetaan rute aplikasi dengan proteksi auth, active.user & permission
├── tests/                      # Unit & Feature tests (Phase 0–8 + FullSystemIntegrationTest)
├── README.md                   # Panduan setup, cara menjalankan, & penggunaan sistem (file ini)
└── VRD.md                      # Vision and Requirements Document (v2.0 ICMS lengkap)
```

---

## Dokumentasi Terkait

- **[VRD.md](VRD.md)** — *Vision and Requirements Document (v2.0)*: spesifikasi lengkap 8 domain, 17 aturan bisnis kritis, ERD, alur sistem, dan matriks verifikasi.
- **[docs/README.md](docs/README.md)** — Indeks arsip dokumen Capstone, SRS, serta diagram UML/Draw.io.
