# Laporan Pengujian & Analisis Aplikasi Manajemen Servis Hardware (Kuathan Kemhan)

| Informasi | Detail |
| :--- | :--- |
| **Aplikasi** | Aplikasi Manajemen Servis Hardware — Direktorat Jenderal Kekuatan Pertahanan (Kuathan), Kementerian Pertahanan RI |
| **URL Target** | `https://service-hardware.listapp.my.id/login` |
| **Tanggal Pengujian** | 25 November 2026 |
| **Metode Pengujian** | Pengujian eksploratif & fungsional end-to-end multi-role via `agent-browser` (Chromium CDP) |
| **Stack Teridentifikasi** | Laravel 12.65.0, PHP 8.3.37, Inertia.js (SPA), MySQL |
| **Akun/Role Diuji** | 5 Role Dev Mode (`admin_datin`, `staff_datin`, `teknisi`, `ka_subdit`, `user`) + 2 Role teridentifikasi di Master Pengguna (`superadmin`, `petugas_piket`) |

---

## 1. Ringkasan Eksekutif

Aplikasi **Manajemen Servis Hardware (Kuathan Kemhan)** menyediakan pengelolaan permintaan perbaikan perangkat keras TIK mulai dari pengajuan tiket, penerimaan Datin, penugasan teknisi, perbaikan, persetujuan biaya, pemantauan SLA, hingga pelaporan analitik dengan ekspor CSV/Excel/PDF dan kontrol akses berbasis peran (RBAC) yang ketat di sisi server (`HTTP 403 Forbidden`).

Dari hasil pengujian menyeluruh terhadap seluruh menu, form, filter, ekspor, hak akses lintas-role, dan alur end-to-end tiket, ditemukan **12 isu terkonfirmasi** yang terdiri atas **2 Critical (Blocker)**, **2 High**, **7 Medium**, dan **1 Low (UI/UX & Lokalisasi)**.

| Tingkat Keparahan | Jumlah | Sorotan Utama |
| :--- | :---: | :--- |
| **Critical (P0 / Blocker)** | **2** | 1) Seluruh tombol transisi status tiket (`Terima Tiket`, `Tolak Tiket`, `Batalkan`) crash JavaScript `TypeError` sehingga tiket terkunci di `Diajukan`.<br>2) `POST /master/lokasi` gagal `HTTP 500` (`Field 'path' doesn't have a default value`) sekaligus membocorkan stack trace & detail DB karena `APP_DEBUG=true`. |
| **High** | **2** | 1) Upload lampiran tiket di `/tiket/buat` gagal bahkan untuk gambar PNG valid (`foto.0 harus berupa gambar.`) serta kontradiksi dukungan PDF.<br>2) Tombol `Dev Mode` (login 1-klik 5 role) aktif di domain publik & `admin_datin` memiliki akses opsi role `superadmin`. |
| **Medium** | **7** | Link Dashboard `ka_subdit` → 403; tombol Ekspor CSV Audit Log `admin_datin` → 403; pencarian & filter kategori `/tiket` tidak sinkron dengan input teks bebas; kolom `PERANGKAT` tampil `—` di 2 halaman; Audit Log & Notifikasi tidak tercatat; inkonsistensi metrik SLA; kebocoran menu `Penugasan Saya` pada role non-teknisi. |
| **Low** | **1** | Format timestamp mentah ISO-8601 UTC (`...Z`), campuran bahasa EN/ID, ketidakkonsistenan label login, grafik donut dashboard terpotong, stepper 9-tahap overflow. |

---

## 2. Arsitektur Role & Matriks Hak Akses (RBAC)

### 2.1 Daftar Role dalam Sistem

Berdasarkan modal **Dev Mode** pada halaman login dan data pada **Master Pengguna** (`/master/pengguna`), sistem mendefinisikan **7 role** dengan 8 akun terdaftar:

| No | Kode Role | Nama Akun Terdaftar | Email | NRP/NIP | Tersedia di Dev Mode? | Redirect Pasca-Login |
| :-: | :--- | :--- | :--- | :--- | :---: | :--- |
| 1 | `superadmin` | Super Administrator / Demo Super Admin | `superadmin@kuathan.go.id` / `superadmin@demo.test` | `000000000000000001` / `900000000000000001` | Tidak | _(tidak diuji langsung)_ |
| 2 | `admin_datin` | Demo Admin Datin | `admin.datin@demo.test` | `900000000000000002` | **Ya** | `/dashboard` |
| 3 | `staff_datin` | Demo Staff Datin | `staff.datin@demo.test` | `900000000000000003` | **Ya** | `/dashboard` |
| 4 | `teknisi` | Demo Teknisi | `teknisi@demo.test` | `900000000000000004` | **Ya** | `/tiket` |
| 5 | `ka_subdit` | Demo Ka Subdit | `kasubdit@demo.test` | `900000000000000005` | **Ya** | `/dashboard` |
| 6 | `user` | Demo Pengguna | `user@demo.test` | `900000000000000006` | **Ya** | `/tiket` |
| 7 | `petugas_piket` | Demo Petugas Piket | `petugas.piket@demo.test` | `900000000000000007` | Tidak | _(tidak diuji langsung)_ |

> **Catatan Anomali Role:**
> - Role `petugas_piket` ada pada tabel Master Pengguna, namun **tidak muncul** dalam dropdown `Role*` pada modal **Tambah Pengguna**.
> - Role `teknisi` dan `user` diarahkan ke `/tiket` saat login, namun tetap memiliki menu `Dashboard` di sidebar dan dapat mengakses `/dashboard`.

### 2.2 Ringkasan Tanggung Jawab Per Role (5 Role Diuji)

1. **`admin_datin` (Admin Bagian Data & Informasi)**
   - Mengelola penuh (CRUD) seluruh 6 modul **Master Data** (Satker/Unit, Pengguna, Teknisi, Lokasi, Jenis Kerusakan, Jenis Service).
   - Menerima, menolak, atau membatalkan tiket masuk (`Diajukan`), mengajukan tiket servis, melihat monitoring Status Servis & SLA, melihat seluruh 5 jenis Laporan + ekspor, serta mengakses **Audit Log**.
   - **Tidak** memiliki akses ke halaman **Persetujuan Biaya** (`/approval` → `403`).
2. **`staff_datin` (Staff Bagian Data & Informasi)**
   - Akses **Read-Only** terhadap seluruh 6 modul Master Data (tanpa tombol Tambah/Ubah/Hapus).
   - Mengelola operasional tiket servis (melihat tiket, mengajukan tiket baru), memantau Status Servis & SLA, serta melihat 2 laporan (`Laporan Service` & `Kerusakan Terbanyak`).
   - **Catatan temuan:** Pada tiket berstatus `Diajukan`, `staff_datin` tidak mendapatkan tombol aksi (`Terima Tiket` / `Tolak Tiket` hanya muncul untuk `admin_datin`).
3. **`teknisi` (Teknisi Perbaikan)**
   - Fokus pada daftar tiket (`/tiket`), daftar pekerjaan pada **Penugasan Saya** (`/penugasan`), **Status Servis** (`/monitoring/status`), serta melihat daftar **Lokasi** (`/master/lokasi`, read-only).
   - **Tidak** dapat mengajukan tiket (`/tiket/buat` → `403`), tidak memiliki akses laporan, SLA monitoring, approval biaya, maupun audit log.
4. **`ka_subdit` (Kepala Subdirektorat / Approver)**
   - Role eksekutif & **satu-satunya role (di antara 5 role demo)** yang memiliki akses ke modul **Persetujuan Biaya** (`/approval`).
   - Dapat melihat Dashboard eksekutif (termasuk widget *Teknisi Top Performer*), daftar Pengguna (read-only), seluruh Tiket Servis, mengajukan tiket, Monitoring Status & SLA, serta seluruh 5 modul **Laporan** + ekspor CSV/Excel/PDF.
5. **`user` (Pengguna / Pelapor)**
   - Role end-user untuk mengajukan permintaan servis (`/tiket/buat`), memantau tiket miliknya/unitnya (`/tiket`, `/monitoring/status`, `/dashboard`), dan membatalkan tiket yang masih berstatus `Diajukan`.
   - **Catatan temuan:** Menu **Penugasan Saya** (`/penugasan`) tetap tampil dan dapat diakses oleh `user`, padahal secara fungsional diperuntukkan bagi penugasan teknisi.

### 2.3 Matriks Akses Menu & Validasi RBAC Server-Side

Legenda: **CRUD** = Lihat + Tambah/Ubah/Hapus · **Read** = Lihat/Filter/Ekspor saja · **Akses** = Bisa buka & pakai fitur · **403** = Terbukti ditolak server (`403 ANDA TIDAK MEMILIKI IZIN UNTUK AKSI INI.`).

| Grup | Modul / Halaman | Rute URL | `admin_datin` | `staff_datin` | `teknisi` | `ka_subdit` | `user` |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| **Utama** | Dashboard | `/dashboard` | Akses | Akses | Akses | Akses | Akses |
| **Master Data** | Satker / Unit | `/master/unit` | CRUD | Read | — | 403 | 403 |
| **Master Data** | Pengguna | `/master/pengguna` | CRUD | Read | — | Read | — |
| **Master Data** | Teknisi | `/master/teknisi` | CRUD | Read | — | 403 ⚠️ | — |
| **Master Data** | Lokasi | `/master/lokasi` | CRUD* | Read | Read | 403 | — |
| **Master Data** | Jenis Kerusakan | `/master/jenis-kerusakan` | CRUD | Read | — | — | — |
| **Master Data** | Jenis Service | `/master/jenis-service` | CRUD | Read | — | — | — |
| **Operasional** | Tiket Servis (Daftar & Detail) | `/tiket`, `/tiket/{id}` | Akses | Akses | Akses | Akses | Akses |
| **Operasional** | Ajukan Servis | `/tiket/buat` | Akses | Akses | 403 | Akses | Akses |
| **Operasional** | Persetujuan Biaya | `/approval` | 403 | 403 | 403 | **Akses** | 403 |
| **Operasional** | Penugasan Saya | `/penugasan` | Akses | Akses | Akses | Akses | Akses ⚠️ |
| **Monitoring** | Status Servis | `/monitoring/status` | Akses | Akses | Akses | Akses | Akses |
| **Monitoring** | Monitoring & Kepatuhan SLA | `/monitoring/sla` | Akses | Akses | — | Akses | 403 |
| **Laporan** | Laporan Service | `/laporan/service` | Read + Export | Read + Export | 403 | Read + Export | — |
| **Laporan** | Kinerja Teknisi | `/laporan/kinerja-teknisi` | Read + Export | 403 | — | Read + Export | — |
| **Laporan** | Kerusakan Terbanyak | `/laporan/kerusakan` | Read + Export | Read + Export | — | Read + Export | — |
| **Laporan** | Biaya Perbaikan | `/laporan/biaya` | Read + Export | 403 | — | Read + Export | — |
| **Laporan** | Rekap SLA | `/laporan/sla` | Read + Export | 403 | — | Read + Export | — |
| **Administrasi** | Audit Log | `/admin/audit` | Read | 403 | 403 | 403 | 403 |
| **Administrasi** | Ekspor CSV Audit Log | `/admin/audit/export/csv` | **403 ⚠️** | 403 | 403 | 403 | 403 |
| **Akun** | Notifikasi & Pengaturan | `/notifikasi`, `/notifikasi/pengaturan` | Akses | Akses | Akses | Akses | Akses |
| **Akun** | Profil & Keamanan (2FA) | `/two-factor` | Akses | Akses | Akses | Akses | Akses |

> `*` Create pada `/master/lokasi` gagal `HTTP 500` (lihat ISSUE-002).
> `⚠️` Menandakan inkonsistensi UI vs izin akses (lihat Bagian 5).

---

## 3. Inventaris Lengkap Fitur & Hasil Pengujian Per Modul

### 3.1 Autentikasi, Sesi & Keamanan Akun

| Fitur | Rute | Deskripsi & Hasil Pengujian | Status |
| :--- | :--- | :--- | :---: |
| **Halaman Login** | `/login` | Split-screen branding Kuathan Kemhan + form `Username / NIP`, `Password`, toggle *Lihat/Sembunyikan password*, checkbox `Ingat saya`, tombol `MASUK`, serta tombol `Dev Mode` di kanan atas. | **Pass** (Catatan UX & Keamanan) |
| **Validasi Login Gagal** | `/login` | Input kredensial tidak valid (`invalid_user` / `wrongpass123`) ditolak dengan pesan `"NRP/email atau kata sandi salah."` tanpa crash. | **Pass** |
| **Login Instan Dev Mode** | `/login` | Modal *"Pilih Akun Demo (Dev Mode)"* menyediakan 5 tombol login instan (`admin_datin`, `staff_datin`, `teknisi`, `ka_subdit`, `user`). Kelimanya berhasil autentikasi dan redirect sesuai role. | **Pass** (Isu Keamanan jika di Prod) |
| **Logout & Proteksi Rute** | Header → `Keluar` | Klik `Keluar` pada dropdown profil berhasil mengakhiri sesi dan redirect ke `/login`. Akses ulang ke `/dashboard` otomatis dialihkan kembali ke `/login`. | **Pass** |
| **Keamanan Akun (2FA)** | `/two-factor` | Menampilkan status *"Autentikasi dua faktor sedang dinonaktifkan secara global. Enrollment yang sudah ada tetap tersimpan dan tidak akan diminta saat masuk."* Tombol *"Atur aplikasi autentikator"* dalam kondisi `disabled`. | **Pass** (Nonaktif Global) |

![Halaman Login dan Tombol Dev Mode](screenshots/login-dev-mode.png)

---

### 3.2 Dashboard & Analitik (`/dashboard`)

Tersedia untuk seluruh 5 role dengan elemen berikut:
- **Banner Selamat Datang**: Nama akun, kode role, dan deskripsi singkat.
- **5 Kartu KPI**:
  1. `TOTAL TIKET` (link → `/tiket`)
  2. `TIKET SELESAI` (link → `/tiket?status=selesai`)
  3. `TIKET PROSES` (link → `/tiket?status=proses`)
  4. `TIKET TERLAMBAT` (link → `/tiket?status=terlambat`)
  5. `ASET TERDAFTAR` (statis, `0`, tidak ada tautan)
- **Visualisasi & Widget**:
  - `TREND TIKET 6 BULAN TERAKHIR` (grafik garis/titik: *Dibuat*, *Selesai*, *Terlambat* — Jun–Nov 2026).
  - `DISTRIBUSI TIKET BERDASARKAN STATUS` (grafik donut).
  - `TIKET BERDASARKAN KATEGORI KERUSAKAN` + link `Lihat Semua` → `/tiket`.
  - `TIKET TERBARU` + link `Lihat Semua` → `/tiket` (menampilkan kode tiket, ringkasan deskripsi, unit pengguna, badge status, waktu relatif).
  - `SLA COMPLIANCE BULAN INI` (target `≥ 90%`, breakdown: *Tercapai*, *Melampaui*, *Pelanggaran*).
  - `TEKNISI TOP PERFORMER` + link `Lihat Semua` → `/master/teknisi` (**hanya tampil untuk `admin_datin` dan `ka_subdit`**).
- **Hasil Uji Real-Time Update**: Saat tiket baru `SRV/2026/00002` dibuat, `TOTAL TIKET` otomatis naik dari `1` → `2`, donut distribusi naik ke `2 Tiket (Diajukan 100%)`, dan `TIKET TERBARU` langsung menampilkan `SRV/2026/00002`.

![Dashboard Admin Datin](screenshots/dashboard-admin.png)

---

### 3.3 Modul Master Data (6 Sub-Modul)

Seluruh halaman Master Data menggunakan komponen **DataTable terstandarisasi** dengan fitur:
- Pencarian live (`Cari`),
- Toggle visibilitas kolom (`Kolom` dengan checkbox per kolom — teruji berfungsi),
- Sortir ascending/descending pada header kolom tertentu,
- Paginasi (`?page=2` — teruji berfungsi pada Master Satker/Unit & Jenis Kerusakan),
- Dialog konfirmasi hapus yang protektif (*"Data yang masih dipakai tidak akan terhapus dan sistem akan menyarankan untuk menonaktifkan"*).

| Sub-Modul & Rute | Data Eksisting | Field Form Create/Edit | Hasil Uji CRUD (`admin_datin`) |
| :--- | :--- | :--- | :--- |
| **Satker / Unit** (`/master/unit`) | 12 unit organisasi (hierarki `DITJEN_KUATHAN` → Direktorat/Sekretariat → Subdit/Bagian; 2 halaman) | `Kode*`, `Nama*`, `Nama Singkat`, `Level*` (11 opsi: `kementerian` s.d. `kelompok jabfung`), `Induk`, `Urutan`, checkbox `Satker`, `Aktif` | List, search, sort, kolom, paginasi **Pass**. Create dengan `Level=kementerian` tanpa Induk kembali 302 tanpa menyimpan (validasi level/induk). |
| **Pengguna** (`/master/pengguna`) | 8 pengguna (7 role berbeda, seluruhnya di `Bagian Data dan Informasi`) | `Nama*`, `Email*`, `NRP/NIP`, `Kata Sandi`, `Konfirmasi Kata Sandi`, `Jabatan`, `Pangkat`, `Unit`, `Atasan Langsung`, `Telepon`, `Role*` (6 opsi: `admin datin`, `ka subdit`, `staff datin`, `superadmin`, `teknisi`, `user`), `Aktif` | List, search, kolom **Pass**. `staff_datin` & `ka_subdit` terverifikasi **Read-Only**. ⚠️ Opsi `superadmin` terbuka untuk `admin_datin`; role `petugas_piket` hilang dari dropdown. |
| **Teknisi** (`/master/teknisi`) | Awalnya `0` (*Belum ada teknisi*); setelah uji Create menjadi `1` (`Demo Teknisi`) | `Nama*`, `Jenis*` (hanya 1 opsi: `Internal`), `Akun Pengguna`, `Keahlian`, `Telepon`, `Beban Maksimum`, `Rating (0–5)`, `Aktif` | **Create Pass** (`POST /master/teknisi` 302 → tampil di tabel dengan Rating `5.00`, Status `Aktif`). |
| **Lokasi** (`/master/lokasi`) | 7 lokasi hierarki (`Gedung Utama` → `Lantai 1`, `Lantai 2`, `Gudang TI`, `R_DATIN`, `R_SERVER` → `Rak Server 01`) | `Kode`, `Nama*`, `Level*` (`Gedung`, `Ruangan`, `Rak`), `Induk` | List & Read **Pass** (`staff_datin` & `teknisi` read-only). **Create FAIL — HTTP 500** (`Field 'path' doesn't have a default value`, lihat ISSUE-002). |
| **Jenis Kerusakan** (`/master/jenis-kerusakan`) | 18 kategori kerusakan (Hardware, Software, Jaringan, Printer, Lain-lain; 2 halaman) | `Kode*`, `Nama*`, `Kategori`, `Aktif` | **Create & Delete Pass** (`QA_DMG` berhasil dibuat & dihapus permanen `DELETE 303`). |
| **Jenis Service** (`/master/jenis-service`) | 4 jenis (`CORRECTIVE`, `INSTALASI`, `PREVENTIVE`, `UPGRADE`) | `Kode*`, `Nama*`, `Aktif` | **Full CRUD Pass** (`QA_SVC` berhasil dibuat, diubah ke `Layanan Uji QA Diubah`, lalu dihapus lewat modal konfirmasi). |

---

### 3.4 Modul Operasional (Tiket, Ajukan Servis, Persetujuan Biaya, Penugasan Saya)

1. **Daftar Tiket Servis (`/tiket`)**
   - **6 Kartu Ringkasan**: `TOTAL TIKET`, `TIKET SELESAI`, `TIKET PROSES`, `TIKET TERLAMBAT`, `RATA-RATA RESOLUSI (jam)`, `KEPUASAN PELANGGAN (dari 5)`.
   - **Filter & Pencarian**:
     - Searchbox `Cari tiket` + tombol `Terapkan`: **Partial Fail** — berhasil mencari `kode` (`SRV/2026/00002`) dan `deskripsi` (`adaptor`), namun **gagal** mencari berdasarkan `judul` (`Charging`, `ThinkPad`) atau nama perangkat.
     - Dropdown `Prioritas` (`Semua Prioritas`, `Rendah`, `Sedang`, `Tinggi`, `Kritis`) + `Terapkan`: **Pass** (`/tiket?page=1&prioritas=Tinggi` memfilter akurat ke `SRV/2026/00002`).
     - Dropdown `Kategori kerusakan` (18 opsi dari Master Jenis Kerusakan) + `Terapkan`: **Fail** (`/tiket?kategori=8&page=1` selalu kosong untuk tiket baru karena form pengajuan menyimpan teks bebas, bukan ID master).
     - 6 Tab Status (`Semua Ticket`, `Dibuat`, `Proses`, `Menunggu`, `Selesai`, `Terlambat`): **Pass** (klik tab memfilter via query `?page=1&status=...`).
   - **Split Detail Panel (Sisi Kanan)**: Menampilkan pratinjau cepat (`DETAIL TIKET`, `SLA Target`, `SLA Tersisa`, `ASET TERKAIT`, `DESKRIPSI`, `AKTIVITAS TERBARU`, dan tombol `Buka & Proses Tiket`).

2. **Ajukan Servis / Buat Tiket (`/tiket/buat`)**
   - **Form Field**:
     - `Judul Laporan*` (`judul`, wajib)
     - `Barang yang Rusak*` (`perangkat_teks`, wajib — input teks bebas, bukan lookup aset)
     - `Kategori / Kendala*` (`kerusakan_teks`, wajib — input teks bebas, bukan dropdown Master Jenis Kerusakan)
     - `Jenis Service*` (`jenis_service_id`, wajib — dropdown 4 opsi)
     - `Prioritas*` (`prioritas`, wajib — default `Sedang`; opsi: `Rendah`, `Sedang`, `Tinggi`, `Kritis`)
     - `Deskripsi Kerusakan*` (`deskripsi`, wajib)
     - `Foto Kerusakan` (upload multi-file, label: `maks 2 MB · jpg, jpeg, png, pdf`)
   - **Hasil Uji**:
     - Submit kosong: **Pass** (validasi HTML5 mencegah submit dan menandai 5 field wajib).
     - Submit tanpa foto: **Pass** (berhasil membuat tiket `SRV/2026/00002` dan redirect ke `/tiket/2`).
     - Submit dengan file `.pdf` maupun `.png` valid (`64×64 RGB`): **FAIL** — ditolak server dengan pesan `"foto.0 harus berupa gambar."` (lihat ISSUE-003).

3. **Detail Tiket & Transisi Status (`/tiket/{id}`)**
   - Menampilkan Header kode tiket (`SRV/2026/00002`), judul, kategori kendala, badge status, **Stepper 9 Tahap**, `Detail Tiket` (Perangkat, Pengaju, Prioritas, Jenis Service, Estimasi Biaya, Total Biaya, Deskripsi), panel **Aksi** kontekstual berdasarkan role & status, serta **Riwayat**.
   - **Tombol Aksi yang Muncul pada Status `Diajukan`**:
     - `admin_datin`: `Terima Tiket`, `Tolak Tiket`, `Batalkan`
     - `user` (pelapor): `Batalkan`
     - `staff_datin`, `teknisi`, `ka_subdit`: *(tidak ada tombol aksi)*
   - **Hasil Uji Modal & Submit Transisi**:
     - Modal `Terima Tiket` (`Status menjadi Diterima Datin`, field opsional `Catatan` + `Foto Dokumentasi`): terbuka normal, **FAIL saat klik `Simpan`** (`TypeError: Cannot read properties of undefined (reading 'post')`).
     - Modal `Tolak Tiket` (`Status menjadi Ditolak`, field wajib `Catatan*` + `Foto Dokumentasi`): terbuka normal, **FAIL saat klik `Simpan`** (error `TypeError` identik).
     - Modal `Batalkan` (`Status menjadi Dibatalkan`, field wajib `Catatan*` + `Foto Dokumentasi`): terbuka normal untuk `admin_datin` & `user`, **FAIL saat klik `Simpan`** (error `TypeError` identik).

4. **Persetujuan Biaya (`/approval` — Khusus `ka_subdit`)**
   - 4 Kartu KPI (`MENUNGGU KEPUTUSAN`, `LEWAT BATAS WAKTU`, `DISETUJUI`, `DITOLAK`), 4 tab filter (`Menunggu`, `Disetujui`, `Ditolak`, `Dilewati` — seluruh tab teruji mengubah URL `?page=1&status=...` dengan benar), DataTable (`TIKET`, `PERANGKAT`, `PENGAJU`, `Nominal`, `LEVEL`, `APPROVER`, `Batas Waktu`, `Status`, `AKSI`).
   - Empty state informatif: *"Pengajuan muncul di sini saat teknisi mengajukan estimasi biaya di atas batas auto-approve."* (Eksekusi persetujuan biaya end-to-end terblokir oleh ISSUE-001).

5. **Penugasan Saya (`/penugasan`)**
   - 4 Kartu KPI (`DITUGASKAN`, `DIKERJAKAN`, `LEWAT TARGET`, `SELESAI`), 5 tab filter (`Aktif`, `Ditugaskan`, `Dikerjakan`, `Selesai`, `Dibatalkan` — seluruh tab teruji berfungsi), DataTable (`TIKET`, `PERANGKAT`, `PERAN`, `PRIORITAS`, `STATUS TIKET`, `SLA`, `Target`, `Penugasan`, `AKSI`).
   - Empty state: *"Penugasan muncul di sini setelah staff membagi tugas pada tahap Penugasan tiket."* (Eksekusi penugasan terblokir oleh ISSUE-001).

---

### 3.5 Modul Monitoring (Status Servis & SLA)

| Modul & Rute | Fitur | Hasil Pengujian | Status |
| :--- | :--- | :--- | :---: |
| **Status Servis** (`/monitoring/status`) | Filter dropdown 11 status (`status_id` = `1, 2, 5, 6, 7, 8, 9, 10, 11, 12, 13`), searchbox, toggle kolom, sortir (`Kode`, `Prioritas`, `SLA`, `Diajukan`). | Filter `status_id=11` (Selesai) bekerja akurat (`Tidak ada tiket terbuka`). Namun kolom `PERANGKAT` menampilkan `—` padahal perangkat sudah terisi (ISSUE-008). | **Partial Pass** |
| **Monitoring & Kepatuhan SLA** (`/monitoring/sla`) | 5 Kartu KPI (`SLA AMAN`, `MENDEKATI`, `TERLAMBAT`, `SELESAI`, `KEPATUHAN` Target `≥ 90%`) + tabel `DAFTAR TIKET BERISIKO & SLA` (`JEDA (MNT)`). | Tampil normal, `SLA AMAN` menunjukkan tiket dalam batas waktu, tabel risiko kosong (tidak ada tiket mendekati/melewati batas). Nilai `KEPATUHAN: —` tidak konsisten dengan Dashboard (`100%`). | **Partial Pass** |

---

### 3.6 Modul Laporan & Ekspor (5 Sub-Modul)

Kelima halaman laporan mendukung filter rentang tanggal (`Dari`, `Sampai`), filter hierarki `Unit`, tombol `Terapkan` & `Reset` (teruji keduanya berfungsi akurat memfilter dan mengembalikan data), pencarian live, toggle `Kolom`, serta **3 format ekspor (`CSV`, `Excel`, `PDF`)**.

| Laporan | Rute | Kolom Utama | Uji Ekspor (`ka_subdit`) |
| :--- | :--- | :--- | :--- |
| **Laporan Service** | `/laporan/service` | Kode Tiket, Judul, Tanggal, Perangkat, Kerusakan, Unit, Pengaju, Status, Total Biaya | `CSV` (200, 204 B), `Excel .xlsx` (200, 6.4 KB), `PDF` (200, 878 KB) — **Pass** |
| **Kinerja Teknisi** | `/laporan/kinerja-teknisi` | Teknisi, Total Tugas, Selesai, Berjalan, Rerata (Jam) | `CSV` (200), `PDF` (200) — **Pass** |
| **Kerusakan Terbanyak** | `/laporan/kerusakan` | Jenis Kerusakan, Jumlah Tiket, Total Biaya | `CSV` (200), `PDF` (200) — **Pass** |
| **Biaya Perbaikan** | `/laporan/biaya` | Kode Tiket, Perangkat (`—` ⚠️), Unit, Biaya Sparepart, Biaya Jasa, Biaya Lain, Total, Sumber Dana | `CSV` (200), `PDF` (200) — **Pass** (Catatan kolom Perangkat `—`) |
| **Rekap SLA** | `/laporan/sla` | Kode Tiket, Perangkat, Unit, Prioritas, Batas Waktu, Selesai, Jeda (Mnt), Hasil | `CSV` (200), `PDF` (200) — **Pass** |

---

### 3.7 Modul Administrasi, Notifikasi & Utilitas Shell

- **Audit Log (`/admin/audit`)**: Hanya dapat diakses oleh `admin_datin` (di antara 5 role demo). Menyediakan tabel append-only (`Waktu`, `Pengguna`, `Aksi`, `Model`, `ID`, `IP`) + tombol `Ekspor CSV`.
  - **Temuan**: Tetap kosong (`Belum ada audit log`) pasca operasi CRUD Master & pembuatan tiket; tombol `Ekspor CSV` (`/admin/audit/export/csv`) mengembalikan `HTTP 403` untuk `admin_datin` (ISSUE-006 & ISSUE-009).
- **Notifikasi (`/notifikasi` & Dropdown Header)**: Menampilkan daftar notifikasi + tombol `Tandai semua dibaca` + tautan `⚙️ Pengaturan`. Belum ada notifikasi yang terpicu pasca pembuatan tiket baru.
- **Pengaturan Notifikasi (`/notifikasi/pengaturan`)**: Menyediakan matriks preferensi **5 Jenis Event × 3 Kanal (`In-App`, `Email`, `WhatsApp`)**:
  1. *Perubahan status tiket Anda* (default: In-App aktif)
  2. *Penugasan tiket kepada Anda* (default: In-App aktif)
  3. *Permintaan persetujuan tiket* (default: In-App aktif)
  4. *Eskalasi SLA terlampaui* (default: In-App aktif)
  5. *Pengingat jadwal perawatan (PM)* (default: In-App aktif)
  - Klik `Simpan` → **Pass** (`PUT /notifikasi/pengaturan` 303 → pesan konfirmasi *"Pengaturan notifikasi disimpan."*).
- **Utilitas Shell**:
  - Toggle sidebar (`Tutup menu navigasi`) & tombol `Layar penuh`: berfungsi normal.
  - **Indikasi Modul Tersembunyi / Belum Dirilis**: Halaman login menyebut *"INVENTARIS & SPAREPART"*, Dashboard menampilkan kartu `ASET TERDAFTAR: 0`, dan Pengaturan Notifikasi menyebut *"Pengingat jadwal perawatan (PM)"*, namun belum ada menu Aset, Sparepart, maupun Preventive Maintenance (PM) di sidebar kelima role demo (kemungkinan khusus `superadmin` atau belum diaktifkan).

---

## 4. Alur Bisnis End-to-End (Siklus Hidup Tiket 9 Tahap)

Berdasarkan stepper pada `/tiket/{id}`, filter `/monitoring/status`, deskripsi pada `/penugasan`, dan `/approval`, berikut adalah rancangan alur kerja sistem secara menyeluruh beserta status pengujian aktualnya:

```mermaid
flowchart TD
    A["1. Diajukan<br/>(Pelapor: user / staff / admin / ka_subdit)"] -->|Terima Tiket<br/>admin_datin| B["2. Diterima Datin"]
    A -->|Tolak Tiket<br/>admin_datin| X1["Ditolak (Terminal)"]
    A -->|Batalkan<br/>Pelapor / admin_datin| X2["Dibatalkan (Terminal)"]

    B -->|Bagi Tugas Teknisi<br/>staff_datin / admin_datin| C["3. Penugasan Teknisi"]
    C -->|Mulai Pengerjaan<br/>teknisi di /penugasan| D["4. Dalam Perbaikan"]

    D -->|Estimasi Biaya > Auto-Approve| E["5. Menunggu Approval<br/>(Keputusan: ka_subdit di /approval)"]
    E -->|Disetujui| F["6. Menunggu Sparepart"]
    E -->|Ditolak| D
    D -->|Butuh Sparepart / Auto-Approve| F
    D -->|Perbaikan Selesai Tanpa Sparepart| G["7. Pengujian"]
    F -->|Sparepart Tersedia & Dipasang| G

    G -->|Lolos Uji Fungsi| H["8. Serah Terima"]
    H -->|Konfirmasi & Rating Pelapor| I["9. Selesai"]

    style A fill:#dbeafe,stroke:#2563eb
    style B fill:#fee2e2,stroke:#dc2626,stroke-dasharray: 5 5
    style X1 fill:#fee2e2,stroke:#dc2626,stroke-dasharray: 5 5
    style X2 fill:#fee2e2,stroke:#dc2626,stroke-dasharray: 5 5
```

### Status Pengujian Tiap Tahap Alur

| Tahap | Status | Aktor Utama | Hasil Pengujian Aktual |
| :-: | :--- | :--- | :--- |
| **1** | **Diajukan** | `user`, `staff_datin`, `admin_datin`, `ka_subdit` | **BERHASIL** (tanpa foto): tiket `SRV/2026/00002` terbentuk, masuk `/tiket`, `/dashboard`, `/monitoring/status`, `/laporan/service`, `/laporan/sla`. **GAGAL** jika melampirkan file (ISSUE-003). |
| **2** | **Diterima Datin** | `admin_datin` *(Catatan: `staff_datin` tidak punya tombol)* | **TERBLOKIR (P0 — ISSUE-001)**: Modal `Terima Tiket` terbuka, namun klik `Simpan` crash `TypeError: Cannot read properties of undefined (reading 'post')`. |
| **2b** | **Ditolak / Dibatalkan** | `admin_datin` / Pelapor (`user`) | **TERBLOKIR (P0 — ISSUE-001)**: Modal `Tolak Tiket` & `Batalkan` terbuka, namun klik `Simpan` crash dengan `TypeError` yang sama. |
| **3–9** | **Penugasan Teknisi → Dalam Perbaikan → Menunggu Approval → Menunggu Sparepart → Pengujian → Serah Terima → Selesai** | `staff_datin` / `admin_datin` → `teknisi` → `ka_subdit` → `user` | **Tidak dapat dieksekusi end-to-end** karena seluruh tiket terkunci di tahap 1 (`Diajukan`) akibat ISSUE-001. Halaman pendukung (`/penugasan`, `/approval`, `/monitoring/status`, `/laporan/*`) telah diuji secara terpisah dan seluruh UI/filter/ekspornya berfungsi. |

---

## 5. Daftar Lengkap Temuan Bug, Keamanan & UX/UI

### ISSUE-001 — Crash JavaScript Saat Submit Transisi Status Tiket (Seluruh Workflow Terblokir)

- **Severity**: **Critical (P0 / Blocker)**
- **Kategori**: Functional / JavaScript Runtime Error
- **URL**: `https://service-hardware.listapp.my.id/tiket/2` (berlaku untuk semua `/tiket/{id}`)
- **Role Terdampak**: `admin_datin` (`Terima Tiket`, `Tolak Tiket`, `Batalkan`), `user` (`Batalkan`), serta seluruh role lain pada halaman detail tiket.
- **Deskripsi**: Saat menekan tombol `Simpan` pada modal transisi status (`Terima Tiket`, `Tolak Tiket`, maupun `Batalkan`), aplikasi tidak mengirim HTTP request apa pun. Modal tetap terbuka diam tanpa pesan error kepada pengguna, sementara browser console mencatat unhandled exception:
  ```text
  TypeError: Cannot read properties of undefined (reading 'post')
      at re (https://service-hardware.listapp.my.id/build/assets/Show-DSJYQ_6x.js:1:8782)
  ```
- **Langkah Reproduksi**:
  1. Login sebagai `Demo Admin Datin` (`admin_datin`) atau `Demo Pengguna` (`user`).
  2. Buka `/tiket/2` (tiket berstatus `Diajukan`).
  3. Klik `Terima Tiket`, `Tolak Tiket`, atau `Batalkan` → isi kolom `Catatan` → klik `Simpan`.
  4. Amati modal tidak tertutup, status tiket tetap `Diajukan`, tidak ada XHR request keluar, dan console error menampilkan `TypeError` di atas.
- **Bukti**: ![Modal Transisi Tiket Stuck Akibat JS Crash](screenshots/bug-01-ticket-transition-crash.png)

---

### ISSUE-002 — Error HTTP 500 Saat Tambah Master Lokasi + `APP_DEBUG=true` Membocorkan Detail Database

- **Severity**: **Critical (P0) — Functional & Security**
- **Kategori**: Backend Database Bug + Information Disclosure
- **URL**: `POST https://service-hardware.listapp.my.id/master/lokasi`
- **Role Terdampak**: `admin_datin` (dan seluruh admin pengelola Master Lokasi)
- **Deskripsi**:
  1. **Bug Database**: Menambahkan data lokasi baru selalu menghasilkan `HTTP 500 Internal Server Error` karena kolom `path` pada tabel `lokasi` tidak diisi oleh controller dan tidak memiliki nilai default di skema MySQL:
     ```text
     Illuminate\Database\QueryException
     SQLSTATE[HY000]: General error: 1364 Field 'path' doesn't have a default value
     SQL: insert into `lokasi` (`kode`, `name`, `level`, `parent_id`, `updated_at`, `created_at`) values (...)
     ```
  2. **Kerentanan Keamanan**: Server menayangkan halaman debug Laravel lengkap (`APP_DEBUG=true`) di dalam iframe overlay Inertia, membocorkan versi framework (`Laravel 12.65.0`, `PHP 8.3.37`), path file server, query SQL lengkap, host/port MySQL, dan nama database produksi/staging.
- **Langkah Reproduksi**:
  1. Login sebagai `admin_datin` → buka `/master/lokasi`.
  2. Klik `Tambah Lokasi Baru` → isi `Kode: QA_L1`, `Nama*: Gedung Uji QA`, `Level*: Gedung` → klik `Simpan`.
  3. Server merespons `500` dan menampilkan overlay Laravel QueryException.
- **Bukti**: ![HTTP 500 QueryException dan Debug Page pada Master Lokasi](screenshots/bug-02-lokasi-500-error.png)

---

### ISSUE-003 — Upload Lampiran Tiket Menolak Gambar PNG Valid & Kontradiksi Format PDF

- **Severity**: **High**
- **Kategori**: Functional / Form Validation
- **URL**: `https://service-hardware.listapp.my.id/tiket/buat`
- **Role Terdampak**: `user`, `staff_datin`, `admin_datin`, `ka_subdit`
- **Deskripsi**:
  1. UI tombol upload menyatakan: *"Pilih foto/dokumen (maks 2 MB · jpg, jpeg, png, pdf)"*, namun backend menerapkan aturan validasi gambar (`foto.0 harus berupa gambar.`) sehingga **PDF selalu ditolak**.
  2. Lebih parah lagi, mengunggah file **PNG valid (`64×64, 8-bit/color RGB`, bahkan thumbnail preview sudah ter-render di form)** juga tetap ditolak dengan error `"foto.0 harus berupa gambar."`, membuat pengajuan tiket dengan lampiran tidak dapat dilakukan sama sekali.
  3. Kunci validasi teknis `foto.0` tampil mentah ke pengguna akhir.
- **Langkah Reproduksi**:
  1. Login sebagai `user` → buka `/tiket/buat`.
  2. Isi seluruh kolom wajib, unggah file `.png` valid (atau `.pdf`), lalu klik `Ajukan Tiket`.
  3. Form gagal submit dan menampilkan error merah `"foto.0 harus berupa gambar."` tepat di atas preview thumbnail PNG.
- **Bukti**: ![Error foto.0 harus berupa gambar pada PNG Valid](screenshots/bug-04-photo-upload-rejected.png)

---

### ISSUE-004 — Eksposur Dev Mode Publik & Potensi Escalation Role `superadmin` oleh `admin_datin`

- **Severity**: **High (Security)**
- **Kategori**: Authentication & Authorization Hygiene
- **URL**: `/login`, `/master/pengguna`
- **Deskripsi**:
  1. Tombol **`Dev Mode`** aktif terbuka di domain publik `https://service-hardware.listapp.my.id/login`, memungkinkan siapa saja masuk 1-klik ke 5 role (termasuk `admin_datin` dan `ka_subdit`) tanpa kredensial. *(Wajar jika khusus lingkungan demo/staging, namun wajib dimatikan sebelum go-live produksi).*
  2. Di `/master/pengguna`, `admin_datin` melihat opsi **`superadmin`** pada dropdown `Role*` modal Tambah Pengguna serta melihat tombol **`Ubah` dan `Hapus`** pada baris akun **`Super Administrator`** dan **`Demo Super Admin`** (risiko privilege escalation jika tidak diblokir di backend).
  3. Di sisi lain, role `petugas_piket` yang sudah ada di tabel pengguna tidak tersedia di dropdown `Role*`.
- **Bukti**: ![Tombol Dev Mode di Halaman Login Publik](screenshots/login-dev-mode.png)

---

### ISSUE-005 — Tautan "Lihat Semua" pada Dashboard `ka_subdit` Menghasilkan HTTP 403 Forbidden

- **Severity**: **Medium**
- **Kategori**: Functional / RBAC UI Mismatch
- **URL**: `/dashboard` → `/master/teknisi` (sebagai `ka_subdit`)
- **Deskripsi**: Widget **`TEKNISI TOP PERFORMER`** pada Dashboard `ka_subdit` menampilkan tautan `Lihat Semua` yang mengarah ke `/master/teknisi`. Namun role `ka_subdit` tidak diizinkan mengakses `/master/teknisi`, sehingga klik tautan tersebut langsung menghasilkan halaman error **`403 | ANDA TIDAK MEMILIKI IZIN UNTUK AKSI INI.`**
- **Bukti**: ![HTTP 403 saat Ka Subdit Mengakses Master Teknisi dari Dashboard](screenshots/bug-03-kasubdit-403-dashboard-link.png)

---

### ISSUE-006 — Tombol "Ekspor CSV" Audit Log Menghasilkan HTTP 403 untuk `admin_datin`

- **Severity**: **Medium**
- **Kategori**: Functional / RBAC UI Mismatch
- **URL**: `/admin/audit` → `GET /admin/audit/export/csv`
- **Role Terdampak**: `admin_datin`
- **Deskripsi**: `admin_datin` memiliki akses membuka halaman `/admin/audit` dan melihat tombol `Ekspor CSV`, namun saat mengakses endpoint `/admin/audit/export/csv`, server mengembalikan **`HTTP 403 Forbidden`**.

---

### ISSUE-007 — Pencarian `Cari tiket` Tidak Mencari Judul/Perangkat & Filter Kategori Selalu Kosong

- **Severity**: **Medium**
- **Kategori**: Functional / Search & Filter
- **URL**: `/tiket`, `/dashboard`
- **Deskripsi**:
  1. Input `Cari tiket` pada `/tiket` berhasil mencari berdasarkan **Kode Tiket** (`SRV/2026/00002`) dan **Deskripsi** (`adaptor`), namun mengembalikan hasil kosong (`Tidak ada tiket`) saat mencari kata dari **Judul Tiket** (`Charging`, `ThinkPad`) atau nama perangkat.
  2. Dropdown **`Kategori kerusakan`** di `/tiket` dan widget **`TIKET BERDASARKAN KATEGORI KERUSAKAN`** di `/dashboard` menggunakan relasi `jenis_kerusakan_id` (Master Jenis Kerusakan), padahal form `/tiket/buat` menggunakan kolom teks bebas (`kerusakan_teks`). Akibatnya filter kategori selalu mengembalikan 0 data dan grafik kategori di Dashboard kosong.

---

### ISSUE-008 — Kolom `PERANGKAT` Menampilkan `—` pada Status Servis & Laporan Biaya

- **Severity**: **Medium**
- **Kategori**: Functional / Data Display
- **URL**: `/monitoring/status`, `/laporan/biaya`
- **Deskripsi**: Untuk tiket `SRV/2026/00001` (`PC All in one`) dan `SRV/2026/00002` (`Laptop Lenovo ThinkPad X1 Carbon`), kolom `PERANGKAT` tampil dengan benar di `/tiket/{id}`, `/laporan/service`, dan `/laporan/sla`, tetapi tampil kosong (`—`) di `/monitoring/status` dan `/laporan/biaya` (kemungkinan hanya membaca relasi tabel `aset` tanpa fallback ke `perangkat_teks`).

---

### ISSUE-009 — Audit Log Tetap Kosong & Notifikasi Tidak Terbentuk Saat Aktivitas Terjadi

- **Severity**: **Medium**
- **Kategori**: Functional / Observability
- **URL**: `/admin/audit`, `/notifikasi`
- **Deskripsi**:
  1. Setelah melakukan aksi nyata (`Create` Master Teknisi, `Create/Edit/Delete` Master Jenis Service, `Create/Delete` Master Jenis Kerusakan, dan `Create` tiket `SRV/2026/00002`), halaman `/admin/audit` tetap menampilkan `"Belum ada audit log"`.
  2. Setelah `Demo Pengguna` membuat tiket baru `SRV/2026/00002`, tidak ada notifikasi in-app yang masuk ke `Demo Admin Datin`, `Demo Staff Datin`, maupun `Demo Pengguna`.

---

### ISSUE-010 — Inkonsistensi Perhitungan SLA Compliance Antar Role dan Halaman

- **Severity**: **Medium**
- **Kategori**: Business Logic / Data Consistency
- **URL**: `/dashboard`, `/monitoring/sla`
- **Deskripsi**: Untuk 2 tiket aktif yang sama (keduanya masih `Diajukan`, 0 tiket `Selesai`):
  - Dashboard `admin_datin`, `staff_datin`, `ka_subdit`: menampilkan **`100% SLA Tercapai` (`Tercapai 2 (100%)`)**.
  - Dashboard `teknisi` dan `user`: menampilkan **`0% SLA Tercapai` (`Tercapai 0 (0%)`)**.
  - Halaman `/monitoring/sla`: menampilkan **`SLA AMAN: 1/2`**, `SELESAI: 0`, dan **`KEPATUHAN: —`**.

---

### ISSUE-011 — Kebocoran Menu "Penugasan Saya" pada Role Non-Teknisi & Batasan Aksi `staff_datin`

- **Severity**: **Medium**
- **Kategori**: Role Design / Access UX
- **URL**: Sidebar global, `/penugasan`, `/tiket/{id}`
- **Deskripsi**:
  1. Menu **`Penugasan Saya`** (`/penugasan`) muncul di sidebar dan dapat diakses oleh **`user` (Demo Pengguna)**, `ka_subdit`, `admin_datin`, dan `staff_datin`, meskipun deskripsi halaman menyatakan penugasan pekerjaan perbaikan teknisi.
  2. Pada tiket berstatus `Diajukan`, **`staff_datin`** tidak memiliki tombol aksi apa pun (bahkan tidak ada `Terima Tiket`), sehingga seluruh beban penerimaan tiket awal hanya bertumpu pada `admin_datin`. Selain itu di panel pratinjau `/tiket`, label tombol tetap berbunyi **`Buka & Proses Tiket`** untuk role `user` yang seharusnya hanya melihat/memantau.

---

### ISSUE-012 — Masalah UI/UX, Lokalisasi Bahasa, dan Format Waktu (UTC)

- **Severity**: **Low**
- **Kategori**: Visual / Localization / Polish
- **Temuan Terkumpul**:
  1. **Timestamp UTC & Raw ISO-8601**: Riwayat di `/tiket/{id}` menampilkan string mentah `2026-11-25T00:38:54.000000Z`, dan tabel tiket menampilkan jam UTC (`00:38`) alih-alih WIB (`07:38`).
  2. **Campuran Bahasa EN/ID**: Waktu relatif menggunakan bahasa Inggris (`"17 hours ago"`, `"11 minutes ago"`, `"6 days 12 hours from now"`) di tengah antarmuka berbahasa Indonesia.
  3. **Inkonsistensi Label Login**: Label input berbunyi `"Username / NIP"`, namun pesan error gagal login berbunyi `"NRP/email atau kata sandi salah."`.
  4. **Visual Dashboard (`dashboard-admin.png`)**:
     - Grafik donut `DISTRIBUSI TIKET BERDASARKAN STATUS` terpotong dan legend `"Diajukan"` terpotong menjadi `"Dia..."`.
     - Sparkline pada kartu KPI bernilai `0` (`TIKET PROSES`, `ASET TERDAFTAR`) tetap menggambar garis grafik menanjak.
     - Judul instansi di pojok kiri atas sidebar terpotong elipsis (`...`) pada 3 baris.
     - Stepper 9-tahap pada `/tiket/{id}` mengalami horizontal clipping pada tahap 8–9 (`Serah Terima`, `Selesai`) di lebar layar desktop 1280px.

---

## 6. Rekomendasi Prioritas Perbaikan

### Prioritas 0 — Wajib Segera (Blocker)
1. **Perbaiki Crash Transisi Tiket (`Show-DSJYQ_6x.js`)**: Periksa objek form/router Inertia (`router.post` atau `form.post`) yang bernilai `undefined` pada handler submit modal transisi di komponen `Show` tiket agar seluruh alur tahap 1–9 dapat berjalan.
2. **Matikan `APP_DEBUG=false` di Lingkungan Publik & Perbaiki `POST /master/lokasi`**: Pastikan `APP_DEBUG=false` pada `.env` server publik, dan isi otomatis kolom `path` (materialized path) atau berikan nilai default/nullable pada migrasi tabel `lokasi`.

### Prioritas 1 — Jangka Pendek (High & Medium)
3. **Perbaiki Upload Lampiran Tiket (`/tiket/buat`)**: Pastikan frontend mengirim objek `File` murni via `FormData` (`forceFormData: true` di Inertia) dan selaraskan aturan validasi backend (`mimes:jpg,jpeg,png,pdf|max:2048`) dengan label UI serta pesan error berbahasa Indonesia yang ramah.
4. **Selesaikan Integritas RBAC & Keamanan**: Nonaktifkan `Dev Mode` saat produksi, batasi agar `admin_datin` tidak bisa membuat/mengedit/menghapus `superadmin`, sembunyikan link `/master/teknisi` dari Dashboard `ka_subdit` (atau arahkan ke `/laporan/kinerja-teknisi`), selaraskan izin `/admin/audit/export/csv` untuk `admin_datin`, dan sembunyikan menu `/penugasan` dari role `user`.
5. **Sinkronkan Pencarian, Kategori Kerusakan & Kolom Perangkat**: Tambahkan kolom `judul` dan `perangkat_teks` pada query `search` di `/tiket`; pertimbangkan menyinkronkan input kategori di `/tiket/buat` dengan Master `Jenis Kerusakan` agar filter & chart kategori berfungsi; tampilkan fallback `perangkat_teks` pada kolom `PERANGKAT` di `/monitoring/status` dan `/laporan/biaya`.
6. **Aktifkan Audit Trail, Notifikasi & Seragamkan Formula SLA**: Pastikan event CRUD dan perubahan tiket menulis ke `audit_logs` & `notifications`, serta samakan logika perhitungan SLA Compliance antara `/dashboard` (semua role) dan `/monitoring/sla`.

### Prioritas 2 — Penyempurnaan UI/UX
7. Konversi tampilan tanggal/waktu ke zona waktu **`Asia/Jakarta` (WIB)** dengan format lokal (`25 Nov 2026 07:38 WIB`) dan set locale Carbon ke `'id'`.
8. Perbaiki ukuran container donut chart Dashboard, responsivitas stepper 9-tahap di `/tiket/{id}`, dan hapus sparkline dekoratif pada KPI bernilai `0`.
