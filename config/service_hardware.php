<?php

return [
    'demo_mode' => (bool) env('DEMO_MODE', false),
    'two_factor_enabled' => (bool) env('TWO_FACTOR_ENABLED', false),

    'roles' => [
        'admin' => 'Admin Bag Infarsip / Lahta',
        'teknisi' => 'Teknisi TIK (Subbag Lahta)',
        'satker' => 'Akun Satker',
    ],

    'positions' => [
        'Dirjen Kuathan' => 'Kritis',
        'Sesditjen / Direktur' => 'Kritis',
        'Kabag / Kasubdit' => 'Tinggi',
        'Kasubbag / Kasi' => 'Sedang',
        'Jabatan Fungsional / Staf' => 'Rendah',
    ],

    'position_eselons' => [
        'Dirjen Kuathan' => 'Eselon I.a',
        'Sesditjen / Direktur' => 'Eselon II.a',
        'Kabag / Kasubdit' => 'Eselon III.a',
        'Kasubbag / Kasi' => 'Eselon IV.a',
        'Jabatan Fungsional / Staf' => 'Jabfung / Pelaksana',
    ],

    'priorities' => [
        'Kritis',
        'Tinggi',
        'Sedang',
        'Rendah',
    ],

    'sla_hours' => [
        'Kritis' => 8,
        'Tinggi' => 24,
        'Sedang' => 120,
        'Rendah' => 168,
    ],

    'unit_levels' => [
        'kementerian',
        'sekjen',
        'ditjen',
        'biro',
        'direktorat',
        'sekretariat',
        'subdirektorat',
        'bagian',
        'subbagian',
        'seksi',
        'kelompok jabfung',
    ],

    'notification_events' => [
        'ticket_status_changed' => 'Perubahan status tiket',
        'ticket_assigned' => 'Penugasan tiket kepada teknisi',
        'warehouse_requested' => 'Pengajuan barang keluar gudang',
        'warehouse_verified' => 'Hasil verifikasi barang keluar gudang',
        'sla_breached' => 'Eskalasi SLA terlampaui',
    ],

    'part_categories' => [
        'RAM',
        'SSD',
        'HDD',
        'Prosesor',
        'Motherboard',
        'Power Supply (PSU)',
        'Baterai',
        'Layar / LCD',
        'Keyboard',
        'Kipas / Thermal',
        'Kartu Jaringan / WiFi',
        'Kabel / Aksesoris',
        'Lainnya',
    ],

    'old_part_statuses' => [
        'dikembalikan' => 'Dikembalikan ke Gudang',
        'belum_dikembalikan' => 'Belum Dikembalikan',
        'tidak_ada' => 'Tidak Ada (Pasang Baru)',
    ],

    'warehouse_verification_statuses' => [
        'menunggu' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ],
];
