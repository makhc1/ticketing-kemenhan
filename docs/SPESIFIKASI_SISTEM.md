# Spesifikasi Sistem — Aplikasi Manajemen Servis Hardware & Pencatatan Pengeluaran Gudang (Ditjen Kuathan Kemhan)

Dokumen ini menjadi sumber kebenaran (*single source of truth*) atas seluruh keputusan arsitektur, alur bisnis, hak akses, dan pencatatan gudang yang telah disepakati bersama. Setiap pengembangan lanjutan wajib mengacu pada spesifikasi ini.

---

## 1. Tujuan Utama Sistem

1. **Memudahkan pelaporan layanan servis perangkat keras TIK** di lingkungan Ditjen Kuathan Kemhan.
2. **Memudahkan pencatatan barang keluar dari gudang** (RAM, SSD, HDD, PSU, kabel, dll.) yang wajib dicatat untuk pertanggungjawaban, baik yang terkait tiket servis maupun pengeluaran di luar tiket.
3. **Menyederhanakan manajemen peran & akun** agar operasional ringan dan sesuai praktik lapangan (**1 Satker = 1 Akun bersama**).

---

## 2. Role Management & Autentikasi (3 Role Minimalis — Ditjen Kuathan Kemhan RI)

Sistem menggunakan **3 role utama** yang disesuaikan dengan struktur **Setditjen Kuathan (Bagian Informasi, Arsip, dan Tata Laksana / Subbagian Pengolahan Data dan Informasi)** berdasarkan **Permenhan Nomor 30 Tahun 2025 (Pasal 578 & Pasal 581)**:

| Role (`users.role`) | Label UI | Unit Penempatan | Cakupan Akses & Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| `admin` | **Admin Bag Infarsip / Lahta** | Subbagian Pengolahan Data dan Informasi (`SUBBAG_LAHTA`) | Mengelola seluruh Master Data (Satker/Unit, Pengguna, Teknisi, Jenis Kerusakan, Jenis Service), menerima & menugaskan tiket, melakukan override prioritas darurat, memverifikasi pengeluaran barang gudang, melihat monitoring SLA & Audit Log, serta mengakses seluruh laporan. |
| `teknisi` | **Teknisi TIK (Subbag Lahta)** | Subbagian Pengolahan Data dan Informasi (`SUBBAG_LAHTA`) | Mengakses Workspace Teknisi untuk tiket yang ditugaskan, memulai perbaikan, menjeda menunggu sparepart, mengunggah foto bukti selesai, serta mengajukan pencatatan barang keluar gudang (terkait tiket maupun non-tiket). |
| `satker` | **Akun Satker** | Setditjen, Dit SDM, Dit Mat, Dit Fasjas, Dit Kes (`is_satker = true`) | **1 Satker = 1 Akun bersama**. Hanya dapat melihat tiket milik Satker-nya (`unit_id`), membuat tiket servis baru, memantau progres, dan mengonfirmasi penyelesaian tiket (`Serah Terima → Selesai`). |

### Struktur Unit Organisasi Ditjen Kuathan Kemhan RI (Permenhan No. 30 Tahun 2025)
- **Direktorat Jenderal Kekuatan Pertahanan (`DITJEN_KUATHAN`)**
  - **Sekretariat Direktorat Jenderal (`SET_DITJEN`)**: Bagian Program dan Laporan (`BAG_PROGLAP` + 3 Subbag), Bagian Informasi, Arsip, dan Tata Laksana (`BAG_INFARSIP` + Subbag Lahta, Doktaka, RB & Tatalaksana), Bagian Umum (`BAG_UMUM` + Subbag Kepeg, TURT).
  - **Direktorat Sumber Daya Manusia (`DIT_SDM`)**: Subdit Rantam, Subdit Bangdik, Subdit Watpers, Subdit Sahlur, Subbag TU Dit SDM.
  - **Direktorat Materiel (`DIT_MAT`)**: Subdit Renbut Alpalhankam, Subdit Bangmat, Subdit Inventori, Subdit Perizinan & Hibah, Subbag TU Dit Mat.
  - **Direktorat Fasilitas dan Jasa (`DIT_FASJAS`)**: Subdit Faspang & Daerah Latihan, Subdit Jasa & Sarpras LGA, Subdit Jasa & Sarpras BBM & Pelumas, Subdit Sisinfokomlek (`SUBDIT_IKE`), Subdit Tanah & Bangunan, Subbag TU Dit Fasjas.
  - **Direktorat Kesehatan (`DIT_KES`)**: Subdit Kuatkes, Subdit Nakes, Subdit Matfaskes, Subdit Dukkes, Subbag TU Dit Kes.

### Aturan Login & Akun Satker
- **Identitas Login**: Mendukung **Username**, **Email**, atau **NRP/NIP** + Kata Sandi.
- **Batasan 1 Satker = 1 Akun**: Sistem membatasi maksimal **1 akun dengan role `satker`** per `unit_id` agar tidak terjadi duplikasi akun Satker.
- **Pengelolaan Akun Satker**: Admin dapat membuat, mengubah username/email, mereset kata sandi, atau mengaktifkan/menonaktifkan akun Satker secara langsung dari halaman **Master Satker / Unit** (`/master/unit`) maupun **Master Pengguna** (`/master/pengguna`).
- **Isolasi Data Satker**: Akun `satker` dilarang melihat atau mengubah tiket milik Satker lain (validasi ketat di backend pada index, detail, transisi, dashboard, dan monitoring status).

---

## 3. Form Pengajuan Tiket & Prioritas Berbasis Jabatan

Karena 1 akun Satker dipakai bersama oleh seluruh personel di Satker tersebut, setiap tiket **wajib** mencantumkan identitas pelapor dan lokasi ruangan secara eksplisit:

### Kolom Wajib pada Form Tiket
- **Judul Laporan** (`title`)
- **Barang / Perangkat** (`device_name`)
- **Nama Pelapor / Pemilik Perangkat** (`reporter_name`)
- **Jabatan Pemilik Perangkat** (`requester_position`) — dropdown tetap
- **Ruangan** (`room_name`) — input teks bebas (misal: `Ruang Kabag Lantai 2`, `Ruang Staf Subdit IKE`). **Master Lokasi dihapus** agar Admin tidak terbebani pengelolaan lokasi manual.
- **Kategori Kerusakan** (`damage_type_id`), **Jenis Service** (`service_type_id`), **Deskripsi Kerusakan** (`description`), serta opsional **Ringkasan Kendala Tambahan** (`damage_text`) dan **Lampiran** (`attachments`).
- Jika **Admin** membuat tiket atas nama Satker, Admin memilih **Satker / Unit** (`unit_id`).

### Pemetaan Jabatan Struktural → Prioritas & SLA (Otomatis & Terkunci)

Prioritas ditentukan **secara otomatis di sisi server** berdasarkan jenjang Eselon / Jabatan Struktural Ditjen Kuathan Kemhan RI dan tidak dapat diubah manual oleh Akun Satker:

| Jabatan (`requester_position`) | Eselonisasi | Prioritas Otomatis | Target SLA |
| :--- | :--- | :--- | :--- |
| `Dirjen Kuathan` | Eselon I.a (JPT Madya) | **Kritis** | 8 jam |
| `Sesditjen / Direktur` | Eselon II.a (JPT Pratama) | **Kritis** | 8 jam |
| `Kabag / Kasubdit` | Eselon III.a (Administrator) | **Tinggi** | 24 jam |
| `Kasubbag / Kasi` | Eselon IV.a (Pengawas) | **Sedang** | 120 jam (5 hari) |
| `Jabatan Fungsional / Staf` | Non-Struktural (Jabfung / Pelaksana) | **Rendah** | 168 jam (7 hari) |

### Override Prioritas Darurat
- **Hanya Admin** yang dapat mengubah prioritas tiket secara manual pada kondisi darurat (misalnya perangkat server / ruang rapat pimpinan bermasalah).
- Setiap override wajib menyertakan alasan (`priority_override_note`), memperbarui batas SLA (`sla_due_at`), menandai tiket sebagai `priority_overridden = true`, dan dicatat dalam `ticket_logs`.

---

## 4. Alur Status Tiket Ringkas (5 Tahap, Tanpa Modul Biaya)

### Tahapan Utama
1. **`diajukan` (Diajukan)** — Tiket baru diajukan oleh Akun Satker atau Admin.
   - Admin dapat langsung **Tugaskan Teknisi** (`→ ditugaskan`), **Tolak** (`→ ditolak`, catatan wajib), atau **Batalkan** (`→ dibatalkan`, catatan wajib).
   - Akun Satker dapat **Batalkan** tiket satkernya selama masih berstatus `Diajukan`.
2. **`ditugaskan` (Ditugaskan)** — Teknisi yang ditugaskan menerima pekerjaan di Workspace Teknisi.
   - Teknisi/Admin klik **Mulai Kerjakan** (`→ dalam_perbaikan`).
3. **`dalam_perbaikan` (Dikerjakan)** — Perbaikan sedang berlangsung.
   - Opsi jeda **`menunggu_sparepart` (Menunggu Sparepart)** yang otomatis menjeda perhitungan waktu SLA (`pauses_sla = true`), lalu dapat dilanjutkan kembali ke `Dikerjakan` atau langsung setor bukti selesai.
   - Teknisi/Admin menyetor **Foto Bukti Hasil Servis** (+ opsional pengajuan barang keluar gudang) untuk masuk ke **`serah_terima`**.
4. **`serah_terima` (Serah Terima)** — Perbaikan selesai dikerjakan dan perangkat siap/sudah diserahkan.
   - **Akun Satker** maupun **Admin** bebas mengonfirmasi **Selesai** (`→ selesai`, dengan rating & catatan opsional) kapan saja.
   - Penutupan tiket **tidak diblokir** oleh status verifikasi barang keluar gudang (verifikasi gudang dapat menyusul secara independen).
5. **`selesai` (Selesai)** — Status akhir terminal; `completed_at` tercatat.

### Fitur yang Dihapus
- Tahap lama: `diterima_datin`, `menunggu_approval`, dan `pengujian`.
- Seluruh **modul estimasi biaya & approval biaya** (`/approval`, `/laporan/biaya`, form input biaya di transisi tiket).
- **Master Lokasi** (`/master/lokasi`).

---

## 5. Pencatatan Barang Keluar Gudang (`warehouse_disbursements`)

### Prinsip Desain
- Mode **Log Pengeluaran Saja** (tanpa stok masuk / manajemen sisa stok).
- Menyatukan seluruh pengeluaran barang dari gudang — baik **terkait tiket servis** (`ticket_id` terisi) maupun **non-tiket** (`ticket_id = null`) — dalam satu tabel dan satu modul terpusat (`/gudang/pengeluaran`).

### Data yang Dicatat per Pengeluaran
- **Kode Pengeluaran**: otomatis `GDG/YYYY/00001`.
- **Sumber**: Terkait Tiket Servis (otomatis mengisi Satker & Ruangan dari tiket) atau Non-Tiket (memilih Satker & mengisi Ruangan).
- **Kategori Barang**: `RAM`, `SSD`, `HDD`, `Prosesor`, `Motherboard`, `Power Supply (PSU)`, `Baterai`, `Layar / LCD`, `Keyboard`, `Kipas / Thermal`, `Kartu Jaringan / WiFi`, `Kabel / Aksesoris`, `Lainnya`.
- **Nama / Spesifikasi Barang** (`part_name`) dan **Jumlah** (`quantity`).
- **Status Barang Bekas / Rusak** (`old_part_status`):
  - `dikembalikan` — **Dikembalikan ke Gudang**
  - `belum_dikembalikan` — **Belum Dikembalikan**
  - `tidak_ada` — **Tidak Ada (Pasang Baru)**
- **Catatan** (`note`), **Pengaju** (`requested_by`), **Tanggal Keluar** (`disbursed_at`).

### Alur Verifikasi Admin
1. **Teknisi mengajukan barang keluar**:
   - Dapat dilakukan kapan saja melalui menu **Pengeluaran Gudang** (`/gudang/pengeluaran`) untuk tiket maupun non-tiket, **atau** langsung saat menyetor hasil selesai tiket (`/teknisi/tiket/{ticket}/selesai`).
   - Status awal otomatis **`menunggu` (Menunggu Verifikasi)** dan sistem mengirim notifikasi ke seluruh Admin aktif.
2. **Admin memverifikasi**:
   - **Setujui (`disetujui`)**: Barang keluar dinyatakan sah, dapat sekaligus memperbarui status barang bekas & catatan verifikasi, dan masuk ke laporan resmi gudang.
   - **Tolak (`ditolak`)**: Wajib menyertakan alasan penolakan (`verification_note`); tidak masuk laporan resmi gudang.
   - Pengajuan yang diinput langsung oleh **Admin** otomatis berstatus **`disetujui`**.
3. **Tindak Lanjut Barang Bekas**:
   - Admin dapat memperbarui status barang bekas dari `belum_dikembalikan` menjadi `dikembalikan` ketika komponen lama sudah disetor ke gudang.

---

## 6. Laporan

- Detail dan format laporan khusus pimpinan akan dikembangkan/disesuaikan lebih lanjut menyusul kebutuhan instansi.
- Fondasi data sudah disiapkan rapi sejak awal:
  - **Laporan Biaya** dihapus.
  - **Laporan Pengeluaran Gudang** (`/laporan/gudang`) hanya menarik entri berstatus **`disetujui`**, mendukung filter periode, Satker, kategori, dan pencarian, dengan ekspor CSV/Excel/PDF.
  - **Laporan Service** (`/laporan/service`) menampilkan informasi Pelapor, Jabatan, Ruangan, Prioritas, Teknisi, Status, dan ringkasan Barang Gudang Disetujui (tanpa kolom biaya).
  - Laporan Kinerja Teknisi, Kerusakan Terbanyak, dan Rekap SLA tetap tersedia khusus untuk Admin.
