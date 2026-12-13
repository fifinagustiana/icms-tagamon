# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)
# SISTEM INFORMASI MANAJEMEN LOGISTIK MATERIAL
## PT TAGAMON ARTHA SELARAS

---

**Mata Kuliah:** Capstone Project (Bobot 4 SKS)  
**Program Studi:** S1 Teknik Informatika  
**Fakultas:** Fakultas Sains dan Informatika – Universitas Jenderal Achmad Yani (UNJANI)  
**Tahun Akademik:** 2026 / 2027  
**Kluster Rekayasa:** Web & Mobile Enterprise  
**Mitra / Sasaran Lapangan:** PT Tagamon Artha Selaras  
**Dosen Pembimbing:** Puspita Nurul Sabrina, S.Kom., M.T. (NIDN: 412190585)  

---

### STRUKTUR KELOMPOK (MATRIK / KELOMPOK 22)

| Peran Industri | Nama Mahasiswa | NIM | Akun GitHub & Email |
| :--- | :--- | :---: | :--- |
| **Project Manager (PM)** | Asep Tatang | 2350081030 | AsepTatang12 / aseptatang23@if.unjani.ac.id |
| **System Analyst & UI/UX Designer** | Bilal Sapta Nugraha | 2350081024 | bilalsaptanugraha / bilalsapta23@if.unjani.ac.id |
| **Lead Developer** | Fifin Agustiana | 2350081104 | fifinagustiana / fifin23@if.unjani.ac.id |
| **QA / Test Engineer** | Bagus Dwi Putra Setiawan | 2350081042 | bagusdps257 / bagusdwi23@if.unjani.ac.id |

---

## TABLE OF CONTENTS

- [Bab I Introduction](#bab-i-introduction)
  - [1.1 Purpose](#11-purpose)
  - [1.2 Intended Audience and Reading Suggestions](#12-intended-audience-and-reading-suggestions)
  - [1.3 Project Scope](#13-project-scope)
- [Bab II Overall Description](#bab-ii-overall-description)
  - [2.1 Organizations](#21-organizations)
  - [2.2 Product Perspective](#22-product-perspective)
  - [2.3 User Classes and Characteristics](#23-user-classes-and-characteristics)
  - [2.4 Operating Environment](#24-operating-environment)
  - [2.5 Design and Implementation Constraints](#25-design-and-implementation-constraints)
  - [2.6 Assumptions and Dependencies](#26-assumptions-and-dependencies)
- [Bab III Functional Requirements](#bab-iii-functional-requirements)
  - [3.1 Detailed Functional Requirements](#31-detailed-functional-requirements)
  - [3.2 Diagram Arsitektur & Relasi Sistem](#32-diagram-arsitektur--relasi-sistem)
    - [3.2.1 Use Case Diagram](#321-use-case-diagram)
    - [3.2.2 Class Diagram](#322-class-diagram)
  - [3.3 Use Case Scenarios](#33-use-case-scenarios)
- [Bab IV Non-Functional Requirements](#bab-iv-non-functional-requirements)
  - [4.1 Performance Requirements](#41-performance-requirements)
  - [4.2 Safety Requirements](#42-safety-requirements)
  - [4.3 Software Quality Attributes](#43-software-quality-attributes)
- [Bab V Data Requirements](#bab-v-data-requirements)
  - [5.1 Input Requirements](#51-input-requirements)
  - [5.2 Output Requirements](#52-output-requirements)
- [Bab VI Interface Requirements](#bab-vi-interface-requirements)
  - [6.1 User Interface](#61-user-interface)
  - [6.2 Hardware Interface](#62-hardware-interface)
  - [6.3 Software Interface](#63-software-interface)
  - [6.4 Communication Interface](#64-communication-interface)

---

## BAB I: INTRODUCTION

### 1.1 Purpose
Dokumen Software Requirements Specification (SRS) ini disusun untuk mendeskripsikan spesifikasi kebutuhan perangkat lunak pada **Sistem Informasi Manajemen Logistik Material PT Tagamon Artha Selaras** secara komprehensif, terstruktur, dan terstandarisasi. Aplikasi ini dikembangkan sebagai solusi digital terintegrasi untuk menggantikan mekanisme pencatatan logistik konvensional berbasis buku ekspedisi fisik dan lembar kerja terpisah (*spreadsheet*) yang rawan terhadap selisih inventaris fisik (*inventory discrepancy*), keterlambatan pasokan barang ke lokasi proyek, serta potensi manipulasi angka stok gudang.

Tujuan penyusunan dokumen SRS ini adalah:
1. Menyediakan acuan formal yang mengikat mengenai seluruh kebutuhan fungsional dan non-fungsional perangkat lunak bagi seluruh pemangku kepentingan (*stakeholders*).
2. Menjadi pedoman teknis bagi pengembang (*Lead Developer*) dalam mengimplementasikan basis kode Laravel, skema database MySQL, serta antarmuka Blade Engine & Tailwind CSS.
3. Menjadi dasar verifikasi dan validasi bagi tim penguji (*QA/Test Engineer*) dalam merancang skenario pengujian (*test cases*), audit integritas bisnis, dan otomatisasi pengujian fitur.
4. Memberikan kepastian ruang lingkup (*scope baseline*) bagi *Project Manager* dan *Dosen Pembimbing* dalam mengawal ketercapaian target luaran Capstone Project.

Secara garis besar, sistem menyediakan kapabilitas inti berupa:
- Autentikasi dan kontrol akses berbasis peran (*role-based authorization*).
- Manajemen data master terpusat (Material, Kategori, Vendor Supplier, dan Proyek Konstruksi).
- Pencatatan transaksi material masuk (*inbound*) dengan penambahan stok fisik secara atomik (`DB::transaction`).
- Pencatatan alokasi material keluar (*outbound*) dengan mekanisme validasi ketersediaan barang dan **Proteksi Stok Minus** (*Negative Stock Prevention*).
- Sistem peringatan dini (*Early Warning System*) berbasis notifikasi lonceng *header* dinamis saat stok material menyentuh batas minimum.
- Visualisasi analitik dashboard pergerakan mingguan (Chart.js) dan rekapitulasi status proyek.
- Penyusunan serta ekspor dokumen laporan mutasi material resmi siap cetak berformat **PDF** (Kop Resmi PT Tagamon) dan spreadsheet **Excel**.

### 1.2 Intended Audience and Reading Suggestions
Dokumen SRS ini ditujukan kepada pihak-pihak berikut:
1. **Lead Developer (Fifin Agustiana)**: Memfokuskan pembacaan pada Bab III (Kebutuhan Fungsional, Use Case, dan Relasi Class), Bab V (Struktur Data Input/Output), dan Bab VI (Antarmuka Perangkat Lunak) untuk implementasi Controller, Model, Migration, dan Service Layer.
2. **Project Manager (Asep Tatang)**: Menggunakan Bab I (Ruang Lingkup), Bab II (Deskripsi Umum, Organisasi, dan Batasan), serta Bab IV untuk memantau pemenuhan WBS (*Work Breakdown Structure*) dan menjaga keselarasan terhadap *Team Working Agreement*.
3. **System Analyst & UI/UX Designer (Bilal Sapta Nugraha)**: Menggunakan Bab II, Bab III, dan Bab VI.1 sebagai acuan perancangan *wireframe*, tata letak antarmuka bertema *industrial modern*, serta pemodelan UML.
4. **QA / Test Engineer (Bagus Dwi Putra Setiawan)**: Menjadikan Bab III.3 (Use Case Scenarios), Bab IV (Kebutuhan Non-Fungsional), dan matriks verifikasi sebagai acuan penyusunan uji manual dan *automated test suite* (PHPUnit / Pest).
5. **Dosen Pembimbing (Puspita Nurul Sabrina, S.Kom., M.T.)**: Memeriksa kesesuaian metodologi rekayasa perangkat lunak, kelayakan arsitektur sistem, dan standar capaian pembelajaran lulusan (CPL) program studi.
6. **Mitra Industri (PT Tagamon Artha Selaras)**: Menilai kesesuaian fitur aplikasi terhadap alur operasional lapangan di gudang material dan manajemen proyek kontraktor.

### 1.3 Project Scope
Ruang lingkup proyek Sistem Informasi Manajemen Logistik Material PT Tagamon Artha Selaras mencakup perancangan, implementasi, dan pengujian platform berbasis web responsif untuk mengontrol pergerakan material konstruksi dari pemasok hingga lokasi proyek.

Batasan ruang lingkup sistem didefinisikan sebagai berikut:
1. **Lingkup Fungsional Sistem**:
   - Pendaftaran akun admin baru (`/register`) dan otentikasi login terenkripsi Bcrypt (`/login`).
   - Manajemen profil admin dan pembaruan kata sandi (`/profil`).
   - Dasbor analitik memuat 4 kartu metrik dinamis, grafik perbandingan arus 7 hari terakhir (Chart.js), monitoring proyek aktif, dan daftar transaksi mutasi terkini.
   - Peringatan dini stok kritis terintegrasi pada top navigation bar (*Notification Bell Pop-up*) melalui View Composer secara global di semua halaman.
   - Pemantauan inventori stok material lengkap dengan pencarian dan filter status (*Aman*, *Kritis/Menipis*, *Habis*).
   - Pengelolaan master data (CRUD) dengan aturan integritas referensial: Material, Kategori, Supplier, dan Proyek Konstruksi.
   - Manajemen penerimaan material masuk (*inbound*) dengan penomoran unik otomatis `IN-YYYYMMDD-XXXX`.
   - Manajemen pengeluaran material ke proyek (*outbound*) dengan penomoran otomatis `OUT-YYYYMMDD-XXXX` dan pencegahan transaksi jika kuantitas melebihi stok fisik gudang.
   - Rekapitulasi laporan arus material ganda (Masuk & Keluar) dengan filter rentang tanggal, filter spesifik material, dan ekspor instan ke format PDF dan Excel (.xlsx).
2. **Batasan Sistem (Out of Scope)**:
   - Sistem tidak memproses transaksi pembayaran perbankan/payment gateway (fokus pada kuantitas fisik logistik material).
   - Sistem dirancang untuk satu entitas operasional pergudangan PT Tagamon Artha Selaras dan belum mencakup manajemen multi-warehouse lintas benua.
   - Sistem belum mengintegrasikan GPS tracker armada logistik secara real-time.

---

## BAB II: OVERALL DESCRIPTION

### 2.1 Organizations
Pengembangan perangkat lunak ini dilaksanakan oleh **Tim Matrik (Kelompok 22)** pada program studi S1 Teknik Informatika, Fakultas Sains dan Informatika, Universitas Jenderal Achmad Yani, bermitra dengan **PT Tagamon Artha Selaras**.

Struktur organisasi tim kerja dan pembagian tanggung jawab industri mengacu pada dokumen Kontrak Kerja Tim (*Team Working Agreement*):
- **Project Manager (Asep Tatang - 2350081030)**: Memimpin manajemen sprint, alokasi tugas WBS, pemantauan timeline, mitigasi risiko teknis, komunikasi berkala dengan Dosen Pembimbing dan mitra industri, serta penjaminan mutu dokumen deliverable.
- **System Analyst & UI/UX Designer (Bilal Sapta Nugraha - 2350081024)**: Menganalisis kebutuhan pengguna, memodelkan UML (Use Case, Activity Diagram, Sequence Diagram, dan Class Diagram), menyusun skenario use case, dan merancang desain antarmuka responsif bernuansa *industrial frosted glass*.
- **Lead Developer (Fifin Agustiana - 2350081104)**: Mengembangkan arsitektur backend Laravel 12, merancang skema migrasi database MySQL, mengimplementasikan controller, model Eloquent, transaksi atomik database, serta integrasi pustaka ekspor PDF dan Excel.
- **QA / Test Engineer (Bagus Dwi Putra Setiawan - 2350081042)**: Merancang skenario pengujian fungsional dan non-fungsional, menyusun *LogisticsLogicAuditTest*, mengevaluasi keamanan sistem (CSRF, proteksi stok minus, integritas relasi), serta memverifikasi kesesuaian sistem terhadap dokumen SRS.

### 2.2 Product Perspective
Sistem Informasi Manajemen Logistik Material merupakan sistem mandiri (*self-contained enterprise web application*) berbasis arsitektur **Model-View-Controller (MVC)**. Sistem ini menggantikan seluruh pencatatan berbasis kertas dan arsip manual, berfungsi sebagai pusat kendali (*command center*) bagi divisi logistik PT Tagamon Artha Selaras.

Posisi produk terhadap alur operasional:
- Berperan sebagai jembatan data antara bagian pengadaan (*procurement*), penerimaan gudang (*warehouse receiving*), dan distribusi material ke manajer lapangan (*site manager*).
- Menjamin konsistensi data stok secara *real-time* di mana setiap mutasi barang (masuk/keluar) langsung memperbarui neraca stok fisik secara otomatis dalam satu transaksi database atomik.
- Mencegah *human error* dalam perhitungan akumulasi biaya atau sisa material melalui otomatisasi kalkulasi nilai inventori dan laporan arus berkala.

### 2.3 User Classes and Characteristics
Pengguna sistem dikelompokkan ke dalam kategori aktor berikut:

| Kategori Pengguna | Karakteristik & Latar Belakang | Hak Akses & Tanggung Jawab dalam Sistem |
| :--- | :--- | :--- |
| **Admin Logistik** *(Utama)* | Tenaga profesional pergudangan dan pengawas logistik lapangan. Memiliki literasi komputer dasar hingga menengah. | Memiliki hak akses penuh (*Full Access*) untuk mengelola master data (material, supplier, proyek, kategori), mencatat mutasi masuk/keluar, memantau stok kritis, mengekspor laporan mutasi, dan mengelola profil akun. |
| **Project Manager / Pimpinan Proyek** | Pengambil keputusan teknis proyek konstruksi. Membutuhkan informasi rekapitulasi cepat. | Memantau ringkasan logistik melalui dashboard, memeriksa ketersediaan material untuk alokasi proyek, dan mengunduh laporan berkala format PDF/Excel. |

### 2.4 Operating Environment
Perangkat lunak ini beroperasi pada lingkungan teknis berikut:
1. **Server Side**:
   - Sistem Operasi: Windows Server 2022 / Linux Ubuntu 22.04 LTS.
   - Web Server: Nginx 1.24+ / Apache 2.4+.
   - Runtime Engine: PHP versi 8.2 atau 8.4 (ekstensi: pdo_mysql, mbstring, openssl, gd, zip).
   - Database Management System: MySQL Server versi 8.0+ (InnoDB Storage Engine).
   - Package Manager: Composer 2.7+ dan Node.js 20+ (NPM).
2. **Client Side**:
   - Perangkat: Komputer PC desktop, Laptop, Tablet, atau Smartphone.
   - Web Browser: Google Chrome (v110+), Mozilla Firefox (v115+), Microsoft Edge (v110+), Safari (v16+).
   - Resolusi Layar: Responsif adaptif dari resolusi smartphone (360x640 px) hingga monitor desktop (1920x1080 px).
   - Jaringan: Koneksi intranet kantor atau internet stabil dengan protokol HTTP/HTTPS.

### 2.5 Design and Implementation Constraints
1. **Framework & Standar Kode**: Sistem dibangun wajib menggunakan PHP Framework **Laravel 12.x** dengan mematuhi standar *PSR-12 coding standard*.
2. **UI Framework**: Antarmuka dibangun menggunakan **Tailwind CSS 3.x** dan **Alpine.js 3.x** untuk komponen interaktif reaktif tanpa memerlukan library frontend berukuran besar (*zero heavyweight SPA dependency*).
3. **Database Integrity**: Wajib menggunakan *foreign key constraints* dengan aturan `restrict` pada master data yang telah berelasi untuk melindungi integritas riwayat mutasi barang (*anti-orphan record*).
4. **Transactional Safety**: Penambahan dan pengurangan stok wajib dieksekusi di dalam blok `DB::transaction()` dengan prinsip ACID (*Atomicity, Consistency, Isolation, Durability*).
5. **Keamanan Kredensial**: Tidak diperkenankan menyimpan kata sandi dalam bentuk *plain text*; wajib menggunakan algoritma satu arah `Bcrypt` dengan *cost factor* 12.

### 2.6 Assumptions and Dependencies
1. **Ketersediaan Jaringan**: Pengguna diasumsikan memiliki koneksi jaringan internet/intranet aktif untuk melakukan sinkronisasi mutasi stok secara *real-time*.
2. **Integritas Waktu Server**: Waktu pada server hosting terkonfigurasi akurat (Timezone: `Asia/Jakarta`, WIB) untuk menjamin keabsahan timestamp penomoran referensi otomatis `IN-YYYYMMDD-XXXX` dan `OUT-YYYYMMDD-XXXX`.
3. **Penyimpanan Berkas**: Server memiliki alokasi memori yang cukup untuk menjalankan *library* kompilasi dokumen PDF (`barryvdh/laravel-dompdf`) dan spreadsheet Excel (`maatwebsite/excel`).

---

## BAB III: FUNCTIONAL REQUIREMENTS

### 3.1 Detailed Functional Requirements

Sistem menyediakan fungsi operasional yang dikelompokkan ke dalam 8 modul fungsional:

#### Modul 1: Autentikasi & Akun
- **FR-AUTH-01 (Registrasi Pengguna)**: Sistem menyediakan form pendaftaran admin baru dengan memvalidasi nama lengkap, keunikan alamat email, dan konfirmasi kata sandi minimal 8 karakter.
- **FR-AUTH-02 (Login Otentikasi)**: Sistem memverifikasi kredensial email dan password menggunakan enkripsi Bcrypt serta menerapkan regenerasi *Session ID* untuk menangkal serangan *session fixation*.
- **FR-AUTH-03 (Proteksi Route Middleware)**: Sistem melindungi seluruh rute aplikasi internal melalui middleware `auth`. Request tanpa sesi otomatis dialihkan ke halaman login.
- **FR-AUTH-04 (Logout Sesi)**: Sistem menyediakan fungsi keluar yang membatalkan session ID pengguna dan me-regenerasi token keamanan CSRF.
- **FR-AUTH-05 (Kelola Profil & Kata Sandi)**: Pengguna dapat memperbarui data personal, memvalidasi keunikan email saat update, dan mengganti kata sandi dengan verifikasi kata sandi lama (*current password*).

#### Modul 2: Dashboard & Monitoring Sistemik
- **FR-DASH-01 (Kartu Metrik Utama)**: Sistem menghitung dan menampilkan 4 metrik real-time: Total Ragam Material, Transaksi Masuk Hari Ini, Transaksi Keluar Hari Ini, dan Total Material Berstatus Kritis.
- **FR-DASH-02 (Grafik Komparasi Mingguan)**: Sistem menyajikan grafik garis interaktif (Chart.js) yang membandingkan volume kumulatif material masuk vs keluar dalam rentang 7 hari terakhir.
- **FR-DASH-03 (Peringatan Stok Kritis)**: Sistem menampilkan daftar 5 material dengan persentase ketersediaan terendah lengkap dengan indikator progress bar status.
- **FR-DASH-04 (Monitoring Proyek Aktif)**: Sistem menyajikan daftar proyek pembangunan yang berstatus aktif beserta estimasi persentase kemajuan durasi proyek.
- **FR-DASH-05 (Notifikasi Lonceng Header Global)**: Ikon lonceng pada navbar atas terhubung secara global via View Composer (`AppServiceProvider`) untuk mendeteksi material dengan `stok <= stok_minimum`, menampilkan badge merah, serta dropdown interaktif menuju detail stok.

#### Modul 3: Manajemen Master Data Material
- **FR-MAT-01 (Daftar & Cari Material)**: Menampilkan katalog material terdaftar dengan fitur pencarian instan nama/kode serta paginasi.
- **FR-MAT-02 (Tambah Material Baru)**: Mencatat material baru dengan validasi kode unik (`kode_material`), nama, kategori relasional, satuan (sak, batang, m³, kg), stok minimum, dan harga satuan.
- **FR-MAT-03 (Detail Material)**: Menyajikan spesifikasi material beserta riwayat mutasi masuk dan mutasi keluar terkait.
- **FR-MAT-04 (Ubah Data Material)**: Mengubah atribut nama, kategori, batas minimum, dan harga, dengan memproteksi kolom stok agar tidak dapat dimanipulasi tanpa transaksi mutasi.
- **FR-MAT-05 (Proteksi Hapus Material)**: Sistem menolak penghapusan data material apabila material tersebut telah tercatat pada transaksi masuk atau keluar demi menjaga integritas data audit.

#### Modul 4: Manajemen Master Data Kategori, Supplier, dan Proyek
- **FR-KAT-01 s/d 04 (Kategori Material)**: Fasilitas CRUD pengelompokan jenis material dengan validasi nama unik dan proteksi hapus jika kategori masih memayungi material terdaftar.
- **FR-SUP-01 s/d 05 (Data Supplier)**: Fasilitas CRUD vendor pemasok material (nama badan usaha, kontak person, telepon, email, alamat kantor) dan proteksi hapus jika vendor memiliki riwayat pasokan barang.
- **FR-PRJ-01 s/d 05 (Data Proyek)**: Fasilitas CRUD proyek konstruksi (nama proyek, lokasi lapangan, tanggal mulai, target selesai, status pelaksanaan: `aktif`, `selesai`, `ditunda`) dan proteksi hapus jika proyek telah menerima alokasi material.

#### Modul 5: Monitoring Stok Inventori
- **FR-STOK-01 (Tabel Inventori Terpusat)**: Menampilkan ketersediaan seluruh material, batas minimum, harga, dan indikator status stok (*Aman* [Hijau], *Kritis/Menipis* [Kuning/Merah], *Habis* [Merah Gelap]).
- **FR-STOK-02 (Penyaringan Status Stok)**: Memfasilitasi filter ketersediaan stok berdasarkan status kritis atau berdasarkan kategori material.

#### Modul 6: Transaksi Material Masuk (Inbound Logistics)
- **FR-IN-01 (Pencatatan Masuk)**: Admin mencatat penerimaan barang dengan memilih Material, Supplier pengirim, Proyek (opsional), Jumlah Masuk, Tanggal, dan Keterangan.
- **FR-IN-02 (Nomor Referensi Masuk Otomatis)**: Sistem men-generate nomor dokumen unik format `IN-YYYYMMDD-XXXX`.
- **FR-IN-03 (Penambahan Stok Atomik)**: Sistem otomatis menambahkan stok fisik master material sebesar jumlah yang diterima di dalam blok `DB::transaction()`.
- **FR-IN-04 (Pembatalan Transaksi Masuk)**: Jika transaksi dibatalkan/dihapus, sistem secara otomatis mengurangi kembali stok fisik material terkait untuk menjaga keakuratan saldo gudang.

#### Modul 7: Transaksi Material Keluar (Outbound Logistics)
- **FR-OUT-01 (Pencatatan Distribusi Keluar)**: Admin mendistribusikan material ke proyek konstruksi aktif dengan menentukan Material, Proyek Tujuan, Jumlah Keluar, Tanggal, dan Keterangan.
- **FR-OUT-02 (Proteksi Stok Minus)**: Sistem memeriksa ketersediaan: jika `jumlah_keluar > stok_tersedia`, transaksi ditolak dan sistem melempar `ValidationException` disertai pesan spesifik sisa stok saat ini.
- **FR-OUT-03 (Nomor Referensi Keluar Otomatis)**: Sistem men-generate kode dokumen unik format `OUT-YYYYMMDD-XXXX`.
- **FR-OUT-04 (Pemotongan Stok Atomik)**: Sistem memotong kuantitas stok fisik material secara otomatis seketika data transaksi tersimpan.
- **FR-OUT-05 (Pembatalan Transaksi Keluar)**: Jika transaksi keluar dibatalkan/dihapus, stok material otomatis dikembalikan (*increment*) ke saldo gudang.

#### Modul 8: Laporan & Ekspor Dokumen
- **FR-REP-01 (Filter Periode & Material)**: Admin dapat menyaring pergerakan barang berdasarkan parameter rentang tanggal (`tanggal_dari` s/d `tanggal_sampai`) dan memilih spesifik material.
- **FR-REP-02 (Rekapitulasi Ganda)**: Laporan menyajikan dua tabel terpisah (Tabel Masuk dan Tabel Keluar), akumulasi total volume, frekuensi transaksi, dan saldo akhir.
- **FR-REP-03 (Ekspor Dokumen PDF)**: Sistem men-generate dokumen resmi siap cetak format PDF berkop PT Tagamon Artha Selaras menggunakan library `DomPDF`.
- **FR-REP-04 (Ekspor Berkas Excel)**: Sistem menghasilkan spreadsheet berekstensi `.xlsx` terstruktur dan siap olah menggunakan library `Maatwebsite Excel`.

---

### 3.2 Diagram Arsitektur & Relasi Sistem

Seluruh diagram sistem telah dirancang dan diekspor ke dalam folder `Diagram PNG/` untuk dokumentasi teknis ini.

#### 3.2.1 Use Case Diagram
Diagram use case memetakan interaksi Aktor **Admin Logistik** terhadap 14 Base Use Case, penjabaran relasi **`<<extend>>`** untuk seluruh aksi CRUD, serta relasi **`<<include>>`** untuk aturan proteksi otomatis:

![Use Case Diagram](Diagram%20PNG/Usecase.drawio.png)
*Gambar 3.1 Use Case Diagram Sistem Informasi Manajemen Logistik Material PT Tagamon Artha Selaras*

#### 3.2.2 Class Diagram
Class diagram menggambarkan struktur kelas Model Eloquent (`app/Models`), Controller (`app/Http/Controllers`), atribut basis data, metode, serta hubungan asosiasi dan kardinalitas multiplicity:

![Class Diagram](Diagram%20PNG/ClassDiagram.drawio.png)
*Gambar 3.2 Class Diagram Arsitektur Database & Controller Logistik Material*

---

### 3.3 Use Case Scenarios

Berikut adalah tabel skenario use case utama yang merepresentasikan fungsionalitas sistem:

#### Skenario 1: Melakukan Login Akun
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Melakukan Login (UC-02 / AD-02 / SD-02) |
| **Scenario** | Admin Logistik melakukan autentikasi untuk mengakses modul internal sistem logistik. |
| **Triggering Event** | Pengguna membuka halaman `/login` dan memasukkan kredensial email serta kata sandi. |
| **Brief Description** | Sistem memverifikasi kredensial pengguna terhadap basis data menggunakan pencocokan hash Bcrypt. Jika valid, sistem membuat sesi login dan mengarahkan ke dashboard. |
| **Actors** | Admin Logistik |
| **Related Use** | Registrasi Akun, Memverifikasi Kredensial Pengguna (`<<include>>`), Logout |
| **Stakeholders** | Admin Logistik, Pimpinan Proyek, Administrator Sistem |
| **Preconditions** | Pengguna belum terautentikasi dan memiliki akun aktif di database. |
| **Postconditions** | Sesi pengguna aktif tercatat dan sistem menampilkan Dashboard utama. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Mengakses rute `/login`. | 2. Menampilkan antarmuka form login bertema frosted glass. |
| | 3. Memasukkan alamat email dan kata sandi. | |
| | 4. Menekan tombol "Masuk ke Dashboard". | 5. Menerima request POST `/login` dan memvalidasi kelengkapan form. |
| | | 6. Mengeksekusi `Auth::attempt()` dan mencocokkan hash Bcrypt ke tabel `users`. |
| | | 7. Mengatur ulang (*regenerate*) Session ID untuk mencegah session fixation. |
| | | 8. Mengalihkan (*redirect*) pengguna ke halaman `/dashboard`. |
| **Exception Conditions** | Kredensial salah: Sistem menolak login dan menampilkan alert merah *"Email atau password yang kamu masukkan salah"*. |

---

#### Skenario 2: Menampilkan Informasi Dashboard & Grafik
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Menampilkan Informasi Dashboard & Grafik (UC-05 / AD-05 / SD-05) |
| **Scenario** | Admin Logistik memantau ringkasan metrik inventori, grafik mingguan, dan status proyek aktif. |
| **Triggering Event** | Admin mengklik menu "Dashboard" pada navigasi sidebar. |
| **Brief Description** | Sistem melakukan query agregasi pada database untuk menghitung total material, mutasi hari ini, stok kritis, dan menyiapkan dataset 7 hari terakhir untuk Chart.js. |
| **Actors** | Admin Logistik |
| **Related Use** | Menampilkan Notifikasi Stok Kritis, Menampilkan Informasi Stok Material |
| **Stakeholders** | Admin Logistik, Project Manager |
| **Preconditions** | Pengguna telah terautentikasi (login aktif). |
| **Postconditions** | Halaman dashboard tampil lengkap dengan kartu statistik dan grafik visual. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Memilih menu navigasi "Dashboard". | 2. Menjalankan `DashboardController::index()`. |
| | | 3. Mengambil agregasi metrik dari model `Material`, `MaterialMasuk`, `MaterialKeluar`, dan `Proyek`. |
| | | 4. Menghitung akumulasi volume mutasi 7 hari terakhir dan menginisialisasi Chart.js. |
| | | 5. Merender tampilan `dashboard.blade.php`. |
| | 6. Memantau visualisasi grafik dan kartu metrik logistik. | |
| **Exception Conditions** | Koneksi database terputus: Sistem menampilkan error page HTTP 500. |

---

#### Skenario 3: Menampilkan Notifikasi Stok Kritis (Header Alert)
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Menampilkan Notifikasi Stok Kritis (UC-06 / AD-06 / SD-06) |
| **Scenario** | Admin Logistik mendeteksi ketersediaan material yang telah menyentuh batas minimum melalui lonceng notifikasi. |
| **Triggering Event** | Pengguna berada di halaman aplikasi mana saja dan melihat badge merah pada lonceng navigasi atas. |
| **Brief Description** | View Composer global (`AppServiceProvider`) secara reaktif mengambil material dengan kondisi `stok <= stok_minimum` dan menampilkannya pada dropdown interaktif Alpine.js. |
| **Actors** | Admin Logistik |
| **Related Use** | Menampilkan Informasi Stok Material |
| **Stakeholders** | Admin Logistik, Bagian Pengadaan (*Procurement*) |
| **Preconditions** | Sesi login aktif dan terdapat material di gudang dengan stok $\le$ batas minimum. |
| **Postconditions** | Daftar material kritis tampil pada pop-up lonceng dengan tautan langsung ke detail stok. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Mengakses halaman aplikasi mana saja. | 2. View Composer mengeksekusi `Material::whereColumn('stok', '<=', 'stok_minimum')`. |
| | | 3. Menampilkan badge merah bertuliskan jumlah item kritis pada ikon lonceng header. |
| | 4. Mengklik ikon lonceng notifikasi. | 5. Alpine.js membuka pop-up dropdown daftar material kritis dan sisa unitnya. |
| | 6. Mengklik tombol "Lihat Semua Stok". | 7. Mengarahkan browser ke rute `/stok-material?status=menipis`. |
| **Exception Conditions** | Tidak ada stok kritis: Lonceng tidak memunculkan badge merah dan dropdown menampilkan pesan *"Seluruh stok material dalam kondisi aman"*. |

---

#### Skenario 4: Menambahkan Master Data Material Baru
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Menambahkan Data Material (UC-09 / AD-09 / SD-09) |
| **Scenario** | Admin Logistik mendaftarkan jenis material konstruksi baru ke dalam katalog sistem. |
| **Triggering Event** | Admin menekan tombol "Tambah Material" pada halaman Data Material. |
| **Brief Description** | Sistem memvalidasi kelengkapan form, memastikan keunikan kode material, dan menyimpan record ke tabel `materials`. |
| **Actors** | Admin Logistik |
| **Related Use** | Mengelola Data Material, Mengelola Kategori Material |
| **Stakeholders** | Admin Logistik, Surveyor Lapangan |
| **Preconditions** | Admin telah login dan minimal satu kategori material telah terdaftar di database. |
| **Postconditions** | Record material baru tersimpan dan muncul di daftar katalog material. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Membuka menu "Data Material" dan klik "Tambah Material". | 2. Menampilkan form input master material (`data-material.create`). |
| | 3. Mengisi Kode Material, Nama, Kategori, Satuan, Stok Minimum, dan Harga. | |
| | 4. Menekan tombol "Simpan Material". | 5. Memvalidasi format input dan keunikan `kode_material` via form request. |
| | | 6. Menyimpan data record baru ke tabel `materials` dengan default stok = 0. |
| | | 7. Me-redirect ke `/data-material` dengan flash message *"Material berhasil ditambahkan"*. |
| **Exception Conditions** | Kode material duplikat atau form kosong: Sistem menolak penyimpanan dan menampilkan pesan validasi error pada form. |

---

#### Skenario 5: Mencatat Transaksi Material Masuk (Inbound Logistics)
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Mencatat Transaksi Material Masuk (UC-28 / AD-28 / SD-28) |
| **Scenario** | Admin Logistik mencatat penerimaan kiriman material konstruksi dari vendor pemasok ke gudang. |
| **Triggering Event** | Pengguna menekan tombol "Catat Material Masuk" pada modul Material Masuk. |
| **Brief Description** | Sistem memvalidasi form penerimaan, men-generate nomor referensi otomatis `IN-...`, menyimpan riwayat transaksi, dan menambah stok fisik material secara atomik via `DB::transaction()`. |
| **Actors** | Admin Logistik |
| **Related Use** | Mengelola Transaksi Material Masuk, Menambah Stok Otomatis (`<<include>>`) |
| **Stakeholders** | Admin Logistik, Vendor Supplier, Petugas Penerimaan Gudang |
| **Preconditions** | Master data material dan vendor supplier telah terdaftar di sistem. |
| **Postconditions** | Record mutasi masuk tersimpan dan angka stok fisik material bertambah secara otomatis. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Membuka menu "Material Masuk" dan klik "Catat Material Masuk". | 2. Menampilkan form pencatatan penerimaan material (`material-masuk.create`). |
| | 3. Memilih Material, Supplier, Proyek (opsional), Jumlah Masuk, Tanggal, dan Keterangan. | |
| | 4. Menekan tombol "Simpan Penerimaan". | 5. Memvalidasi data input dan men-generate no referensi `IN-YYYYMMDD-XXXX`. |
| | | 6. Memulai blok transaksi database atomik (`DB::transaction`). |
| | | 7. Melakukan insert record ke tabel `material_masuks`. |
| | | 8. Menjalankan `Material::increment('stok', $jumlah)` untuk menambah stok fisik. |
| | | 9. Meng-commit transaksi database dan me-redirect ke index dengan notifikasi sukses. |
| **Exception Conditions** | Kegagalan koneksi database saat eksekusi: Seluruh perubahan di-rollback otomatis sehingga angka stok tidak mengalami selisih. |

---

#### Skenario 6: Mencatat Transaksi Material Keluar (Outbound & Proteksi Stok Minus)
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Mencatat Transaksi Material Keluar (UC-32 / AD-32 / SD-32) |
| **Scenario** | Admin mendistribusikan material dari gudang ke proyek konstruksi aktif dengan pengawasan stok fisik. |
| **Triggering Event** | Pengguna menekan tombol "Catat Pengeluaran" pada modul Material Keluar. |
| **Brief Description** | Sistem memverifikasi ketersediaan stok fisik di gudang. Jika stok mencukupi, sistem memotong stok dan menyimpan mutasi; jika tidak, transaksi ditolak (*anti-negative inventory*). |
| **Actors** | Admin Logistik |
| **Related Use** | Mengelola Transaksi Material Keluar, Proteksi Stok Minus (`<<include>>`), Mengurangi Stok Otomatis (`<<include>>`) |
| **Stakeholders** | Admin Logistik, Site Manager Proyek, Pimpinan Proyek |
| **Preconditions** | Proyek tujuan aktif dan material yang dipilih memiliki stok fisik di gudang > 0. |
| **Postconditions** | Record pengeluaran tersimpan, stok material berkurang, dan log alokasi proyek tercatat. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Membuka menu "Material Keluar" dan klik "Catat Pengeluaran". | 2. Menampilkan form pengeluaran barang (`material-keluar.create`). |
| | 3. Memilih Material, Proyek Tujuan, Jumlah Keluar, Tanggal, dan Keterangan. | |
| | 4. Menekan tombol "Keluarkan Material". | 5. Memvalidasi input dan memeriksa: `if ($material->stok < $request->jumlah)`. |
| | | **[Cabang Validasi: Stok Cukup]** |
| | | 6. Men-generate nomor referensi dokumen unik `OUT-YYYYMMDD-XXXX`. |
| | | 7. Menjalankan `DB::transaction()`: insert ke `material_keluars` dan kurangi stok (`decrement`). |
| | | 8. Commit transaksi database dan redirect ke `/material-keluar` dengan pesan sukses. |
| **Exception Conditions** | **Stok Tidak Mencukupi**: Transaksi ditolak. Sistem melempar `ValidationException` dengan pesan error: *"Stok tidak mencukupi. Sisa stok saat ini: X (satuan)"*. Angka stok tidak berubah. |

---

#### Skenario 7: Mengekspor Laporan Arus Material ke Format PDF
| Komponen | Deskripsi |
| :--- | :--- |
| **Use Case** | Mengekspor Laporan ke Format PDF (UC-37 / AD-37 / SD-37) |
| **Scenario** | Admin mengunduh berkas laporan rekapitulasi mutasi material dalam format dokumen PDF resmi siap cetak. |
| **Triggering Event** | Pengguna menentukan filter tanggal dan menekan tombol "Ekspor PDF" di halaman Laporan. |
| **Brief Description** | Sistem memproses parameter filter, mengambil data rekapitulasi masuk dan keluar, me-render template PDF berkop PT Tagamon, dan men-stream berkas biner ke browser. |
| **Actors** | Admin Logistik |
| **Related Use** | Mengelola Laporan Arus Material, Menyaring Rekapitulasi Arus Material |
| **Stakeholders** | Admin Logistik, Manajemen PT Tagamon Artha Selaras, Auditor Internal |
| **Preconditions** | Admin berada di halaman laporan `/laporan` dan telah menentukan filter tanggal. |
| **Postconditions** | Berkas PDF resmi `laporan-arus-material.pdf` terunduh di perangkat pengguna. |
| **Flow of Activities** | **Aktor (Admin Logistik)** | **Sistem** |
| | 1. Mengakses menu "Laporan Arus Material". | 2. Menampilkan halaman laporan dengan rekapitulasi ganda (Masuk & Keluar). |
| | 3. Memasukkan rentang `tanggal_dari`, `tanggal_sampai`, dan memilih filter material. | |
| | 4. Menekan tombol "Ekspor PDF". | 5. Menerima request `GET /laporan/export?format=pdf&...`. |
| | | 6. Mengeksekusi query mutasi material sesuai parameter filter. |
| | | 7. Mengompilasi template Blade `laporan.pdf` menggunakan pustaka `Barryvdh DomPDF`. |
| | | 8. Mengirimkan file stream unduhan dokumen PDF dengan status HTTP 200. |
| **Exception Conditions** | Data mutasi kosong pada rentang tanggal: PDF tetap berhasil di-generate dengan tabel menampilkan keterangan *"Tidak ada transaksi pada periode ini"*. |

---

## BAB IV: NON-FUNCTIONAL REQUIREMENTS

### 4.1 Performance Requirements
1. **Waktu Respon Halaman (*Page Load Time*)**: Waktu muat rata-rata setiap halaman tidak boleh melebihi **1,5 detik** pada koneksi internet standar (kecepatan unduh $\ge 10$ Mbps).
2. **Optimasi Query Database**: Pengambilan data relasional (seperti master material beserta kategori dan riwayat transaksi) wajib menerapkan teknik **Eager Loading** (`with(['kategori', 'supplier', 'proyek'])`) untuk mengeliminasi inefisiensi masalah $N+1$ query.
3. **Paginasi Data**: Seluruh tabel transaksi (Material Masuk, Material Keluar, Data Material) wajib membatasi muatan data maksimal **10 hingga 25 baris per halaman** menggunakan metode paginasi server-side Laravel (`paginate()`).
4. **Efisiensi Kompilasi PDF**: Pembangkitan dokumen PDF laporan dengan volume hingga 500 transaksi harus selesai dalam waktu kurang dari **3 detik**.

### 4.2 Safety Requirements
1. **Pencegahan Stok Minus (*Zero Deficit Guarantee*)**: Sistem menerapkan proteksi ganda pada logika controller dan database untuk memastikan stok barang gudang tidak pernah bernilai negatif ($stok \ge 0$).
2. **Integritas Atomik (*Atomic Transactions*)**: Setiap operasi mutasi barang yang melibatkan lebih dari satu tabel wajib dibungkus di dalam blok `DB::transaction()`. Jika terjadi kegagalan jaringan atau server di tengah proses, seluruh perubahan dibatalkan (*rollback*) secara otomatis.
3. **Proteksi Referensial (*Referential Integrity*)**: Master data yang telah memiliki keterkaitan historis dilarang dihapus secara langsung. Sistem wajib menghentikan perintah delete dan menampilkan pesan edukatif bahwa entitas terkait masih memiliki riwayat transaksi.
4. **Pencadangan Basis Data (*Database Backup*)**: Database MySQL dikonfigurasi untuk mendukung pencadangan berkala (*dump backup*) agar data riwayat logistik dapat dipulihkan (*disaster recovery*) jika terjadi gangguan perangkat keras server.

### 4.3 Software Quality Attributes
1. **Keamanan (*Security*)**:
   - **Enkripsi Sandi**: Password akun disimpan menggunakan hashing adaptif satu arah `Bcrypt` dengan *cost factor* 12.
   - **Proteksi Form Web**: Setiap formulir input dilindungi token `CSRF` (*Cross-Site Request Forgery*) untuk mencegah pemalsuan permintaan antar-situs.
   - **Sanitasi SQL Injection**: Seluruh komunikasi query database menggunakan *PDO Prepared Statements* yang terotomatisasi oleh Eloquent ORM.
   - **Sanitasi Output XSS**: Seluruh output data teks disanitasi otomatis oleh Blade Templating Engine (`{{ $data }}`).
2. **Keandalan (*Reliability*)**: Sistem dirancang untuk memiliki tingkat ketersediaan (*uptime*) minimal **99%**, dengan kemampuan penanganan *exception handling* komprehensif tanpa menampilkan pesan *fatal error dump* kepada pengguna akhir.
3. **Usability (Kemudahan Penggunaan)**: Desain antarmuka memadukan estetika *industrial modern* dengan kontras rasio warna standar WCAG AA, palet warna Tagamon Red & Dark Slate, navigasi sidebar intuitif, serta umpan balik visual (*toast notification & badge status*) yang informatif.
4. **Portabilitas & Responsivitas**: Sistem dapat diakses mulus tanpa distorsi antarmuka pada berbagai peramban web modern (*cross-browser compatibility*) serta menyesuaikan ukuran layar secara fluid dari smartphone hingga desktop monitor.

---

## BAB V: DATA REQUIREMENTS

### 5.1 Input Requirements
Tabel berikut merangkum seluruh parameter masukan data utama pada sistem:

| Modul Masukan | Field / Atribut Data | Tipe Data | Validasi & Batasan Aturan |
| :--- | :--- | :--- | :--- |
| **Registrasi Akun** | `name`<br>`email`<br>`password`<br>`password_confirmation` | String<br>Email<br>String<br>String | Wajib diisi, maks 255 karakter.<br>Wajib format email valid, unik di tabel `users`.<br>Wajib diisi, minimal 8 karakter.<br>Wajib identik dengan password. |
| **Master Material** | `kode_material`<br>`nama`<br>`kategori_material_id`<br>`satuan`<br>`stok_minimum`<br>`harga`<br>`deskripsi` | String<br>String<br>BigInt<br>String<br>Integer<br>Decimal<br>Text | Wajib diisi, unik di tabel `materials`, format kode alfa-numerik.<br>Wajib diisi, maks 255 karakter.<br>Wajib valid terhadap ID di tabel `kategori_materials`.<br>Wajib diisi (sak, batang, m³, kg, unit, lembar).<br>Wajib angka integer $\ge 0$.<br>Wajib numerik $\ge 0$.<br>Opsional, deskripsi spesifikasi fisik material. |
| **Master Supplier** | `nama`<br>`kontak_person`<br>`telepon`<br>`email`<br>`alamat` | String<br>String<br>String<br>Email<br>Text | Wajib diisi, nama badan usaha pemasok.<br>Wajib diisi, nama penanggung jawab vendor.<br>Wajib diisi, format nomor telepon Indonesia (10–15 digit).<br>Opsional, format email valid.<br>Wajib diisi, alamat lengkap kantor/gudang vendor. |
| **Master Proyek** | `nama`<br>`lokasi`<br>`tanggal_mulai`<br>`tanggal_selesai`<br>`status` | String<br>String<br>Date<br>Date<br>Enum | Wajib diisi, nama proyek konstruksi.<br>Wajib diisi, lokasi pembangunan fisik.<br>Wajib format tanggal valid (YYYY-MM-DD).<br>Wajib tanggal sama atau setelah tanggal mulai.<br>Wajib salah satu opsi: `aktif`, `selesai`, `ditunda`. |
| **Material Masuk** | `material_id`<br>`supplier_id`<br>`proyek_id`<br>`jumlah`<br>`tanggal`<br>`keterangan` | BigInt<br>BigInt<br>BigInt<br>Integer<br>Date<br>Text | Wajib valid terhadap ID di tabel `materials`.<br>Wajib valid terhadap ID di tabel `suppliers`.<br>Opsional, relasi proyek terkait jika penerimaan khusus.<br>Wajib angka integer $> 0$.<br>Wajib tanggal penerimaan fisik barang.<br>Opsional, catatan surat jalan pengiriman. |
| **Material Keluar** | `material_id`<br>`proyek_id`<br>`jumlah`<br>`tanggal`<br>`keterangan` | BigInt<br>BigInt<br>Integer<br>Date<br>Text | Wajib valid terhadap ID di tabel `materials`.<br>Wajib valid terhadap ID di tabel `proyeks`.<br>Wajib integer $> 0$ dan $\le$ sisa stok fisik gudang saat ini.<br>Wajib tanggal pengeluaran material.<br>Opsional, nomor SPK / peruntukan pekerjaan konstruksi. |
| **Filter Laporan** | `tanggal_dari`<br>`tanggal_sampai`<br>`material_id` | Date<br>Date<br>BigInt | Wajib format tanggal awal.<br>Wajib format tanggal akhir ($\ge tanggal\_dari$).<br>Opsional, filter spesifik varian material tertentu. |

### 5.2 Output Requirements
1. **Output Antarmuka Layar (*Display Output*)**:
   - Kartu metrik total stok, rekap mutasi harian, dan ringkasan persentase ketersediaan.
   - Grafik interaktif Chart.js arus pergerakan material (garis hijau untuk masuk, garis merah untuk keluar).
   - Badge warna status ketersediaan inventori: *Aman* (Hijau), *Menipis* (Kuning), *Habis* (Merah).
   - Notifikasi toast mengonfirmasi keberhasilan penambahan, perubahan, dan pembatalan transaksi.
   - Kotak dialog peringatan penolakan jika transaksi pengeluaran melebihi batas ketersediaan barang.
2. **Output Dokumen Ekspor (*Exported File Output*)**:
   - **Dokumen PDF (`.pdf`)**: Berkas cetak laporan resmi berukuran kertas A4 dengan orientasi *Landscape*, dilengkapi kop logo PT Tagamon Artha Selaras, metadata periode tanggal, tabel ringkasan masuk, tabel ringkasan keluar, serta kolom tanda tangan pengesahan logistik.
   - **Spreadsheet Excel (`.xlsx`)**: Lembar kerja spreadsheet terstruktur dengan penataan header kolom otomatis, format pemisah ribuan (*accounting format*), dan kalkulasi otomatis total kuantitas mutasi.

---

## BAB VI: INTERFACE REQUIREMENTS

### 6.1 User Interface
Antarmuka pengguna pada Sistem Informasi Manajemen Logistik Material PT Tagamon Artha Selaras dirancang dengan memadukan aspek ergonomi kerja industri dan estetika antarmuka modern.

Karakteristik antarmuka meliputi:
1. **Palet Warna & Tipografi**:
   - Skema warna: *Slate Dark Theme* (`#0f172a`, `#1e293b`) dipadukan dengan aksen korporat *Tagamon Crimson Red* (`#dc2626`) untuk merepresentasikan identitas perusahaan konstruksi yang kokoh dan profesional.
   - Tipografi: Menggunakan font sans-serif modern (Helvetica / Inter / Poppins) dengan variasi bobot reguler dan *semi-bold* untuk memastikan keterbacaan angka metrik tinggi.
2. **Layout & Navigasi**:
   - **Sidebar Navigasi Kiri**: Memuat logo resmi PT Tagamon Artha Selaras, link menu Dashboard, Monitoring Stok, Data Material, Kategori, Supplier, Proyek, Transaksi Masuk, Transaksi Keluar, dan Laporan.
   - **Top Navigation Bar**: Memuat indikator status sistem, breadcrumb navigasi rute aktif, ikon lonceng notifikasi kritis reaktif Alpine.js, serta avatar profil pengguna dengan menu pop-up logout.
   - **Area Kerja Utama**: Berisi kartu statistik metrik, tabel data dengan fitur sortasi kolom, tombol aksi berwarna kontras (*Primary Red, Success Green, Danger Red*), serta form modal input responsif.

### 6.2 Hardware Interface
1. **Perangkat Sisi Klien (Client Device)**:
   - Komputer PC atau Laptop dengan prosesor setara Intel Core i3 / AMD Ryzen 3 atau lebih tinggi.
   - Memori RAM minimal 4 GB.
   - Monitor display dengan resolusi minimal 1366 x 768 piksel (resolusi yang direkomendasikan: 1920 x 1080 piksel).
   - Mouse dan keyboard standar.
   - Perangkat tablet atau smartphone berbasis Android / iOS dengan layar sentuh (touchscreen) beresolusi minimal 720p.
2. **Perangkat Sisi Server (Server Infrastructure)**:
   - Dedicated Server atau Cloud Virtual Private Server (VPS).
   - Processor: Minimal 2 Core vCPU (Rekomendasi: 4 Core vCPU @ 2.4 GHz).
   - RAM: Minimal 4 GB (Rekomendasi: 8 GB untuk kompilasi PDF dan ekspor Excel bervolume besar).
   - Storage: Solid State Drive (SSD / NVMe) minimal 40 GB untuk penampungan file log dan database MySQL.

### 6.3 Software Interface
1. **Sistem Operasi Server**: Ubuntu Linux 22.04 LTS Server / Microsoft Windows Server 2022.
2. **Bahasa Pemrograman & Runtime**: PHP versi 8.2 / 8.4 dengan ekstensi wajib: `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`.
3. **Database Management System**: MySQL Community Server versi 8.0+ menggunakan InnoDB storage engine dengan dukungan fitur *foreign key cascade/restrict* dan *transaction savepoints*.
4. **Backend Web Framework**: Laravel Framework versi 12.x LTS.
5. **Frontend Asset Bundler**: Node.js 20+, NPM, Vite 5+, Tailwind CSS 3+, dan Alpine.js 3+.
6. **Pustaka Ekspor Pihak Ketiga**:
   - `barryvdh/laravel-dompdf` (v3.x) untuk konversi view Blade ke dokumen binary PDF.
   - `maatwebsite/excel` (v3.x) yang membungkus `phpoffice/phpspreadsheet` untuk kompilasi berkas Excel `.xlsx`.
7. **Peramban Klien**: Google Chrome, Mozilla Firefox, Microsoft Edge, atau Apple Safari versi rilis stabil terkini.

### 6.4 Communication Interface
1. **Protokol Jaringan Web**: Komunikasi antara browser klien dan server web dijalankan melalui protokol **HTTP versi 1.1 / HTTP/2**, dan sangat direkomendasikan menggunakan protokol aman **HTTPS** terenkripsi sertifikat SSL/TLS (Port 443) pada lingkungan produksi.
2. **Komunikasi Database**: Aplikasi berkomunikasi dengan basis data MySQL melalui protokol TCP/IP internal pada port default `3306` menggunakan driver PDO aman ber-autentikasi kredensial terlindungi di file konfigurasi `.env`.
3. **Format Pertukaran Data**: Pertukaran data request dan response memanfaatkan format standar HTML5 untuk rendering tampilan Blade serta format **JSON** (*JavaScript Object Notation*) untuk komunikasi reaktif notifikasi dan data visualisasi grafik Chart.js.

---

## BAB VII: PENUTUP & PENGESAHAN

Dokumen Software Requirements Specification (SRS) versi 1.0 ini disusun dengan mematuhi standar rekayasa perangkat lunak, struktur kebutuhan Capstone Project UNJANI, dan diselaraskan penuh dengan dokumen kontrak kerja sama Tim Matrik (Kelompok 22). Dokumen ini mengikat secara profesional dan teknis sebagai pedoman implementasi, pengujian, dan serah terima sistem kepada PT Tagamon Artha Selaras.

Cimahi, 9 November 2026

**Mengetahui dan Menyetujui:**

| Peran | Nama Penanggung Jawab | Tanda Tangan / Persetujuan |
| :--- | :--- | :---: |
| **Dosen Pembimbing** | Puspita Nurul Sabrina, S.Kom., M.T. <br>*(NIDN: 412190585)* | *(Disetujui)* |
| **Project Manager** | Asep Tatang <br>*(NIM: 2350081030)* | *(Disetujui)* |
| **System Analyst & UI/UX** | Bilal Sapta Nugraha <br>*(NIM: 2350081024)* | *(Disetujui)* |
| **Lead Developer** | Fifin Agustiana <br>*(NIM: 2350081104)* | *(Disetujui)* |
| **QA / Test Engineer** | Bagus Dwi Putra Setiawan <br>*(NIM: 2350081042)* | *(Disetujui)* |
