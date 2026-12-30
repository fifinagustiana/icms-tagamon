# Naskah Presentasi & Demo Sprint 2 — Capstone Project (Kelompok 22)
**Topik:** *Integrated Construction Management System (ICMS) — PT Tagamon Artha Selaras*  
**Agenda:** Presentasi Progress & Demo Fitur Sprint 2 (Online Zoom, 13.15 – 15.00 WIB)  
**Link Zoom:** `http://if.unjani.ac.id/ruang_if2`  
**Link Demo Aplikasi (Mode Khusus Sprint 2):** `https://icms-app-production.up.railway.app/dashboard?demo_sprint=2`  
**File Slide PPT:** `docs/presentations/Presentasi_Sprint2_Kelompok22_ICMS_Tagamon.pptx`

---

## Persiapan 2 Menit Sebelum Tampil
1. Buka `https://icms-app-production.up.railway.app/login` di browser.
2. Login dulu pakai `pm@tagamon.co.id` (password: `password`).
3. Setelah masuk `/dashboard`, ketik atau buka URL **`https://icms-app-production.up.railway.app/dashboard?demo_sprint=2`**.  
   *(Mode Sprint 2 akan otomatis menyembunyikan menu Sprint 3 dari sidebar agar tampilan fokus pada fitur Sprint 1 & Sprint 2 saja. Jika ingin mengembalikan semua fitur, klik `Tampilkan Semua Fitur` di bawah sidebar).*
4. Buka file **`Presentasi_Sprint2_Kelompok22_ICMS_Tagamon.pptx`** untuk screen share.

---

## Naskah Presentasi Slide per Slide (± 4 Menit) + Live Demo (± 4 Menit)

### SLIDE 1 — Cover (Pembukaan)
> *"Assalamu'alaikum warahmatullahi wabarakatuh / Selamat siang Ibu Puspita dan teman-teman. Kami dari **Kelompok 22** akan menyampaikan progress **Sprint 2** proyek Capstone kami, yaitu **Integrated Construction Management System (ICMS)** untuk mitra **PT Tagamon Artha Selaras**, sebuah perusahaan konstruksi sipil dan logistik proyek."*

### SLIDE 2 — Struktur Tim Pengembang (Kelompok 22)
> *"Tim kami beranggotakan 4 orang: **Asep Tatang** sebagai Project Manager, **Bilal Sapta Nugraha** sebagai System Analyst dan UI/UX Designer, **Fifin Agustiana** sebagai Lead Developer, dan **Bagus Dwi Putra Setiawan** sebagai QA/Test Engineer. Di dalam aplikasi, seluruh hak akses sudah kami konsolidasikan menjadi **4 akun utama** (Admin Sistem, Project Manager, Staff Gudang & Pengadaan, serta Site Engineer) supaya mudah dioperasikan."*

### SLIDE 3 — Latar Belakang Masalah & Solusi
> *"Permasalahan di PT Tagamon Artha Selaras adalah pencatatan material masih manual dengan buku ekspedisi dan spreadsheet terpisah, sehingga stok sering selisih 15–20%, rawan stok minus saat keluar barang, barang rusak dari supplier tercampur dengan stok bagus, dan perencanaan anggaran (RAB) belum terhubung ke pengadaan.*
>
> *Sebagai solusi, sistem kami menghadirkan pencatatan multi-gudang, validasi anti-stok minus, sistem Reversal (anti hapus permanen), alur pengadaan MR -> PO -> QC Karantina, serta kontrol akses RBAC dan PBAC per proyek."*

### SLIDE 4 — Roadmap Sprint 1, 2, & 3
> *"Secara keseluruhan pengembangan kami bagi menjadi 3 sprint:*
> - ***Sprint 1 (Selesai 100%)**: Fondasi Laravel 12 + MySQL, autentikasi, RBAC/PBAC, master data, proyek, dan kontrak terkunci.*
> - ***Sprint 2 (Fokus Progress Hari Ini — 100%)**: Perencanaan proyek (WBS, BOQ, RAB, Gantt Chart), Pusat Persetujuan 1-tahap, alur pengadaan MR ke PO langsung hingga penerimaan parsial & QC karantina, serta logistik multi-gudang, Stock Opname, dan Reversal.*
> - ***Sprint 3 (Rencana Selanjutnya)**: Modul alat berat, laporan harian lapangan & progres fisik, inspeksi K3/HSE, Cost Control & tagihan AP/AR, serta finalisasi laporan PDF/Excel dan UAT mitra."*

### SLIDE 5 — Rekap Sprint 1
> *"Pada Sprint 1 kemarin kami telah menuntaskan keamanan akses di mana pendaftar baru harus diaktifkan admin terlebih dahulu, pembatasan proyek per user (PBAC), audit trail, master material/supplier/proyek dengan proteksi hapus relasi, serta Dashboard awal lengkap dengan Early Warning System stok kritis."*

### SLIDE 6 — Fokus Pencapaian Sprint 2
> *"Di Sprint 2 ini kami fokus menyelesaikan 3 pilar utama:*
> 1. ***Engineering**: penyusunan WBS, BOQ, penguncian versi RAB, dan Gantt Chart dengan deteksi jadwal melingkar.*
> 2. ***Procurement & QC**: permintaan material dari lapangan (MR), persetujuan 1 tahap oleh PM, konversi langsung menjadi PO, hingga penerimaan parsial (GRN) dan QC Inspection.*
> 3. ***Multi-Warehouse**: pemisahan gudang pusat dan gudang proyek, pencatatan keluar-masuk dengan anti-stok minus, Reversal transaksi, serta Stock Opname dan Inventory Ledger."*

### SLIDE 7 — Alur Bisnis Terintegrasi Sprint 2
> *"Secara singkat alur di Sprint 2 berjalan seperti ini: **Site Engineer** mengajukan Material Request atau menyusun RAB -> **Project Manager** menyetujui 1x di Pusat Persetujuan -> **Gudang & Pengadaan** klik Buat PO Langsung lalu mencatat barang masuk dari vendor (GRN) -> **QC** memisahkan barang bagus ke stok layak pakai dan barang rusak ke karantina -> lalu barang dapat didistribusikan ke proyek atau diaudit lewat Stock Opname."*

### SLIDE 8 — Keunggulan Teknis & Integritas Data
> *"Untuk memastikan aplikasi ini layak sebagai proyek Capstone bukan sekadar CRUD biasa, kami menerapkan `DB::transaction()` + `lockForUpdate()` agar stok tidak minus saat transaksi bersamaan, kunci edit/hapus permanen pada transaksi `Posted` (koreksi wajib via Reversal), snapshot harga historis PO di ledger, serta telah diuji otomatis dengan PHPUnit."*

---

### SLIDE 9 — SKENARIO LIVE DEMO SPRINT 2 (Share Screen Browser)

*(Pindah share screen ke browser: `https://icms-app-production.up.railway.app/dashboard?demo_sprint=2`)*

1. **Dashboard Mode Sprint 2 & Early Warning (`pm@tagamon.co.id`)**:
   - *"Ini tampilan aplikasi live kami pada mode fokus Sprint 2. Terlihat 4 kartu KPI, grafik mingguan Chart.js, peringatan stok menipis (seperti Semen Tiga Roda), dan ikon lonceng notifikasi di pojok kanan atas."*
2. **Proyek, Kontrak & Engineering (`pm@tagamon.co.id`)**:
   - Buka **Data Proyek & Kontrak** -> klik proyek pertama (`PRJ-TAS-01`) -> tunjukkan kontrak berstatus `ACTIVE` (terkunci) -> klik tombol **RAB** (versi `APPROVED` terkunci) -> klik **Gantt Jadwal** (tunjukkan timeline Gantt Chart).
3. **Alur Pengadaan: Site Ajukan MR (`site@tagamon.co.id`)**:
   - Logout -> login `site@tagamon.co.id` (`password`).
   - *"Perhatikan menu di sidebar Site Engineer otomatis lebih terbatas."*
   - Buka **Pengadaan (MR / PO / QC)** -> buat 1 draft MR (pilih proyek, gudang, material, qty `5`) -> klik **Simpan Draft MR** -> klik **Ajukan**.
4. **PM Approve MR (`pm@tagamon.co.id`)**:
   - Logout -> login `pm@tagamon.co.id` -> buka **Pusat Persetujuan** -> klik **Detail** pada MR paling atas -> klik **Approve (Setujui)**.
5. **Gudang Buat PO, GRN & QC (`gudang@tagamon.co.id`)**:
   - Logout -> login `gudang@tagamon.co.id`.
   - Buka **Pengadaan (MR / PO / QC)** -> pada MR yang baru disetujui, pilih supplier lalu klik **"Buat PO Langsung"** -> klik **Ajukan Approval PO**.
   - *(Untuk cepat langsung praktik terima barang)*: buka tab **Purchase Order (PO)** -> klik detail salah satu PO yang sudah `APPROVED` atau `PARTIAL_RECEIVED` -> isi penerimaan parsial -> klik **Buat Goods Receipt (Menunggu QC)** -> tunjukkan form QC Inspection di mana barang **Ditolak** masuk **Karantina** dan barang **Lulus QC** masuk **Stok Usable**.
6. **Multi-Gudang, Anti Stok Minus & Reversal (`gudang@tagamon.co.id`)**:
   - Buka **Material Keluar** -> klik **Detail** salah satu transaksi `Posted` (tunjukkan hanya ada tombol **Reversal**, tidak ada hapus permanen).
   - Buka **Stok & Multi-Gudang** -> klik tab **Multi-Gudang**, **Stock Opname**, dan **Inventory Ledger**.

### SLIDE 10 — Penutup
> *"Sekian pemaparan progress Sprint 2 dari Kelompok 22. Saat ini 43 test suite PHPUnit telah lulus dan aplikasi sudah online di Railway sehingga dapat diakses langsung oleh Bapak/Ibu Dosen dan tim. Selanjutnya di Sprint 3 kami akan mempresentasikan integrasi penuh alat berat, laporan harian, HSE, serta Cost Control & pelaporan akhir. Terima kasih, mohon arahan dan masukannya."*

---

## Pembagian Jika Presentasi Ber-4 di Zoom
- **Pembicara 1 (Asep Tatang — PM)**: Slide 1, 2, 3, 4 (Pembukaan, Tim, Masalah, Roadmap).
- **Pembicara 2 (Bilal Sapta — Analyst/UI)**: Slide 5, 6, 7 (Capaian Sprint 1, Pilar Sprint 2, Alur End-to-End).
- **Pembicara 3 (Fifin Agustiana — Lead Dev)**: Slide 8 + **Live Demo** di browser (`https://icms-app-production.up.railway.app/dashboard?demo_sprint=2`).
- **Pembicara 4 (Bagus Dwi — QA)**: Slide 9, 10 (Hasil QA Pengujian PHPUnit 43 test lulus, Rencana Sprint 3, Penutup & Sesi Tanya Jawab).
