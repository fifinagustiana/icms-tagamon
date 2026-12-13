# VISION AND REQUIREMENTS DOCUMENT (VRD)
## Integrated Construction Management System (ICMS)
### PT Tagamon Artha Selaras — Bandung, Jawa Barat
**Mata Kuliah:** Capstone Project  
**Versi Dokumen:** 2.0  
**Tanggal Pembaruan:** 14 Desember 2026  
**Status Dokumen:** Final (Diimplementasikan & Terverifikasi)  

---

## 1. Informasi Dokumen

| Komponen | Keterangan |
| :--- | :--- |
| **Nama Sistem** | Integrated Construction Management System (ICMS) — PT Tagamon Artha Selaras |
| **Basis Aplikasi Awal** | Sistem Informasi Manajemen Logistik Material (seluruh fitur & 7 tabel legacy dipertahankan) |
| **Instansi / Perusahaan** | PT Tagamon Artha Selaras (Konstruksi Sipil, General Contractor, & Penyewaan Alat Berat) |
| **Platform** | Web Application (Responsive Desktop & Mobile Browser) |
| **Arsitektur** | Modular Monolith MVC + Domain Service Layer + Form Request + Policy/Permission + DB Transactions |
| **Backend Framework** | PHP 8.4 / Laravel 12.x |
| **Frontend Stack** | Blade Engine, Tailwind CSS, Vite, Alpine.js, Chart.js |
| **Database** | MySQL 8.x (InnoDB Engine dengan Foreign Key Constraints & Pessimistic Locking) |
| **Ekspor Dokumen** | PDF (`barryvdh/laravel-dompdf`), Excel (`maatwebsite/excel`) |
| **Aktor Utama** | Multi-Role Enterprise (9 Role RBAC + Akses Proyek PBAC) |

---

## 2. Latar Belakang & Vision Statement

**PT Tagamon Artha Selaras** adalah perusahaan konstruksi sipil, general contractor, dan penyewaan alat berat yang bergerak di bidang *Civil Construction, Earthwork, Cut and Fill, Land Development, Road Construction, Drainage Construction, Retaining Wall, Bridge Infrastructure, General Contractor,* dan *Heavy Equipment Rental*.

**ICMS PT Tagamon Artha Selaras** merupakan pengembangan bertahap dari sistem manajemen logistik material menjadi platform manajemen konstruksi terpadu lintas 8 domain bisnis tanpa merusak ataupun menghapus fungsi dan tabel existing (`users`, `kategori_materials`, `materials`, `suppliers`, `proyeks`, `material_masuks`, `material_keluars`). Sistem ini menyatukan tata kelola kontrak proyek, perencanaan teknik (WBS/BOQ/RAB/Gantt), rantai pengadaan (MR sampai QC), logistik multi-gudang dengan buku besar stok, operasi alat berat, verifikasi progres fisik serta K3/HSE/NCR, hingga pengendalian biaya (*Cost Control* tanpa *double-counting*) dan tagihan hutang/piutang (AP/AR).

---

## 3. Tujuan Sistem

1. **Integrasi Lintas 8 Domain Konstruksi**: Menghubungkan perencanaan teknik, pengadaan, gudang, alat berat, eksekusi lapangan, dan keuangan dalam satu aliran data proyek yang utuh.
2. **Kompatibilitas Penuh Sistem Eksisting**: Mempertahankan seluruh 12 fitur dan 7 tabel logistik material awal sekaligus menyambungkannya secara atomik ke `warehouses`, `inventory_ledgers`, dan `CostControlService`.
3. **Tata Kelola Akses Ketat (RBAC + PBAC)**: Membatasi setiap pengguna hanya pada hak menu sesuai perannya dan hanya pada proyek yang diotorisasi.
4. **Integritas Stok & Dokumen Finansial**: Menegakkan immutability transaksi `posted`, koreksi via `reversal`/penyesuaian, isolasi stok per gudang (`on_hand`, `reserved`, `quarantine`), serta snapshot harga historis.
5. **Pengendalian Biaya & Progres Akurat**: Menghitung progres resmi proyek murni dari pengukuran fisik terverifikasi serta menghitung *Budget vs Open Commitment vs Actual Cost* tanpa menghitung ganda komitmen dan realisasi.
6. **Auditability & Akuntabilitas Approval**: Menyediakan jejak audit (`audit_logs`) atas aksi kritikal dan alur persetujuan berjenjang lintas jabatan untuk dokumen strategis.

---

## 4. Aktor Sistem & Kontrol Akses (RBAC + PBAC)

Akses dikontrol melalui kombinasi **9 Role (`roles`)**, **39 Permission (`permissions`)**, dan penugasan proyek (**`project_users`**):

| Role Code | Nama Role | Kewenangan & Tanggung Jawab Utama |
| :--- | :--- | :--- |
| `super_admin` | Super Admin | Akses penuh seluruh modul, konfigurasi user/role/akses proyek, approval, audit log, dan dokumen lintas seluruh proyek. |
| `project_director` | Project Director | Visibilitas lintas seluruh proyek (`projects.view_all`), Executive Dashboard, aktivasi/approval akhir addendum kontrak, revisi RAB, PO bernilai besar, dan verifikasi eksekusi. |
| `project_manager` | Project Manager | Mengelola proyek yang ditugaskan, membuat kontrak & addendum, engineering, verifikasi Daily Report & opname progres fisik, dan approval tahap awal MR/PO/Addendum. |
| `site_engineer` | Site Engineer | Menyusun WBS, BOQ, RAB, Jadwal Gantt, mengajukan Material Request, mengisi Daily Report & pengajuan opname progres di proyeknya. |
| `warehouse_admin` | Warehouse Admin | Mengelola multi-gudang, stok, material masuk/keluar, reversal, reservasi stok, material issue/return, stock opname, dan pencatatan GRN. |
| `procurement_officer` | Procurement Officer | Mengelola supplier, konversi MR ke PR, pencatatan & pemilihan Supplier Quotation, penerbitan Purchase Order, dan inspeksi penerimaan. |
| `qc_hse_officer` | QC / HSE Officer | Menjalankan QC Inspection penerimaan GRN (memisahkan barang diterima vs karantina), inspeksi K3/HSE lapangan, serta pengelolaan & verifikasi NCR. |
| `equipment_coordinator` | Equipment Coordinator | Mengelola master & kategori alat berat, assignment proyek, kontrak sewa inbound/outbound, log operasi Hour Meter, dan maintenance armada. |
| `finance_controller` | Finance & Cost Controller | Visibilitas finansial lintas proyek, mengelola Cost Code, Cost Control PDF/Excel, AP Invoice/Payment, AR Billing/Receipt, serta approval kontrol anggaran RAB & PO. |

---

## 5. Cakupan Fitur & Kebutuhan Fungsional (Functional Requirements)

### 5.1 Fitur Eksisting yang Dipertahankan & Ditingkatkan (Legacy + Foundation)
- **FR-LEG-01 (Auth & Aktivasi)**: Registrasi publik (`/register`) membuat user non-aktif (`is_active = false`); middleware `active.user` memblokir login sebelum diaktifkan oleh Super Admin.
- **FR-LEG-02 (Dashboard & Executive Portfolio)**: Menampilkan KPI material harian, grafik arus material 7 hari (Chart.js), 5 peringatan stok kritis, progres fisik resmi proyek aktif, riwayat transaksi terkini, serta **Ringkasan Eksekutif ICMS** (kontrak aktif, budget, commitment, actual, AP/AR outstanding, alat aktif, approval pending, NCR terbuka).
- **FR-LEG-03 (Notifikasi Lonceng Global)**: View Composer membaca item material dengan `stok <= stok_minimum` secara real-time di topbar.
- **FR-LEG-04 (Master Data Legacy)**: Pengelolaan `materials`, `kategori_materials`, `suppliers`, dan `proyeks` dengan proteksi hapus relasional dan lock edit stok langsung.
- **FR-LEG-05 (Material Masuk/Keluar & Reversal)**: Pencatatan inbound/outbound terhubung ke gudang default atau pilihan gudang + snapshot `unit_price` & `total_price`; transaksi `posted` terkunci dari edit/delete dan dikoreksi via **Reversal** (`reversed_from_id`).
- **FR-LEG-06 (Laporan Material PDF & Excel)**: Filter rentang tanggal, tipe transaksi, proyek, dan `material_id` untuk ekspor DomPDF & Excel.

### 5.2 Domain 1 — Core System & Enterprise Access
- **FR-CORE-01 (Manajemen User & Role)**: CRUD user (`/core/users`), aktivasi akun, sinkronisasi role, manajemen role & matriks permission (`/core/roles`), serta assignment user ke proyek (`/core/users/{user}/projects`).
- **FR-CORE-02 (Approval Workflow Engine)**: Workflow dinamis berbasis `approval_workflows` dan `approval_steps` (dengan ambang nominal `min_amount`) untuk `MaterialRequest`, `PurchaseOrder`, `BudgetVersion`, dan `ContractAddendum`. Setiap aksi tercatat di `approval_actions`.
- **FR-CORE-03 (Audit Trail)**: Pencatatan otomatis (`audit_logs`) berisi aktor, `action`, `auditable_type/id`, `proyek_id`, `old_values`, `new_values`, `ip_address`.
- **FR-CORE-04 (Document Management)**: Unggah & unduh dokumen lampiran polymorphic ke berbagai entitas proyek dengan proteksi PBAC saat unduh.

### 5.3 Domain 2 — Project & Contract Management
- **FR-PRJ-01 (Metadata Proyek Konstruksi)**: `kode_proyek`, `klien`, `jenis_pekerjaan` (10 bidang usaha PT Tagamon Artha Selaras), `nilai_kontrak`, `retensi_persen`, dan `project_manager_id`.
- **FR-PRJ-02 (Kontrak Terkunci & Addendum)**: Kontrak `draft` yang diaktivasi menjadi `active` terkunci dari perubahan langsung. Perubahan nilai atau waktu wajib lewat `contract_addendums` dan approval. Nilai efektif proyek menghitung kontrak aktif ditambah addendum berstatus `approved`.
- **FR-PRJ-03 (Project Milestone)**: Pencatatan target tanggal, bobot persen, tanggal capai aktual, dan status (`pending`, `in_progress`, `achieved`, `delayed`).

### 5.4 Domain 3 — Engineering, BOQ, RAB & Scheduling
- **FR-ENG-01 (WBS & BOQ)**: Penyusunan struktur WBS hierarkis (`parent_id`) dan BOQ terhubung ke WBS serta master material dengan kalkulasi desimal (`volume_kontrak * harga_satuan`).
- **FR-ENG-02 (RAB Versioning)**: Pengelompokan item biaya (`material`, `labor`, `equipment`, `subcon`, `overhead`). RAB `approved` terkunci; revisi menyalin item ke versi baru (`parent_version_id`) dan mengubah versi lama menjadi `superseded` setelah revisi disetujui.
- **FR-ENG-03 (Project Scheduling & Gantt)**: Pengelolaan task jadwal (`planned_start`, `planned_end`, `bobot_rencana`, `progress_persen`) dan dependensi (`FS`, `SS`, `FF`) dengan validasi anti-*circular dependency*.

### 5.5 Domain 4 — Logistics & Multi-Warehouse Management
- **FR-LOG-01 (Multi-Warehouse & Isolasi Stok)**: Manajemen gudang `central` dan `site` (`warehouses`) beserta tabel saldo per gudang & material (`warehouse_stocks`: `qty_on_hand`, `qty_reserved`, `qty_quarantine`, `stok_minimum`).
- **FR-LOG-02 (Inventory Ledger)**: Pencatatan append-only setiap pergerakan stok (`inbound`, `outbound`, `reserve`, `release_reserve`, `issue`, `return`, `opname_adj`, `reversal`, `initial_balance`) dengan `balance_after` dan biaya historis.
- **FR-LOG-03 (Stock Reservation)**: Penguncian stok tersedia (`qty_on_hand - qty_reserved`) untuk proyek/WBS dan pelepasan sisa reservasi.
- **FR-LOG-04 (Material Issue & Return)**: Pengeluaran material ke lapangan (dapat memotong reservasi aktif) serta pengembalian sisa material proyek (`good` -> usable stock, `damaged` -> `qty_quarantine`).
- **FR-LOG-05 (Stock Opname)**: Penghitungan fisik vs sistem (`variance_qty`), memvalidasi `physical_qty >= qty_reserved`, lalu memposting penyesuaian `opname_adj`.

### 5.6 Domain 5 — Procurement Management
- **FR-PRC-01 (Material Request & Requisition)**: Pengajuan MR dari site/WBS (`draft` -> `submitted` -> `approved` -> `converted`) dan konversi ke PR (`purchase_requisitions`).
- **FR-PRC-02 (Supplier Quotation)**: Pencatatan multi-penawaran vendor per PR dan pemilihan pemenang (`is_selected`).
- **FR-PRC-03 (Purchase Order & Approval)**: Pembuatan PO (langsung atau dari quotation terpilih) beserta perhitungan PPN dan persetujuan berjenjang 3 tingkat (`po_approval`).
- **FR-PRC-04 (Partial GRN & QC Inspection)**: Penerimaan bertahap terhadap PO (`approved` -> `partial_received` -> `received`) dengan status awal `pending_qc`. Setelah QC diposting, hanya `qty_accepted` masuk `qty_on_hand` dengan harga historis PO, sedangkan `qty_rejected` masuk `qty_quarantine`.

### 5.7 Domain 6 — Heavy Equipment & Fleet Rental
- **FR-EQP-01 (Master Alat & Kategori)**: Pencatatan alat `owned`/`vendor_rented`, tarif jam/harian, status (`available`, `assigned`, `maintenance`, `retired`), dan `hour_meter_current`.
- **FR-EQP-02 (Assignment & Rental Anti-Overlap)**: Penugasan ke proyek dan kontrak sewa (`inbound_from_vendor` & `outbound_to_client`) dengan validasi mencegah bentrok jadwal pada periode yang tumpang tindih.
- **FR-EQP-03 (Operation Log & Maintenance)**: Validasi `hm_start >= hour_meter_current`, `hm_end >= hm_start`, serta `operating_hours + idle_hours <= 24` jam/hari. Pencatatan maintenance `in_progress` mengubah status alat ke `maintenance` hingga diselesaikan.

### 5.8 Domain 7 — Project Execution, Quality & HSE
- **FR-EXE-01 (Daily Report & Verifikasi)**: Pencatatan laporan cuaca, tenaga kerja, kendala, dan item pekerjaan harian (`draft` -> `submitted` -> `verified`/`rejected`).
- **FR-EXE-02 (Physical Progress Verification)**: Opname progres terkait Daily Report wajib mengacu pada Daily Report berstatus `verified`. Saat opname disetujui (`approved`), progres task dan progres resmi proyek (`officialPhysicalProgress()`) ter-update.
- **FR-EXE-03 (HSE Inspection & NCR)**: Inspeksi K3 dengan daftar temuan & resolusinya, serta pengelolaan NCR (`open` -> `in_progress` -> `closed` -> `verified`).

### 5.9 Domain 8 — Finance, Cost Control & Integrated Reporting
- **FR-FIN-01 (Cost Codes & Cost Control)**: Perhitungan real-time per proyek dan per kategori biaya (`material`, `labor`, `equipment`, `subcon`, `overhead`) dengan ekspor PDF dan Excel (`CostControlExport`).
- **FR-FIN-02 (Accounts Payable)**: Pencatatan tagihan vendor (`ap_invoices`) dan pembayaran bertahap/lunas (`ap_payments`) dengan locking & proteksi overpayment.
- **FR-FIN-03 (Accounts Receivable)**: Pembuatan tagihan termin klien (`ar_billings`) berbasis `ProgressVerification` berstatus `approved` atau rental outbound, pemotongan retensi otomatis (`proyeks.retensi_persen`), dan pencatatan penerimaan (`ar_receipts`).

---

## 6. Penegakan 17 Aturan Bisnis Kritis

1. **Transaksi `posted` tidak boleh dihapus permanen** -> Diblokir di `MaterialMasukPolicy` & `MaterialKeluarPolicy` serta backend controller.
2. **Koreksi menggunakan reversal/adjustment** -> `StockMutationService::reverseInbound/reverseOutbound` & `StockOpname`.
3. **Inventori dilacak per gudang dan material** -> `warehouse_stocks (warehouse_id, material_id)` unik.
4. **Stok tidak pernah negatif** -> Validasi stok tersedia di dalam `DB::transaction` + `lockForUpdate()`.
5. **Stok tereservasi dipisah dari tersedia** -> `availableQty() = qty_on_hand - qty_reserved`.
6. **Material ditolak tidak masuk stok usable** -> QC rejected dan return `damaged` hanya menambah `qty_quarantine`.
7. **PO mendukung penerimaan parsial** -> `qty_received` per baris PO bertambah bertahap sesuai hasil QC `qty_accepted`.
8. **Budget yang disetujui punya riwayat versi** -> `budget_versions` (`version_number`, `parent_version_id`, status `superseded`).
9. **Dokumen approved tidak diubah diam-diam** -> Kontrak aktif & RAB approved terkunci (`isLocked()`/`isEditable()`).
10. **Alat berat tidak bisa dipesan pada periode bentrok** -> `EquipmentService::assertNoScheduleOverlap()` memeriksa bentrok di `equipment_assignments` & outbound `equipment_rentals`.
11. **Jam operasi alat divalidasi** -> Validasi progresi Hour Meter & batas maksimal 24 jam/hari.
12. **Daily report diverifikasi sebelum update progres resmi** -> Validasi `dailyReport->isVerified()` pada `ExecutionService::submitProgressVerification/approveProgressVerification`.
13. **Progres proyek menggunakan data measurement approved** -> `Proyek::officialPhysicalProgress()` menghitung bobot WBS dikali `ProgressVerification` berstatus `approved`.
14. **Perhitungan finansial tidak menghitung ganda komitmen & aktual** -> `CostControlService::projectSummary()`: komitmen hanya mengambil sisa PO belum diterima (`qty_ordered - qty_received`), aktual material dari issue/material keluar, aktual alat dari op log/rental, dan AP invoice hanya menghitung yang non-PO & non-rental.
15. **User hanya mengakses proyek/transaksi terotorisasi** -> Middleware `permission:*`, `User::canAccessProyek()`, dan `ProyekPolicy`.
16. **Keputusan approval dapat diaudit** -> `approval_actions` + `audit_logs`.
17. **Harga transaksi historis tetap utuh saat harga master berubah** -> Snapshot `unit_price`/`unit_cost` dan `total_price`/`total_cost` disimpan di transaksi, ledger, PO, issue, return, dan opname.

---

## 7. Kebutuhan Non-Fungsional

| Kategori | Spesifikasi |
| :--- | :--- |
| **Keamanan & Akses** | Bcrypt hashing (`BCRYPT_ROUNDS=12`), CSRF token pada setiap form, Blade XSS escaping, PDO prepared statement, RBAC middleware (`CheckPermission`), active user middleware (`EnsureUserIsActive`), dan PBAC (`ProjectUser`). |
| **Integritas Data & Konkurensi** | `DB::transaction()` + pessimistic locking (`lockForUpdate()`) pada mutasi stok, approval berjenjang, nomor invoice/pembayaran AP/AR, dan update hour meter alat. |
| **Presisi Finansial & Kuantitas** | Tipe data `decimal(15,3)` untuk kuantitas logistik/BOQ/opname dan `decimal(15,2)` / `decimal(18,2)` untuk nilai uang & harga. |
| **UI/UX & Ekspor** | Tema industrial modern (Tailwind CSS + Alpine.js + Chart.js), responsif desktop/mobile, ekspor resmi PDF (`barryvdh/laravel-dompdf`) dan Excel (`maatwebsite/excel`). |

---

## 8. Arsitektur Relasi Data & Alur Kritis

### 8.1 Peta Relasi Entitas Lintas 8 Domain (Ringkas)

```mermaid
erDiagram
    USERS ||--o{ PROJECT_USERS : "ditugaskan_ke"
    PROYEKS ||--o{ PROJECT_USERS : "memiliki_tim"
    PROYEKS ||--o{ PROJECT_CONTRACTS : "kontrak"
    PROJECT_CONTRACTS ||--o{ CONTRACT_ADDENDUMS : "addendum"
    PROYEKS ||--o{ PROJECT_MILESTONES : "milestone"

    PROYEKS ||--o{ WBS_ITEMS : "struktur_wbs"
    WBS_ITEMS ||--o{ BOQ_ITEMS : "boq"
    PROYEKS ||--o{ BUDGET_VERSIONS : "versi_rab"
    BUDGET_VERSIONS ||--o{ RAB_ITEMS : "rincian_biaya"
    WBS_ITEMS ||--o{ PROJECT_TASKS : "jadwal"

    WAREHOUSES ||--o{ WAREHOUSE_STOCKS : "saldo_stok"
    MATERIALS ||--o{ WAREHOUSE_STOCKS : "disimpan_di"
    WAREHOUSES ||--o{ INVENTORY_LEDGERS : "mutasi"
    PROYEKS ||--o{ MATERIAL_REQUESTS : "permintaan"
    MATERIAL_REQUESTS ||--o| PURCHASE_REQUISITIONS : "konversi_pr"
    PURCHASE_REQUISITIONS ||--o{ SUPPLIER_QUOTATIONS : "penawaran"
    PURCHASE_ORDERS ||--o{ GOODS_RECEIPTS : "penerimaan_grn"
    GOODS_RECEIPTS ||--o| QC_INSPECTIONS : "inspeksi_qc"

    EQUIPMENTS ||--o{ EQUIPMENT_ASSIGNMENTS : "penugasan"
    EQUIPMENTS ||--o{ EQUIPMENT_RENTALS : "sewa"
    EQUIPMENTS ||--o{ EQUIPMENT_OPERATION_LOGS : "log_hm"
    EQUIPMENTS ||--o{ EQUIPMENT_MAINTENANCES : "maintenance"

    PROYEKS ||--o{ DAILY_REPORTS : "laporan_harian"
    DAILY_REPORTS ||--o{ PROGRESS_VERIFICATIONS : "dasar_opname"
    PROYEKS ||--o{ HSE_INSPECTIONS : "inspeksi_k3"
    PROYEKS ||--o{ NCRS : "temuan_ncr"

    PURCHASE_ORDERS ||--o{ AP_INVOICES : "tagihan_vendor"
    AP_INVOICES ||--o{ AP_PAYMENTS : "pembayaran_ap"
    PROGRESS_VERIFICATIONS ||--o{ AR_BILLINGS : "tagihan_termin"
    AR_BILLINGS ||--o{ AR_RECEIPTS : "penerimaan_ar"
```

### 8.2 Alur Cost Control Anti Double-Counting

```mermaid
flowchart LR
    RAB["RAB Approved\n(budget_versions)"] --> Budget["BUDGET PROYEK"]
    PO["PO Approved / Partial\nSisa Belum Diterima"] --> Commitment["OPEN COMMITMENT\n(qty_ordered - qty_received) * harga"]
    GRN["GRN -> QC Passed\n(qty_accepted)"] --> WH["Warehouse Stock\n(qty_on_hand)"]
    WH --> Issue["Material Issue & Material Keluar\n(Snapshot Harga Historis)"] --> ActMat["ACTUAL MATERIAL"]
    Equip["Op Log (HM * Rate) +\nInbound Vendor Rental"] --> ActEqp["ACTUAL EQUIPMENT"]
    DirectAP["AP Invoice Non-PO &\nNon-Rental (Cost Code)"] --> ActOth["ACTUAL LABOR/SUBCON/OVH"]

    Budget --> CC["Cost Control Summary\nVariance = Budget - Commitment - Actual"]
    Commitment --> CC
    ActMat --> CC
    ActEqp --> CC
    ActOth --> CC
```

---

## 9. Struktur Kode & Basis Data Teraktual

- **Migrations** (`database/migrations/`): 24 file migrasi (tabel dasar Laravel, 6 migrasi tabel legacy logistik, dan 15 migrasi enterprise domain `2026_12_10_000001` s.d. `2026_12_10_000015`).
- **Seeders** (`database/seeders/`): `RolePermissionSeeder`, `RealDataSeeder`, `EnterpriseDemoUserSeeder`, `IcmsComprehensiveDemoSeeder`, dan `DatabaseSeeder`.
- **Domain Services** (`app/Domain/*/Services/`): `AccessControlService`, `ApprovalService`, `AuditService`, `DocumentService`, `NumberingService`, `ContractService`, `EngineeringService`, `StockMutationService`, `WarehouseLedgerService`, `ProcurementService`, `EquipmentService`, `ExecutionService`, `CostControlService`, `FinanceService`.
- **Dokumentasi Terorganisir (`docs/`)**: Diagram Draw.io/PNG, dokumen Capstone (Charter, Kontrak Tim, WBS), dan SRS tersimpan di direktori `docs/`.

---

## 10. Matriks Pengujian & Verifikasi (Terverifikasi 43 Tests, 404 Assertions)

Seluruh pengujian dijalankan menggunakan PHPUnit pada database `aplikasi_logistik_test` (`php artisan test`):

| Suite Pengujian | Cakupan Verifikasi | Jumlah Uji | Status |
| :--- | :--- | :---: | :---: |
| `Unit\ExampleTest` & `Feature\ExampleTest` | Pengujian dasar unit, redirect `/`, halaman `/login`, dan akses `/dashboard` | 4 | **LULUS** |
| `Feature\LogisticsLogicAuditTest` | Regresi seluruh fitur logistik awal (dashboard metrics, master material/proyek/supplier, inbound, outbound, validasi stok minus, filter, laporan, profil) | 9 | **LULUS** |
| `Feature\Phase0FoundationTest` | Immutability transaksi `posted` (anti edit/delete) & filter `material_id` ekspor PDF/Excel | 4 | **LULUS** |
| `Feature\Phase1CoreAccessTest` | Aktivasi user baru, RBAC, PBAC proyek, multi-step approval workflow, & akses unduh dokumen | 5 | **LULUS** |
| `Feature\Phase2ProjectContractTest` | Auto-assign PM proyek, lock kontrak aktif, persetujuan addendum & nilai efektif, milestone | 3 | **LULUS** |
| `Feature\Phase3EngineeringTest` | WBS/BOQ desimal, lock RAB & version history (`superseded`), Gantt & anti-circular dependency, proteksi RBAC/PBAC | 4 | **LULUS** |
| `Feature\Phase4LogisticsTest` | Isolasi multi-gudang, stok reservasi terpisah dari available, snapshot harga historis, reversal, retur karantina, stock opname | 4 | **LULUS** |
| `Feature\Phase5ProcurementTest` | Siklus penuh MR -> PR -> Quotation -> PO -> Partial GRN -> QC Inspection & karantina barang reject | 1 | **LULUS** |
| `Feature\Phase6EquipmentTest` | Pencegahan overlap jadwal alat, validasi Hour Meter & batas 24 jam/hari, lifecycle status maintenance | 3 | **LULUS** |
| `Feature\Phase7ExecutionTest` | Daily report wajib `verified` sebelum opname progres resmi & alur inspeksi HSE / verifikasi NCR | 2 | **LULUS** |
| `Feature\Phase8FinanceTest` | Cost Control anti double-counting komitmen vs aktual, AP payment, AR billing/receipt dengan retensi, ekspor PDF & Excel | 2 | **LULUS** |
| `Feature\FullSystemIntegrationTest` | Render seluruh 64 rute GET/export/download dengan data lengkap + simulasi end-to-end seluruh tombol aksi lintas 8 domain dalam 1 alur terhubung | 2 | **LULUS** |
| **Total** | **Seluruh Sistem ICMS v2.0** | **43 passed (404 assertions)** | **100% LULUS** |

---

## 11. Penutup

**VRD Versi 2.0** ini merepresentasikan spesifikasi fungsional, aturan bisnis, arsitektur data, dan hasil verifikasi aktual dari **Integrated Construction Management System (ICMS) — PT Tagamon Artha Selaras**. Seluruh fitur yang didefinisikan telah diimplementasikan, diisi data sampel terintegrasi lintas domain, dan terverifikasi melalui pengujian otomatis maupun pengujian sesi HTTP langsung.
