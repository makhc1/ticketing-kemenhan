# Blueprint Arsitektur & Spesifikasi Re-Create Aplikasi Manajemen Servis Hardware (Kuathan Kemhan)

Dokumen ini menjadi cetak biru lengkap (clean-room specification) untuk membangun ulang **Aplikasi Manajemen Servis Hardware - Ditjen Kuathan Kementerian Pertahanan RI** menggunakan **Laravel 12 + Inertia.js (React) + Tailwind CSS + MySQL/MariaDB**, sesuai seluruh fitur & alur aplikasi referensi sekaligus memperbaiki seluruh 12 bug yang ditemukan pada [LAPORAN_QA_SERVICE_HARDWARE_KEMHAN.md](LAPORAN_QA_SERVICE_HARDWARE_KEMHAN.md).

---

## 1. Arsitektur Teknologi

| Lapisan | Teknologi | Alasan Pemilihan |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 12 (PHP 8.3/8.5) | Sesuai stack referensi, kebijakan Policy/Gate RBAC matang, migrasi/seeder rapi, antrean & notifikasi native. |
| **Frontend Bridge & UI** | Inertia.js v2 + React 19 + TypeScript/JSX + Tailwind CSS v4 | SPA cepat tanpa duplikasi API REST terpisah, form handling native `useForm` (mendukung `FormData` upload), validasi error langsung sinkron. |
| **Database** | MariaDB / MySQL (`utf8mb4_unicode_ci`) | Sesuai target deployment Kemhan; mendukung transaksi ACID, foreign key ketat, dan indexing laporan. |
| **RBAC & Keamanan** | Laravel Policy + Middleware Role/Permission + Session Auth + TOTP 2FA (feature-flag) | Kontrol akses berlapis di rute & aksi; pencegahan privilege escalation pada `superadmin`. |
| **Ekspor Laporan** | `maatwebsite/excel` atau `openspout` (CSV/XLSX) + `barryvdh/laravel-dompdf` (PDF) | Ekspor real CSV, Excel (`.xlsx`), dan PDF resmi berkop instansi pada 5 modul laporan + Audit Log. |
| **Grafik & Ikon** | `recharts` (Chart responsif) + ikon semantik terbatas (`lucide-react` terpilih) | Grafik tren 6 bulan, donut status tidak terpotong, dan bar kategori kerusakan akurat dari DB. |
| **Zona Waktu & Lokalisasi** | `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id` (Carbon ID) | Seluruh waktu otomatis WIB (`25 Nov 2026 07:38 WIB`) dan format relatif Bahasa Indonesia (`11 menit lalu`). |

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    units ||--o{ units : "parent_id"
    units ||--o{ users : "unit_id"
    users ||--o{ users : "supervisor_id"
    users ||--o| technicians : "user_id"
    locations ||--o{ locations : "parent_id"

    users ||--o{ tickets : "requester_id"
    units ||--o{ tickets : "unit_id"
    locations ||--o{ tickets : "location_id"
    damage_types ||--o{ tickets : "damage_type_id"
    service_types ||--o{ tickets : "service_type_id"
    ticket_statuses ||--o{ tickets : "status_id"
    technicians ||--o{ tickets : "primary_technician_id"

    tickets ||--o{ ticket_logs : "ticket_id"
    users ||--o{ ticket_logs : "actor_id"
    ticket_statuses ||--o{ ticket_logs : "from_status_id / to_status_id"

    tickets ||--o{ ticket_attachments : "ticket_id"
    ticket_logs ||--o{ ticket_attachments : "ticket_log_id"
    users ||--o{ ticket_attachments : "uploaded_by"

    tickets ||--o{ ticket_assignments : "ticket_id"
    technicians ||--o{ ticket_assignments : "technician_id"
    users ||--o{ ticket_assignments : "assigned_by"

    tickets ||--o{ ticket_cost_approvals : "ticket_id"
    users ||--o{ ticket_cost_approvals : "requested_by / approver_id"

    tickets ||--o{ ticket_costs : "ticket_id"
    users ||--o{ notification_preferences : "user_id"
    users ||--o{ app_notifications : "user_id"
    users ||--o{ audit_logs : "user_id"

    units {
        bigint id PK
        string kode UK
        string name
        string short_name
        string level
        bigint parent_id FK
        string path
        int sort_order
        boolean is_satker
        boolean is_active
    }

    users {
        bigint id PK
        string name
        string nrp_nip UK
        string email UK
        string password
        string position
        string rank
        bigint unit_id FK
        bigint supervisor_id FK
        string phone
        string role
        boolean is_active
        text two_factor_secret
        timestamp two_factor_confirmed_at
    }

    technicians {
        bigint id PK
        string name
        string type
        bigint user_id FK
        string skills
        string phone
        int max_load
        decimal rating
        boolean is_active
    }

    locations {
        bigint id PK
        string kode UK
        string name
        string level
        bigint parent_id FK
        string path
        boolean is_active
    }

    damage_types {
        bigint id PK
        string kode UK
        string name
        string category
        boolean is_active
    }

    service_types {
        bigint id PK
        string kode UK
        string name
        boolean is_active
    }

    ticket_statuses {
        bigint id PK
        string slug UK
        string name
        int step_order
        boolean is_terminal
        boolean pauses_sla
    }

    tickets {
        bigint id PK
        string code UK
        string title
        string device_name
        bigint location_id FK
        bigint damage_type_id FK
        string damage_text
        bigint service_type_id FK
        string priority
        text description
        bigint requester_id FK
        bigint unit_id FK
        bigint status_id FK
        bigint primary_technician_id FK
        decimal estimated_cost
        decimal sparepart_cost
        decimal service_cost
        decimal other_cost
        decimal total_cost
        string funding_source
        timestamp sla_due_at
        int sla_paused_minutes
        timestamp sla_paused_at
        timestamp completed_at
        tinyint customer_rating
        text customer_feedback
    }

    ticket_logs {
        bigint id PK
        bigint ticket_id FK
        bigint from_status_id FK
        bigint to_status_id FK
        bigint actor_id FK
        text note
        timestamp created_at
    }

    ticket_attachments {
        bigint id PK
        bigint ticket_id FK
        bigint ticket_log_id FK
        string file_path
        string original_name
        string mime_type
        int file_size
        bigint uploaded_by FK
    }

    ticket_assignments {
        bigint id PK
        bigint ticket_id FK
        bigint technician_id FK
        string role_label
        string status
        timestamp target_at
        timestamp started_at
        timestamp finished_at
        bigint assigned_by FK
    }

    ticket_cost_approvals {
        bigint id PK
        bigint ticket_id FK
        decimal amount
        int approval_level
        bigint requested_by FK
        bigint approver_id FK
        string status
        timestamp due_at
        timestamp decided_at
        text decision_note
    }

    ticket_costs {
        bigint id PK
        bigint ticket_id FK
        string cost_type
        string description
        decimal amount
        string funding_source
    }

    notification_preferences {
        bigint id PK
        bigint user_id FK
        string event_key
        boolean via_inapp
        boolean via_email
        boolean via_wa
    }

    app_notifications {
        bigint id PK
        bigint user_id FK
        string event_key
        string title
        text body
        string action_url
        timestamp read_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string model_type
        bigint model_id
        json old_values
        json new_values
        string ip_address
        string user_agent
    }
```

---

## 3. Skema Database & Aturan Penting

### 3.1 Master Data
1. **`units` (Satker / Unit):**
   - Mendukung 11 level organisasi Kemhan: `kementerian`, `sekjen`, `ditjen`, `biro`, `direktorat`, `sekretariat`, `subdirektorat`, `bagian`, `subbagian`, `seksi`, `kelompok jabfung`.
   - Materialized `path` (contoh: `/DITJEN_KUATHAN/DIT_FASJAS/BAG_DATIN`) dihitung otomatis lewat model observer agar query cakupan unit (`unit scope`) cepat dan tidak pernah error default value.
   - Proteksi hapus: jika unit masih memiliki child unit, user, atau tiket aktif, penghapusan diblokir dengan pesan ramah menyarankan menonaktifkan (`is_active = false`).
2. **`users` (Pengguna):**
   - Login mendukung **NRP/NIP** atau **Email** pada 1 input (`identity`).
   - Menyimpan 7 role resmi: `superadmin`, `admin_datin`, `staff_datin`, `teknisi`, `ka_subdit`, `user`, `petugas_piket`.
   - Relasi `unit_id` dan `supervisor_id` (Atasan Langsung).
   - **Perbaikan keamanan (ISSUE-004):** `admin_datin` dilarang (di UI maupun Policy backend) membuat, mengubah, atau menghapus akun `superadmin`, dan role `superadmin` tidak ditampilkan di dropdown bagi non-superadmin.
3. **`technicians` (Teknisi):**
   - Jenis: `internal` (ekstensibel untuk `eksternal` / vendor jika dibutuhkan).
   - Terhubung opsional ke `users.id` (`user_id`) sehingga penugasan langsung muncul pada menu **Penugasan Saya** akun teknisi bersangkutan.
   - Menyimpan `skills`, `phone`, `max_load` (beban maksimum tiket aktif), `rating` (`0.00` - `5.00`), `is_active`.
4. **`locations` (Lokasi):**
   - 3 level hierarki: `Gedung`, `Ruangan`, `Rak`.
   - **Perbaikan P0 (ISSUE-002):** Kolom `path` dihitung otomatis di Model `Location::saving()` (format `/GD_UTAMA/R_SERVER/RAK_SRV_01`) dan memiliki default string kosong `''` di migrasi agar tidak pernah memicu `SQLSTATE 1364`.
5. **`damage_types` (Jenis Kerusakan):** 18 kategori awal (Hardware, Software, Jaringan, Printer, Lain-lain).
6. **`service_types` (Jenis Service):** 4 jenis awal (`CORRECTIVE`, `INSTALASI`, `PREVENTIVE`, `UPGRADE`).

### 3.2 Operasional Tiket, SLA & Approval
7. **`ticket_statuses` (11 Status Resmi):**
   | Step | Slug | Nama Tampilan | Terminal | Jeda SLA (`pauses_sla`) |
   | :-: | :--- | :--- | :---: | :---: |
   | 1 | `diajukan` | Diajukan | Tidak | Tidak |
   | 2 | `diterima_datin` | Diterima Datin | Tidak | Tidak |
   | 3 | `penugasan_teknisi` | Penugasan Teknisi | Tidak | Tidak |
   | 4 | `dalam_perbaikan` | Dalam Perbaikan | Tidak | Tidak |
   | 5 | `menunggu_approval` | Menunggu Approval | Tidak | **Ya** |
   | 6 | `menunggu_sparepart` | Menunggu Sparepart | Tidak | **Ya** |
   | 7 | `pengujian` | Pengujian | Tidak | Tidak |
   | 8 | `serah_terima` | Serah Terima | Tidak | Tidak |
   | 9 | `selesai` | Selesai | **Ya** | Tidak |
   | - | `ditolak` | Ditolak | **Ya** | Tidak |
   | - | `dibatalkan` | Dibatalkan | **Ya** | Tidak |

8. **Aturan Target SLA Otomatis Berdasarkan Prioritas (Configurable di `config/service_hardware.php`):**
   - `Kritis`: 8 jam kerja (1 hari)
   - `Tinggi`: 24 jam (1 hari)
   - `Sedang`: 72 jam / 5 hari kerja
   - `Rendah`: 120 jam / 7 hari kerja
   - **Jeda SLA:** Saat masuk `menunggu_approval` atau `menunggu_sparepart`, `sla_paused_at` dicatat; saat keluar dari status jeda, selisih menit ditambahkan ke `sla_paused_minutes` dan `sla_due_at` digeser otomatis.
   - **Perbaikan Inkonsistensi SLA (ISSUE-010):** Satu layanan tunggal `SlaMetricsService` digunakan seragam oleh Dashboard (seluruh role), `/monitoring/sla`, dan `/laporan/sla`. Status SLA terbagi jelas:
     - `Aman`: sisa waktu > 25% target
     - `Mendekati`: sisa waktu <= 25% target (berisiko)
     - `Terlambat`: melewati `sla_due_at` (pelanggaran)
     - Kepatuhan (%) dihitung konsisten dari tiket selesai tepat waktu atau tiket aktif dalam batas waktu sesuai formula terdokumentasi.

9. **State Machine Transisi Tiket & Hak Aksi Per Role:**
   | Dari Status | Aksi | Ke Status | Role Diizinkan | Input Modal |
   | :--- | :--- | :--- | :--- | :--- |
   | `diajukan` | Terima Tiket | `diterima_datin` | `superadmin`, `admin_datin`, `staff_datin`, `petugas_piket` | Catatan (opsional), Foto/Dokumen |
   | `diajukan` | Tolak Tiket | `ditolak` | `superadmin`, `admin_datin`, `staff_datin` | Catatan (wajib), Foto/Dokumen |
   | `diajukan` | Batalkan | `dibatalkan` | Pelapor (`requester_id`), `superadmin`, `admin_datin` | Catatan (wajib) |
   | `diterima_datin` | Tugaskan Teknisi | `penugasan_teknisi` | `superadmin`, `admin_datin`, `staff_datin` | Pilih Teknisi (1+), Peran (`Utama`/`Pendamping`), Target Waktu, Catatan |
   | `penugasan_teknisi` | Mulai Perbaikan | `dalam_perbaikan` | `teknisi` (yang ditugaskan), `superadmin`, `admin_datin` | Catatan diagnosa awal, Foto |
   | `dalam_perbaikan` | Ajukan Estimasi Biaya | `menunggu_approval` (jika > batas auto-approve, default Rp 500.000) atau tetap `dalam_perbaikan` (auto-approve) | `teknisi`, `admin_datin`, `staff_datin` | Rincian biaya (Sparepart, Jasa, Lain), Sumber Dana, Catatan |
   | `menunggu_approval` | Setujui / Tolak Biaya | `menunggu_sparepart` atau `dalam_perbaikan` | `ka_subdit`, `superadmin` | Keputusan (`Disetujui`/`Ditolak`), Catatan keputusan |
   | `dalam_perbaikan` | Menunggu Sparepart | `menunggu_sparepart` | `teknisi`, `admin_datin`, `staff_datin` | Nama sparepart & catatan |
   | `menunggu_sparepart` | Lanjut Perbaikan / Uji | `dalam_perbaikan` / `pengujian` | `teknisi`, `admin_datin`, `staff_datin` | Catatan pemasangan, Foto |
   | `dalam_perbaikan` | Masuk Pengujian | `pengujian` | `teknisi`, `admin_datin` | Hasil perbaikan, Foto |
   | `pengujian` | Lolos Uji -> Serah Terima | `serah_terima` | `teknisi`, `staff_datin`, `admin_datin` | Hasil uji fungsi, Catatan, Foto |
   | `pengujian` | Gagal Uji -> Perbaikan Ulang | `dalam_perbaikan` | `teknisi`, `staff_datin`, `admin_datin` | Catatan temuan gagal uji |
   | `serah_terima` | Konfirmasi Selesai & Rating | `selesai` | Pelapor (`requester_id`), `admin_datin`, `staff_datin`, `superadmin` | Rating (1-5 bintang), Feedback, Foto BAST |

---

## 4. Matriks Hak Akses (RBAC) yang Disempurnakan

| Modul / Rute | `superadmin` | `admin_datin` | `staff_datin` | `teknisi` | `ka_subdit` | `user` | `petugas_piket` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `/dashboard` | Penuh | Penuh | Penuh | Ringkas | Eksekutif | Pribadi/Unit | Operasional |
| `/master/unit` | CRUD | CRUD | Read | - | - | - | - |
| `/master/pengguna` | CRUD (all) | CRUD (non-superadmin) | Read | - | Read | - | - |
| `/master/teknisi` | CRUD | CRUD | Read | - | - *(widget link ke Laporan Kinerja)* | - | Read |
| `/master/lokasi` | CRUD | CRUD | Read | Read | - | - | Read |
| `/master/jenis-kerusakan` | CRUD | CRUD | Read | - | - | - | Read |
| `/master/jenis-service` | CRUD | CRUD | Read | - | - | - | Read |
| `/tiket` & `/tiket/{id}` | Semua | Lingkup Unit | Lingkup Unit | Ditugaskan / Unit | Lingkup Unit | Milik Sendiri / Unit | Semua Masuk |
| `/tiket/buat` | Ya | Ya | Ya | - | Ya | Ya | Ya |
| `/approval` | Ya | - | - | - | **Ya** | - | - |
| `/penugasan` | Ya | Ya | Ya | **Ya** | - *(disembunyikan)* | - *(disembunyikan)* | - |
| `/monitoring/status` | Ya | Ya | Ya | Ya | Ya | Ya | Ya |
| `/monitoring/sla` | Ya | Ya | Ya | - | Ya | - | Ya |
| `/laporan/*` (5 laporan + ekspor) | Semua | Semua | Service & Kerusakan | - | Semua | - | Service |
| `/admin/audit` + CSV Export | Ya | Ya *(CSV ikut diizinkan)* | - | - | - | - | - |
| `/notifikasi` & `/notifikasi/pengaturan` | Ya | Ya | Ya | Ya | Ya | Ya | Ya |
| `/two-factor` | Ya | Ya | Ya | Ya | Ya | Ya | Ya |

---

## 5. Daftar 12 Perbaikan dari Versi Lama (Built-In Sejak Hari Pertama)

| ID QA | Bug di Aplikasi Lama | Solusi Permanen di Re-Create |
| :--- | :--- | :--- |
| **ISSUE-001** | Modal transisi `/tiket/{id}` crash `TypeError: reading 'post'` | Menggunakan `useForm` Inertia v2 yang tervalidasi penuh + unit/feature test untuk seluruh transisi 1-9. |
| **ISSUE-002** | `POST /master/lokasi` HTTP 500 (`Field 'path'`) + `APP_DEBUG=true` | Auto-generate materialized `path` di model observer + default `''` di migrasi; `APP_DEBUG=false` di produksi. |
| **ISSUE-003** | Upload PNG valid & PDF gagal (`foto.0 harus berupa gambar.`) | `forceFormData: true` + validasi backend `mimes:jpg,jpeg,png,pdf|max:2048` + pesan error ramah Bahasa Indonesia. |
| **ISSUE-004** | `Dev Mode` terbuka publik & `admin_datin` bisa edit `superadmin` | `Dev Mode` hanya aktif jika `APP_ENV=local` dan `DEMO_MODE=true`; Policy ketat melarang non-superadmin menyentuh akun `superadmin`. |
| **ISSUE-005** | Link Dashboard `ka_subdit` ke `/master/teknisi` → 403 | Link widget `Teknisi Top Performer` diarahkan ke `/laporan/kinerja-teknisi` untuk `ka_subdit`, dan ke `/master/teknisi` untuk `admin_datin`. |
| **ISSUE-006** | `Ekspor CSV` di `/admin/audit` → 403 untuk `admin_datin` | Policy `viewAuditLog` menyamakan izin tampilan & ekspor CSV. |
| **ISSUE-007** | Search `/tiket` gagal cari judul & filter kategori kosong | Search mencakup `code`, `title`, `device_name`, `damage_text`, `description`; form `/tiket/buat` memakai dropdown `Jenis Kerusakan` + opsi keterangan tambahan. |
| **ISSUE-008** | Kolom `PERANGKAT` tampil `-` di Status Servis & Laporan Biaya | Seluruh tabel menggunakan accessor terpadu `$ticket->device_display_name` (aset terkait atau `device_name`). |
| **ISSUE-009** | Audit Log & Notifikasi kosong | Trait `Auditable` otomatis pada seluruh Model Master & Tiket; `NotificationDispatcher` memicu notifikasi in-app saat tiket dibuat, berubah status, ditugaskan, atau butuh approval. |
| **ISSUE-010** | SLA Compliance Dashboard (100% vs 0%) vs Monitoring SLA (`-`) | Satu `SlaMetricsService` terpusat untuk semua role & halaman. |
| **ISSUE-011** | Menu `Penugasan Saya` muncul di `user` & `staff_datin` tak bisa Terima Tiket | Menu `/penugasan` hanya tampil untuk role yang relevan; `staff_datin` diberikan izin menerima tiket masuk (`Terima Tiket`). |
| **ISSUE-012** | Timestamp UTC mentah ISO-8601, EN/ID campur, chart/stepper terpotong | Format tanggal WIB konsisten (`Asia/Jakarta`, Carbon `id`), donut chart responsif dengan legend rapi, stepper responsif wrap/scroll elegan. |

---

## 6. Slot Daftar Perubahan Khusus Kemhan (Customizable)

Bagian ini disiapkan untuk mencatat perubahan/tambahan fitur spesifik yang diminta Kemhan di luar versi referensi:
- [ ] **Logo & Foto Resmi Kemhan:** Ganti placeholder `BrandMark` dengan `public/images/logo-kemhan.png` dan latar login resmi.
- [ ] **Modul Tambahan (Opsional Fase 2):** Inventaris Aset TIK (`/aset`), Stok Sparepart (`/sparepart`), Jadwal Preventive Maintenance (`/pm`).
- [ ] **Perubahan Alur / Approval / Kop PDF:** _(isi sesuai arahan pembimbing/unit Kemhan nanti)_.
- [ ] **Integrasi Notifikasi Eksternal:** SMTP Email / WhatsApp Gateway (preferensi per user sudah tersedia di `/notifikasi/pengaturan`).

---

## 7. Roadmap Implementasi Bertahap

1. **Tahap 1 (Scaffold & Fondasi — dikerjakan sekarang):** Setup Laravel 12 + Inertia React + Tailwind CSS v4 + MariaDB, seluruh 16 tabel migrasi, Seeder lengkap (12 unit Kemhan, 7 lokasi, 18 jenis kerusakan, 4 jenis service, 11 status tiket, 8 akun demo), Autentikasi Login (NRP/NIP/Email + Dev Mode khusus lokal), Middleware/Policy RBAC 7 role, Layout Shell responsif (Sidebar + Header + Notifikasi + Profil), Halaman Login & Dashboard dasar.
2. **Tahap 2 (Master Data & Audit Trail):** Full CRUD 6 modul Master Data + reusable DataTable (search, sort, kolom toggle, paginasi) + Trait `Auditable` + `/admin/audit` (+ ekspor CSV).
3. **Tahap 3 (Operasional Tiket End-to-End 9 Tahap):** `/tiket` split-view, `/tiket/buat` (+ upload PNG/JPG/PDF valid), `/tiket/{id}` (stepper 9 tahap + seluruh modal transisi + biaya + rating), `/penugasan`, `/approval`, dan sistem Notifikasi real-time in-app + `/notifikasi/pengaturan`.
4. **Tahap 4 (Monitoring, 5 Laporan & Ekspor):** `/monitoring/status`, `/monitoring/sla`, 5 modul `/laporan/*` + ekspor CSV, Excel `.xlsx`, dan PDF berkop Kemhan, plus halaman `/two-factor` dan QA menyeluruh di browser.
