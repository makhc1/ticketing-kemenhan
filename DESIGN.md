# DESIGN.md: Sistem Informasi Manajemen Servis Hardware (Kuathan Kemhan)

## Design Read & Dials
> Reading this as: Internal government IT hardware service & ticketing operations web app for Ditjen Kuathan Kementerian Pertahanan RI staff, technicians, and executives, in an institutional administrative command-surface style, dial `ENERGY 1 / RHYTHM 2 / MOTION 2`.

- **Dial:** `ENERGY 1 / RHYTHM 2 / MOTION 2`
  - **ENERGY 1 (Calm / Authoritative):** Operasi layanan pemerintahan membutuhkan keterbacaan cepat, ketenangan visual, dan zero distraksi pada tabel padat dan form panjang.
  - **RHYTHM 2 (Consistent with Deliberate Breaks):** Halaman login memakai split-screen gelap berwibawa dengan latar ruang server atmosferik untuk pintu masuk otoritatif, sedangkan ruang kerja internal memakai kanvas terang bersih dengan kartu KPI ringkas, split-view pada daftar tiket, dan panel aksi terpisah pada detail tiket.
  - **MOTION 2 (Smooth Entrance Choreography & Tactile Transitions):** Entrance stagger terkendali pada halaman login (background settle 900ms, konten bertahap 520ms dengan easing `cubic-bezier(0.22, 1, 0.36, 1)`), transisi halus halaman Inertia (240ms), modal/drawer/dropdown/accordion (170-260ms), tanpa loop tak terbatas (>5 detik), dan otomatis nonaktif di bawah `prefers-reduced-motion: reduce`.

---

## Brand Identity & Color System (R-01, R-25, R-29)

Palet dibatasi ketat pada **2 warna inti + 1 aksen + skala netral slate**:

| Peran | Token CSS | Hex | Kontras / Alasan Satu Baris (R-31) |
| :--- | :--- | :--- | :--- |
| **Core 1 (Primary Institutional)** | `--color-kemhan-crimson` | `#991B1B` (hover `#7F1D1D`) | Warna identitas merah marun Kemhan RI untuk item navigasi aktif, tombol aksi primer, dan penanda otoritas. Kontras dengan teks putih `#FFFFFF` = 8.4:1 (WCAG AAA). |
| **Core 2 (Command Surface Dark)** | `--color-kemhan-navy` | `#0B1220` (panel `#111A2E`) | Permukaan panel kiri halaman login untuk memberi bobot institusional pertahanan dan memisahkan pintu masuk dari ruang kerja harian. |
| **Accent (Institutional Gold)** | `--color-kemhan-gold` | `#B45309` (di light) / `#EAB308` (di dark) | Aksen emas lambang Kemhan khusus subjudul merek `"Servis Hardware"` dan highlight penanda prioritas/SLA mendekati batas. Dipakai hemat, tidak di semua tombol. |
| **Canvas Light** | `--color-surface-canvas` | `#F4F6F9` | Latar ruang kerja abu-abu sangat muda agar kartu putih `#FFFFFF` terbaca tanpa shadow berlebihan. |
| **Surface Card** | `--color-surface-card` | `#FFFFFF` | Kartu data & tabel dengan border tipis `#E2E8F0` untuk pemisahan hierarki yang tajam. |
| **Text Primary / Muted** | `--color-ink` / `--color-ink-muted` | `#0F172A` / `#475569` | Kontras tinggi (15.8:1 dan 7.5:1 di atas putih) untuk kenyamanan membaca tabel data panjang. |

**Warna Semantik Status (khusus badge status & SLA, bukan dekorasi):**
- `Diajukan` / Netral: Slate (`#F1F5F9` bg, `#334155` text)
- `Proses / Diterima / Pengujian`: Biru Informatif (`#EFF6FF` bg, `#1D4ED8` text)
- `Menunggu Approval / Sparepart / SLA Mendekati`: Amber (`#FEF3C7` bg, `#92400E` text)
- `Selesai / SLA Aman / Aktif`: Emerald (`#DCFCE7` bg, `#166534` text)
- `Ditolak / Dibatalkan / Terlambat / Kritis`: Merah (`#FEE2E2` bg, `#991B1B` text)

---

## Typography (R-06, R-31)

- **Primary Sans:** `Plus Jakarta Sans` (fallback `system-ui, sans-serif`)
  - *Alasan:* Geometri tegas dan proporsional untuk bahasa Indonesia resmi serta sangat terbaca pada label singkat di tabel & sidebar 260px tanpa terasa generik.
- **Numeric / Tabular Data:** `font-variant-numeric: tabular-nums` untuk seluruh angka KPI, nominal Rupiah (`Rp 1.500.000`), kode tiket (`SRV/2026/00001`), NRP/NIP, dan durasi SLA agar kolom angka sejajar vertikal.
- **Hierarchy Scale:**
  - H1 halaman: `22px-24px`, `font-semibold`, tracking `-0.02em`
  - H2 section/modal: `16px-18px`, `font-semibold`
  - Body / Tabel: `14px` (header kolom `11px` uppercase semibold `#475569`, tracking `0.04em` moderat)

---

## Layout, Spacing, Radius & Elevation (R-11, R-12, R-31)

- **Shell Aplikasi:** Sidebar tetap `260px` (desktop, collapsible ke rail/hidden, slide-over drawer di mobile dengan tombol tutup & `Escape`), Header atas `64px` (toggle menu, judul halaman, lonceng notifikasi, layar penuh, menu profil), Main container dengan padding struktural `24px` (mobile `16px`), Footer resmi di dasar.
- **Border Radius Berjenjang (R-11):**
  - Kartu utama & Modal: `12px` (`rounded-xl`)
  - Input, Select, Tombol aksi, Item sidebar aktif: `8px` (`rounded-lg`)
  - Badge status tabel: `6px` (`rounded-md`) bukan kapsul pill seragam
- **Elevation (R-12):** Kartu memakai `1px solid #E2E8F0` + shadow sangat halus (`shadow-xs`) hanya pada dropdown dan modal (`shadow-lg`) untuk menandai layer mengambang.
- **Identity Motif:** Garis aksen emas tipis (`2px`) di bawah blok identitas instansi Kemhan di sidebar dan header login, plus kode tiket monospace tabular berformat `SRV/YYYY/00001`.

---

## Asset & Placeholder Policy (R-23, R-38)

- **Logo Kemhan:** Menggunakan berkas resmi `public/images/logo_kemhan.png` (1024x1024 RGBA) pada komponen `BrandMark` (Sidebar, Halaman Login), favicon `app.blade.php`, dan kop surat ekspor PDF `reports/pdf.blade.php`.
- **Foto Latar Login:** Panel kiri login menampilkan foto ruang server atmosferik dengan teknisi perangkat keras (`public/images/login-bg.jpg`, 1376x768) melalui elemen `<img>` ber-`fetchPriority="high"` dan overlay gradient navy gelap multi-lapis agar kontras tipografi tetap memenuhi WCAG AA/AAA.
- **Data & Angka (R-17):** Tidak ada angka dummy/hardcoded pada UI; seluruh KPI, grafik, dan tabel bersumber langsung dari database MySQL/MariaDB. Tidak ada sparkline dekoratif untuk KPI bernilai `0`.

---

## Copywriting & Accessibility Guardrails (R-02, R-32, R-39, R-40)

- **Bahasa:** 100% Bahasa Indonesia baku instansi (tidak mencampur `"17 hours ago"` atau format UTC mentah; seluruh tanggal memakai zona waktu `Asia/Jakarta` / WIB).
- **Tanpa Em Dash (R-02):** Dilarang menggunakan karakter em dash pada teks UI (sel kosong memakai `-`, placeholder dropdown memakai `Pilih ...`).
- **Aksesibilitas:** Semua elemen interaktif memakai elemen semantik native (`<button>`, `<a href>`, `<label htmlFor>`), `cursor: pointer` pada kontrol aktif (`cursor: not-allowed` saat disabled), focus ring terlihat jelas (`focus-visible:ring-2 focus-visible:ring-red-800`), navigasi keyboard lengkap (`Tab`, `Enter`, `Escape`), dan target sentuh mobile minimal `44px`.
