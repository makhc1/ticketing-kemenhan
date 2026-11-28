<?php

namespace Database\Seeders;

use App\Models\DamageType;
use App\Models\NotificationPreference;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketLog;
use App\Models\TicketStatus;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarehouseDisbursement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Master Satker / Unit (Struktur Ditjen Kuathan Kemhan — Permenhan No. 30 Tahun 2025 Pasal 578 & 581)
        $ditjen = Unit::updateOrCreate(['kode' => 'DITJEN_KUATHAN'], [
            'name' => 'Direktorat Jenderal Kekuatan Pertahanan',
            'short_name' => 'Ditjen Kuathan',
            'level' => 'ditjen',
            'parent_id' => null,
            'sort_order' => 1,
            'is_satker' => true,
            'is_active' => true,
        ]);

        $setditjen = Unit::updateOrCreate(['kode' => 'SET_DITJEN'], [
            'name' => 'Sekretariat Direktorat Jenderal',
            'short_name' => 'Setditjen',
            'level' => 'sekretariat',
            'parent_id' => $ditjen->id,
            'sort_order' => 2,
            'is_satker' => true,
            'is_active' => true,
        ]);

        // Bagian & Subbagian pada Sekretariat Ditjen Kuathan (Pasal 581)
        $bagProglap = Unit::updateOrCreate(['kode' => 'BAG_PROGLAP'], [
            'name' => 'Bagian Program dan Laporan',
            'short_name' => 'Bag Proglap',
            'level' => 'bagian',
            'parent_id' => $setditjen->id,
            'sort_order' => 3,
            'is_satker' => false,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBBAG_PROGAR', 'Subbagian Program Kerja dan Anggaran', 'Subbag Progar', 4],
            ['SUBBAG_BENDAHARA', 'Subbagian Perbendaharaan', 'Subbag Bendahara', 5],
            ['SUBBAG_EVALAP', 'Subbagian Evaluasi dan Pelaporan', 'Subbag Evalap', 6],
        ] as [$kode, $name, $short, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => 'subbagian',
                'parent_id' => $bagProglap->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        // Upgrade nomenklatur lama BAG_DATIN jika masih ada di database
        $legacyDatin = Unit::where('kode', 'BAG_DATIN')->first();
        if ($legacyDatin && ! Unit::where('kode', 'BAG_INFARSIP')->exists()) {
            $legacyDatin->update([
                'kode' => 'BAG_INFARSIP',
                'name' => 'Bagian Informasi, Arsip, dan Tata Laksana',
                'short_name' => 'Bag Infarsip',
                'level' => 'bagian',
                'parent_id' => $setditjen->id,
                'sort_order' => 7,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        $bagInfarsip = Unit::updateOrCreate(['kode' => 'BAG_INFARSIP'], [
            'name' => 'Bagian Informasi, Arsip, dan Tata Laksana',
            'short_name' => 'Bag Infarsip',
            'level' => 'bagian',
            'parent_id' => $setditjen->id,
            'sort_order' => 7,
            'is_satker' => false,
            'is_active' => true,
        ]);

        $subbagLahta = Unit::updateOrCreate(['kode' => 'SUBBAG_LAHTA'], [
            'name' => 'Subbagian Pengolahan Data dan Informasi',
            'short_name' => 'Subbag Lahta',
            'level' => 'subbagian',
            'parent_id' => $bagInfarsip->id,
            'sort_order' => 8,
            'is_satker' => false,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBBAG_DOKTAKA', 'Subbagian Dokumentasi, Arsip, dan Kepustakaan', 'Subbag Doktaka', 9],
            ['SUBBAG_RBTL', 'Subbagian Fasilitasi Reformasi Birokrasi dan Ketatalaksanaan', 'Subbag RB & Tatalaksana', 10],
        ] as [$kode, $name, $short, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => 'subbagian',
                'parent_id' => $bagInfarsip->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        $bagUmum = Unit::updateOrCreate(['kode' => 'BAG_UMUM'], [
            'name' => 'Bagian Umum',
            'short_name' => 'Bag Umum',
            'level' => 'bagian',
            'parent_id' => $setditjen->id,
            'sort_order' => 11,
            'is_satker' => false,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBBAG_KEPEG', 'Subbagian Kepegawaian', 'Subbag Kepeg', 12],
            ['SUBBAG_TURT', 'Subbagian Tata Usaha dan Rumah Tangga', 'Subbag TURT', 13],
        ] as [$kode, $name, $short, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => 'subbagian',
                'parent_id' => $bagUmum->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        // Direktorat Sumber Daya Manusia (Dit SDM) & Subdirektoratnya
        $ditSdm = Unit::updateOrCreate(['kode' => 'DIT_SDM'], [
            'name' => 'Direktorat Sumber Daya Manusia',
            'short_name' => 'Dit SDM',
            'level' => 'direktorat',
            'parent_id' => $ditjen->id,
            'sort_order' => 20,
            'is_satker' => true,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBDIT_RANTAM', 'Subdirektorat Perencanaan Penyediaan Tenaga dan Sistem Karier', 'Subdit Rantam', 'subdirektorat', 21],
            ['SUBDIT_BANGDIK', 'Subdirektorat Pengembangan dan Pendidikan', 'Subdit Bangdik', 'subdirektorat', 22],
            ['SUBDIT_WATPERS', 'Subdirektorat Perawatan Personel', 'Subdit Watpers', 'subdirektorat', 23],
            ['SUBDIT_SAHLUR', 'Subdirektorat Pemisahan dan Penyaluran', 'Subdit Sahlur', 'subdirektorat', 24],
            ['SUBBAG_TU_SDM', 'Subbagian Tata Usaha Dit SDM', 'Subbag TU SDM', 'subbagian', 25],
        ] as [$kode, $name, $short, $level, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => $level,
                'parent_id' => $ditSdm->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        // Direktorat Materiel (Dit Mat) & Subdirektoratnya
        $ditMat = Unit::updateOrCreate(['kode' => 'DIT_MAT'], [
            'name' => 'Direktorat Materiel',
            'short_name' => 'Dit Mat',
            'level' => 'direktorat',
            'parent_id' => $ditjen->id,
            'sort_order' => 30,
            'is_satker' => true,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBDIT_RENBUT', 'Subdirektorat Perencanaan Kebutuhan Alpalhankam', 'Subdit Renbut', 'subdirektorat', 31],
            ['SUBDIT_BANGMAT', 'Subdirektorat Pengembangan Materiel', 'Subdit Bangmat', 'subdirektorat', 32],
            ['SUBDIT_INVENTORI', 'Subdirektorat Inventori', 'Subdit Inventori', 'subdirektorat', 33],
            ['SUBDIT_IZIN_HIBAH', 'Subdirektorat Perizinan dan Hibah', 'Subdit Perizinan & Hibah', 'subdirektorat', 34],
            ['SUBBAG_TU_MAT', 'Subbagian Tata Usaha Dit Mat', 'Subbag TU Mat', 'subbagian', 35],
        ] as [$kode, $name, $short, $level, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => $level,
                'parent_id' => $ditMat->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        // Direktorat Fasilitas dan Jasa (Dit Fasjas) & Subdirektoratnya
        $ditFasjas = Unit::updateOrCreate(['kode' => 'DIT_FASJAS'], [
            'name' => 'Direktorat Fasilitas dan Jasa',
            'short_name' => 'Dit Fasjas',
            'level' => 'direktorat',
            'parent_id' => $ditjen->id,
            'sort_order' => 40,
            'is_satker' => true,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBDIT_FASPANG', 'Subdirektorat Fasilitas Pangkalan dan Daerah Latihan', 'Subdit Faspang', 'subdirektorat', 41],
            ['SUBDIT_LGA', 'Subdirektorat Jasa dan Sarana Prasarana Listrik, Gas, dan Air', 'Subdit LGA', 'subdirektorat', 42],
            ['SUBDIT_BBP', 'Subdirektorat Jasa dan Sarana Prasarana BBM dan Pelumas', 'Subdit BBP', 'subdirektorat', 43],
            ['SUBDIT_IKE', 'Subdirektorat Sistem Informasi, Komunikasi, dan Elektronika', 'Subdit Sisinfokomlek', 'subdirektorat', 44],
            ['SUBDIT_TB', 'Subdirektorat Tanah dan Bangunan', 'Subdit TB', 'subdirektorat', 45],
            ['SUBBAG_TU_FASJAS', 'Subbagian Tata Usaha Dit Fasjas', 'Subbag TU Fasjas', 'subbagian', 46],
        ] as [$kode, $name, $short, $level, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => $level,
                'parent_id' => $ditFasjas->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        // Direktorat Kesehatan (Dit Kes) & Subdirektoratnya
        $ditKes = Unit::updateOrCreate(['kode' => 'DIT_KES'], [
            'name' => 'Direktorat Kesehatan',
            'short_name' => 'Dit Kes',
            'level' => 'direktorat',
            'parent_id' => $ditjen->id,
            'sort_order' => 50,
            'is_satker' => true,
            'is_active' => true,
        ]);

        foreach ([
            ['SUBDIT_KUATKES', 'Subdirektorat Kekuatan Kesehatan', 'Subdit Kuatkes', 'subdirektorat', 51],
            ['SUBDIT_NAKES', 'Subdirektorat Tenaga Kesehatan', 'Subdit Nakes', 'subdirektorat', 52],
            ['SUBDIT_MATFASKES', 'Subdirektorat Materiil dan Fasilitas Kesehatan', 'Subdit Matfaskes', 'subdirektorat', 53],
            ['SUBDIT_DUKKES', 'Subdirektorat Dukungan Kesehatan', 'Subdit Dukkes', 'subdirektorat', 54],
            ['SUBBAG_TU_KES', 'Subbagian Tata Usaha Dit Kes', 'Subbag TU Kes', 'subbagian', 55],
        ] as [$kode, $name, $short, $level, $order]) {
            Unit::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'short_name' => $short,
                'level' => $level,
                'parent_id' => $ditKes->id,
                'sort_order' => $order,
                'is_satker' => false,
                'is_active' => true,
            ]);
        }

        // 2. Master Jenis Kerusakan
        $damageTypes = [
            ['HW_MATI', 'Perangkat Tidak Menyala', 'Hardware'],
            ['HW_PANAS', 'Terlalu Panas / Overheat', 'Hardware'],
            ['HW_LAMBAT', 'Kinerja Melambat', 'Hardware'],
            ['HW_LAYAR', 'Kerusakan Layar / Tampilan', 'Hardware'],
            ['HW_KEYBOARD', 'Keyboard / Tombol Rusak', 'Hardware'],
            ['HW_MEMORI', 'Kerusakan Memori (RAM)', 'Hardware'],
            ['HW_STORAGE', 'Kerusakan Media Penyimpanan', 'Hardware'],
            ['HW_PSU', 'Kerusakan Daya / Power Supply', 'Hardware'],
            ['HW_BATERAI', 'Baterai Tidak Bertahan', 'Hardware'],
            ['PRT_MACET', 'Kertas Macet (Printer)', 'Printer'],
            ['PRT_CETAK', 'Hasil Cetak Tidak Normal', 'Printer'],
            ['PRT_TINTA', 'Masalah Tinta / Toner', 'Printer'],
            ['NET_PUTUS', 'Jaringan Terputus', 'Jaringan'],
            ['NET_LAMBAT', 'Jaringan Lambat', 'Jaringan'],
            ['SW_OS', 'Masalah Sistem Operasi', 'Software'],
            ['SW_APP', 'Aplikasi Tidak Berjalan', 'Software'],
            ['SW_VIRUS', 'Infeksi Virus / Malware', 'Software'],
            ['LAIN', 'Lain-lain', 'Lain-lain'],
        ];

        $damageMap = [];
        foreach ($damageTypes as [$kode, $name, $category]) {
            $damageMap[$kode] = DamageType::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'category' => $category,
                'is_active' => true,
            ]);
        }

        // 3. Master Jenis Service
        $serviceMap = [];
        foreach ([
            ['CORRECTIVE', 'Corrective (perbaikan kerusakan)'],
            ['PREVENTIVE', 'Preventive (perawatan berkala)'],
            ['INSTALASI', 'Instalasi (pemasangan baru)'],
            ['UPGRADE', 'Upgrade (peningkatan spesifikasi)'],
        ] as [$kode, $name]) {
            $serviceMap[$kode] = ServiceType::updateOrCreate(['kode' => $kode], [
                'name' => $name,
                'is_active' => true,
            ]);
        }

        // 4. Status Tiket Ringkas (5 tahap utama + jeda sparepart + 2 terminasi)
        $statuses = [
            ['diajukan', 'Diajukan', 1, false, false, 'slate'],
            ['ditugaskan', 'Ditugaskan', 2, false, false, 'blue'],
            ['dalam_perbaikan', 'Dikerjakan', 3, false, false, 'blue'],
            ['menunggu_sparepart', 'Menunggu Sparepart', null, false, true, 'amber'],
            ['serah_terima', 'Serah Terima', 4, false, false, 'blue'],
            ['selesai', 'Selesai', 5, true, false, 'emerald'],
            ['ditolak', 'Ditolak', null, true, false, 'red'],
            ['dibatalkan', 'Dibatalkan', null, true, false, 'red'],
        ];

        $statusMap = [];
        foreach ($statuses as [$slug, $name, $order, $terminal, $pauses, $color]) {
            $statusMap[$slug] = TicketStatus::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'step_order' => $order,
                'is_terminal' => $terminal,
                'pauses_sla' => $pauses,
                'color_token' => $color,
            ]);
        }

        // 5. Pengguna (3 Role Minimalis: admin, teknisi, satker [1 Satker = 1 Akun])
        $password = Hash::make('password123');
        $userSpecs = [
            ['Admin Pengelola Subbag Lahta', 'admin', '000000000000000001', 'admin@demo.test', 'admin', 'Pengelola Layanan TIK & Gudang (Subbag Lahta)', 'Penata III/c', $subbagLahta->id],
            ['Teknisi Hardware TIK', 'teknisi', '900000000000000004', 'teknisi@demo.test', 'teknisi', 'Teknisi TIK / Pranata Komputer', 'Pengatur Tk.I', $subbagLahta->id],
            ['Akun Satker Dit Fasjas', 'dit_fasjas', null, 'dit.fasjas@demo.test', 'satker', 'Akun Bersama Satker', null, $ditFasjas->id],
            ['Akun Satker Setditjen', 'setditjen', null, 'setditjen@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $setditjen->id],
            ['Akun Satker Dit SDM', 'dit_sdm', null, 'dit.sdm@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $ditSdm->id],
            ['Akun Satker Dit Mat', 'dit_mat', null, 'dit.mat@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $ditMat->id],
            ['Akun Satker Dit Kes', 'dit_kes', null, 'dit.kes@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $ditKes->id],
        ];

        $usersByUsername = [];
        foreach ($userSpecs as [$name, $username, $nrp, $email, $role, $position, $rank, $unitId]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'username' => $username,
                'nrp_nip' => $nrp,
                'password' => $password,
                'position' => $position,
                'rank' => $rank,
                'unit_id' => $unitId,
                'role' => $role,
                'is_active' => true,
            ]);
            $usersByUsername[$username] = $user;

            foreach (array_keys(config('service_hardware.notification_events')) as $eventKey) {
                NotificationPreference::firstOrCreate(
                    ['user_id' => $user->id, 'event_key' => $eventKey],
                    ['via_inapp' => true, 'via_email' => false, 'via_wa' => false]
                );
            }
        }

        // 6. Master Teknisi
        $techProfile = Technician::updateOrCreate(['user_id' => $usersByUsername['teknisi']->id], [
            'name' => 'Teknisi Hardware TIK',
            'type' => 'internal',
            'skills' => 'Hardware PC, Laptop, RAM/SSD, Printer, Jaringan LAN',
            'phone' => '081234567890',
            'max_load' => 5,
            'rating' => 5.00,
            'is_active' => true,
        ]);

        // 7. Data Awal Tiket & Log Pengeluaran Gudang
        if (Ticket::count() === 0) {
            $satkerFasjas = $usersByUsername['dit_fasjas'];
            $adminUser = $usersByUsername['admin'];
            $techUser = $usersByUsername['teknisi'];

            $ticket1 = Ticket::create([
                'code' => 'SRV/2026/00001',
                'title' => 'PC All-in-One Ruang Kasubdit Sisinfokomlek Melambat',
                'device_name' => 'PC All-in-One HP ProOne 440',
                'reporter_name' => 'Kolonel Budi Santoso',
                'requester_position' => 'Kabag / Kasubdit',
                'room_name' => 'Ruang Kasubdit Sisinfokomlek Lantai 2',
                'damage_type_id' => $damageMap['HW_LAMBAT']->id,
                'damage_text' => 'Booting sangat lama dan sering hang saat membuka dokumen',
                'service_type_id' => $serviceMap['CORRECTIVE']->id,
                'priority' => Ticket::priorityForPosition('Kabag / Kasubdit'),
                'description' => 'Perangkat PC All-in-One di meja kerja melambat drastis sejak dua hari lalu. Mohon pengecekan kesehatan SSD dan RAM.',
                'requester_id' => $satkerFasjas->id,
                'unit_id' => $ditFasjas->id,
                'status_id' => $statusMap['dalam_perbaikan']->id,
                'primary_technician_id' => $techProfile->id,
                'sla_due_at' => now()->addHours(config('service_hardware.sla_hours.Tinggi', 24)),
            ]);

            TicketAssignment::create([
                'ticket_id' => $ticket1->id,
                'technician_id' => $techProfile->id,
                'role_label' => 'Teknisi Utama',
                'status' => 'dikerjakan',
                'target_at' => $ticket1->sla_due_at,
                'started_at' => now()->subHour(),
                'assigned_by' => $adminUser->id,
                'note' => 'Segera periksa SSD & RAM.',
            ]);

            TicketLog::create([
                'ticket_id' => $ticket1->id,
                'from_status_id' => null,
                'to_status_id' => $statusMap['diajukan']->id,
                'actor_id' => $satkerFasjas->id,
                'note' => 'Tiket diajukan atas nama Kolonel Budi Santoso (Kabag / Kasubdit) - Ruang Kasubdit Sisinfokomlek Lantai 2.',
            ]);

            TicketLog::create([
                'ticket_id' => $ticket1->id,
                'from_status_id' => $statusMap['diajukan']->id,
                'to_status_id' => $statusMap['dalam_perbaikan']->id,
                'actor_id' => $techUser->id,
                'note' => 'Teknisi mulai mengerjakan perbaikan perangkat.',
            ]);

            $ticket2 = Ticket::create([
                'code' => 'SRV/2026/00002',
                'title' => 'Laptop Ruang Direktur Fasjas Tidak Menyala',
                'device_name' => 'Laptop Lenovo ThinkPad X1 Carbon',
                'reporter_name' => 'Brigjen TNI Hendra Wijaya',
                'requester_position' => 'Sesditjen / Direktur',
                'room_name' => 'Ruang Direktur Fasjas Lantai 3',
                'damage_type_id' => $damageMap['HW_MATI']->id,
                'damage_text' => 'Lampu indikator daya tidak menyala',
                'service_type_id' => $serviceMap['CORRECTIVE']->id,
                'priority' => Ticket::priorityForPosition('Sesditjen / Direktur'),
                'description' => 'Laptop tidak merespons saat tombol power ditekan meski adaptor terhubung.',
                'requester_id' => $satkerFasjas->id,
                'unit_id' => $ditFasjas->id,
                'status_id' => $statusMap['diajukan']->id,
                'sla_due_at' => now()->addHours(config('service_hardware.sla_hours.Kritis', 8)),
            ]);

            TicketLog::create([
                'ticket_id' => $ticket2->id,
                'from_status_id' => null,
                'to_status_id' => $statusMap['diajukan']->id,
                'actor_id' => $satkerFasjas->id,
                'note' => 'Tiket diajukan atas nama Brigjen TNI Hendra Wijaya (Sesditjen / Direktur) - Ruang Direktur Fasjas Lantai 3.',
            ]);

            if (WarehouseDisbursement::count() === 0) {
                WarehouseDisbursement::create([
                    'code' => 'GDG/2026/00001',
                    'ticket_id' => $ticket1->id,
                    'unit_id' => $ditFasjas->id,
                    'room_name' => $ticket1->room_name,
                    'category' => 'SSD',
                    'part_name' => 'SSD NVMe M.2 512GB Samsung 980',
                    'quantity' => 1,
                    'old_part_status' => 'dikembalikan',
                    'note' => 'Penggantian SSD lama yang mengalami bad sector.',
                    'requested_by' => $techUser->id,
                    'verification_status' => 'menunggu',
                    'disbursed_at' => now(),
                ]);

                WarehouseDisbursement::create([
                    'code' => 'GDG/2026/00002',
                    'ticket_id' => null,
                    'unit_id' => $setditjen->id,
                    'room_name' => 'Ruang Subbag Lahta (Bag Infarsip) Lantai 1',
                    'category' => 'RAM',
                    'part_name' => 'RAM DDR4 8GB 3200MHz Kingston',
                    'quantity' => 2,
                    'old_part_status' => 'tidak_ada',
                    'note' => 'Upgrade memori workstation pengolahan data.',
                    'requested_by' => $adminUser->id,
                    'verification_status' => 'disetujui',
                    'verified_by' => $adminUser->id,
                    'verified_at' => now(),
                    'verification_note' => 'Dicatat langsung oleh Admin.',
                    'disbursed_at' => now(),
                ]);
            }
        }
    }
}
