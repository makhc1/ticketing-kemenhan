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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Master Satker / Unit (Struktur Ditjen Kuathan Kemhan — Permenhan No. 30 Tahun 2025 Pasal 578 & 581)
        $unitUpdateColumns = [
            'name',
            'short_name',
            'level',
            'parent_id',
            'path',
            'sort_order',
            'is_satker',
            'is_active',
            'updated_at',
        ];

        Unit::upsert([
            [
                'kode' => 'DITJEN_KUATHAN',
                'name' => 'Direktorat Jenderal Kekuatan Pertahanan',
                'short_name' => 'Ditjen Kuathan',
                'level' => 'ditjen',
                'parent_id' => null,
                'path' => 'DITJEN_KUATHAN',
                'sort_order' => 1,
                'is_satker' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['kode'], $unitUpdateColumns);

        $ditjenId = (int) Unit::where('kode', 'DITJEN_KUATHAN')->value('id');

        $level1Specs = [
            ['SET_DITJEN', 'Sekretariat Direktorat Jenderal', 'Setditjen', 'sekretariat', 2],
            ['DIT_SDM', 'Direktorat Sumber Daya Manusia', 'Dit SDM', 'direktorat', 20],
            ['DIT_MAT', 'Direktorat Materiel', 'Dit Mat', 'direktorat', 30],
            ['DIT_FASJAS', 'Direktorat Fasilitas dan Jasa', 'Dit Fasjas', 'direktorat', 40],
            ['DIT_KES', 'Direktorat Kesehatan', 'Dit Kes', 'direktorat', 50],
        ];

        Unit::upsert(array_map(
            fn (array $spec): array => [
                'kode' => $spec[0],
                'name' => $spec[1],
                'short_name' => $spec[2],
                'level' => $spec[3],
                'parent_id' => $ditjenId,
                'path' => 'DITJEN_KUATHAN/'.$spec[0],
                'sort_order' => $spec[4],
                'is_satker' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $level1Specs
        ), ['kode'], $unitUpdateColumns);

        $level1Ids = Unit::whereIn('kode', array_column($level1Specs, 0))
            ->pluck('id', 'kode');

        // Upgrade nomenklatur lama BAG_DATIN jika masih ada di database
        $datinKodes = Unit::whereIn('kode', ['BAG_DATIN', 'BAG_INFARSIP'])->pluck('kode')->all();
        if (in_array('BAG_DATIN', $datinKodes, true) && ! in_array('BAG_INFARSIP', $datinKodes, true)) {
            Unit::where('kode', 'BAG_DATIN')->update([
                'kode' => 'BAG_INFARSIP',
                'name' => 'Bagian Informasi, Arsip, dan Tata Laksana',
                'short_name' => 'Bag Infarsip',
                'level' => 'bagian',
                'parent_id' => (int) $level1Ids['SET_DITJEN'],
                'path' => 'DITJEN_KUATHAN/SET_DITJEN/BAG_INFARSIP',
                'sort_order' => 7,
                'is_satker' => false,
                'is_active' => true,
                'updated_at' => $now,
            ]);
        }

        $level2Specs = [
            // Bagian pada Sekretariat Ditjen Kuathan (Pasal 581)
            ['SET_DITJEN', 'BAG_PROGLAP', 'Bagian Program dan Laporan', 'Bag Proglap', 'bagian', 3],
            ['SET_DITJEN', 'BAG_INFARSIP', 'Bagian Informasi, Arsip, dan Tata Laksana', 'Bag Infarsip', 'bagian', 7],
            ['SET_DITJEN', 'BAG_UMUM', 'Bagian Umum', 'Bag Umum', 'bagian', 11],
            // Subdirektorat & Subbagian TU pada Dit SDM
            ['DIT_SDM', 'SUBDIT_RANTAM', 'Subdirektorat Perencanaan Penyediaan Tenaga dan Sistem Karier', 'Subdit Rantam', 'subdirektorat', 21],
            ['DIT_SDM', 'SUBDIT_BANGDIK', 'Subdirektorat Pengembangan dan Pendidikan', 'Subdit Bangdik', 'subdirektorat', 22],
            ['DIT_SDM', 'SUBDIT_WATPERS', 'Subdirektorat Perawatan Personel', 'Subdit Watpers', 'subdirektorat', 23],
            ['DIT_SDM', 'SUBDIT_SAHLUR', 'Subdirektorat Pemisahan dan Penyaluran', 'Subdit Sahlur', 'subdirektorat', 24],
            ['DIT_SDM', 'SUBBAG_TU_SDM', 'Subbagian Tata Usaha Dit SDM', 'Subbag TU SDM', 'subbagian', 25],
            // Subdirektorat & Subbagian TU pada Dit Mat
            ['DIT_MAT', 'SUBDIT_RENBUT', 'Subdirektorat Perencanaan Kebutuhan Alpalhankam', 'Subdit Renbut', 'subdirektorat', 31],
            ['DIT_MAT', 'SUBDIT_BANGMAT', 'Subdirektorat Pengembangan Materiel', 'Subdit Bangmat', 'subdirektorat', 32],
            ['DIT_MAT', 'SUBDIT_INVENTORI', 'Subdirektorat Inventori', 'Subdit Inventori', 'subdirektorat', 33],
            ['DIT_MAT', 'SUBDIT_IZIN_HIBAH', 'Subdirektorat Perizinan dan Hibah', 'Subdit Perizinan & Hibah', 'subdirektorat', 34],
            ['DIT_MAT', 'SUBBAG_TU_MAT', 'Subbagian Tata Usaha Dit Mat', 'Subbag TU Mat', 'subbagian', 35],
            // Subdirektorat & Subbagian TU pada Dit Fasjas
            ['DIT_FASJAS', 'SUBDIT_FASPANG', 'Subdirektorat Fasilitas Pangkalan dan Daerah Latihan', 'Subdit Faspang', 'subdirektorat', 41],
            ['DIT_FASJAS', 'SUBDIT_LGA', 'Subdirektorat Jasa dan Sarana Prasarana Listrik, Gas, dan Air', 'Subdit LGA', 'subdirektorat', 42],
            ['DIT_FASJAS', 'SUBDIT_BBP', 'Subdirektorat Jasa dan Sarana Prasarana BBM dan Pelumas', 'Subdit BBP', 'subdirektorat', 43],
            ['DIT_FASJAS', 'SUBDIT_IKE', 'Subdirektorat Sistem Informasi, Komunikasi, dan Elektronika', 'Subdit Sisinfokomlek', 'subdirektorat', 44],
            ['DIT_FASJAS', 'SUBDIT_TB', 'Subdirektorat Tanah dan Bangunan', 'Subdit TB', 'subdirektorat', 45],
            ['DIT_FASJAS', 'SUBBAG_TU_FASJAS', 'Subbagian Tata Usaha Dit Fasjas', 'Subbag TU Fasjas', 'subbagian', 46],
            // Subdirektorat & Subbagian TU pada Dit Kes
            ['DIT_KES', 'SUBDIT_KUATKES', 'Subdirektorat Kekuatan Kesehatan', 'Subdit Kuatkes', 'subdirektorat', 51],
            ['DIT_KES', 'SUBDIT_NAKES', 'Subdirektorat Tenaga Kesehatan', 'Subdit Nakes', 'subdirektorat', 52],
            ['DIT_KES', 'SUBDIT_MATFASKES', 'Subdirektorat Materiil dan Fasilitas Kesehatan', 'Subdit Matfaskes', 'subdirektorat', 53],
            ['DIT_KES', 'SUBDIT_DUKKES', 'Subdirektorat Dukungan Kesehatan', 'Subdit Dukkes', 'subdirektorat', 54],
            ['DIT_KES', 'SUBBAG_TU_KES', 'Subbagian Tata Usaha Dit Kes', 'Subbag TU Kes', 'subbagian', 55],
        ];

        Unit::upsert(array_map(
            fn (array $spec): array => [
                'kode' => $spec[1],
                'name' => $spec[2],
                'short_name' => $spec[3],
                'level' => $spec[4],
                'parent_id' => (int) $level1Ids[$spec[0]],
                'path' => 'DITJEN_KUATHAN/'.$spec[0].'/'.$spec[1],
                'sort_order' => $spec[5],
                'is_satker' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $level2Specs
        ), ['kode'], $unitUpdateColumns);

        $bagianIds = Unit::whereIn('kode', ['BAG_PROGLAP', 'BAG_INFARSIP', 'BAG_UMUM'])
            ->pluck('id', 'kode');

        $level3Specs = [
            ['BAG_PROGLAP', 'SUBBAG_PROGAR', 'Subbagian Program Kerja dan Anggaran', 'Subbag Progar', 4],
            ['BAG_PROGLAP', 'SUBBAG_BENDAHARA', 'Subbagian Perbendaharaan', 'Subbag Bendahara', 5],
            ['BAG_PROGLAP', 'SUBBAG_EVALAP', 'Subbagian Evaluasi dan Pelaporan', 'Subbag Evalap', 6],
            ['BAG_INFARSIP', 'SUBBAG_LAHTA', 'Subbagian Pengolahan Data dan Informasi', 'Subbag Lahta', 8],
            ['BAG_INFARSIP', 'SUBBAG_DOKTAKA', 'Subbagian Dokumentasi, Arsip, dan Kepustakaan', 'Subbag Doktaka', 9],
            ['BAG_INFARSIP', 'SUBBAG_RBTL', 'Subbagian Fasilitasi Reformasi Birokrasi dan Ketatalaksanaan', 'Subbag RB & Tatalaksana', 10],
            ['BAG_UMUM', 'SUBBAG_KEPEG', 'Subbagian Kepegawaian', 'Subbag Kepeg', 12],
            ['BAG_UMUM', 'SUBBAG_TURT', 'Subbagian Tata Usaha dan Rumah Tangga', 'Subbag TURT', 13],
        ];

        Unit::upsert(array_map(
            fn (array $spec): array => [
                'kode' => $spec[1],
                'name' => $spec[2],
                'short_name' => $spec[3],
                'level' => 'subbagian',
                'parent_id' => (int) $bagianIds[$spec[0]],
                'path' => 'DITJEN_KUATHAN/SET_DITJEN/'.$spec[0].'/'.$spec[1],
                'sort_order' => $spec[4],
                'is_satker' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $level3Specs
        ), ['kode'], $unitUpdateColumns);

        $subbagLahtaId = (int) Unit::where('kode', 'SUBBAG_LAHTA')->value('id');
        $setditjenId = (int) $level1Ids['SET_DITJEN'];
        $ditSdmId = (int) $level1Ids['DIT_SDM'];
        $ditMatId = (int) $level1Ids['DIT_MAT'];
        $ditFasjasId = (int) $level1Ids['DIT_FASJAS'];
        $ditKesId = (int) $level1Ids['DIT_KES'];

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

        DamageType::upsert(array_map(
            fn (array $item): array => [
                'kode' => $item[0],
                'name' => $item[1],
                'category' => $item[2],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $damageTypes
        ), ['kode'], ['name', 'category', 'is_active', 'updated_at']);

        $damageIds = DamageType::whereIn('kode', ['HW_LAMBAT', 'HW_MATI'])->pluck('id', 'kode');

        // 3. Master Jenis Service
        $serviceTypes = [
            ['CORRECTIVE', 'Corrective (perbaikan kerusakan)'],
            ['PREVENTIVE', 'Preventive (perawatan berkala)'],
            ['INSTALASI', 'Instalasi (pemasangan baru)'],
            ['UPGRADE', 'Upgrade (peningkatan spesifikasi)'],
        ];

        ServiceType::upsert(array_map(
            fn (array $item): array => [
                'kode' => $item[0],
                'name' => $item[1],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $serviceTypes
        ), ['kode'], ['name', 'is_active', 'updated_at']);

        $serviceIds = ServiceType::whereIn('kode', ['CORRECTIVE'])->pluck('id', 'kode');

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

        TicketStatus::upsert(array_map(
            fn (array $item): array => [
                'slug' => $item[0],
                'name' => $item[1],
                'step_order' => $item[2],
                'is_terminal' => $item[3],
                'pauses_sla' => $item[4],
                'color_token' => $item[5],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $statuses
        ), ['slug'], ['name', 'step_order', 'is_terminal', 'pauses_sla', 'color_token', 'updated_at']);

        $statusIds = TicketStatus::whereIn('slug', ['diajukan', 'dalam_perbaikan'])->pluck('id', 'slug');

        // 5. Pengguna (3 Role Minimalis: admin, teknisi, satker [1 Satker = 1 Akun])
        $password = Hash::make('password123');
        $userSpecs = [
            ['Admin Pengelola Subbag Lahta', 'admin', '000000000000000001', 'admin@demo.test', 'admin', 'Pengelola Layanan TIK & Gudang (Subbag Lahta)', 'Penata III/c', $subbagLahtaId],
            ['Teknisi Hardware TIK', 'teknisi', '900000000000000004', 'teknisi@demo.test', 'teknisi', 'Teknisi TIK / Pranata Komputer', 'Pengatur Tk.I', $subbagLahtaId],
            ['Akun Satker Dit Fasjas', 'dit_fasjas', null, 'dit.fasjas@demo.test', 'satker', 'Akun Bersama Satker', null, $ditFasjasId],
            ['Akun Satker Setditjen', 'setditjen', null, 'setditjen@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $setditjenId],
            ['Akun Satker Dit SDM', 'dit_sdm', null, 'dit.sdm@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $ditSdmId],
            ['Akun Satker Dit Mat', 'dit_mat', null, 'dit.mat@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $ditMatId],
            ['Akun Satker Dit Kes', 'dit_kes', null, 'dit.kes@kuathan.go.id', 'satker', 'Akun Bersama Satker', null, $ditKesId],
        ];

        User::upsert(array_map(
            fn (array $spec): array => [
                'name' => $spec[0],
                'username' => $spec[1],
                'nrp_nip' => $spec[2],
                'email' => $spec[3],
                'password' => $password,
                'role' => $spec[4],
                'position' => $spec[5],
                'rank' => $spec[6],
                'unit_id' => $spec[7],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $userSpecs
        ), ['email'], ['name', 'username', 'nrp_nip', 'password', 'role', 'position', 'rank', 'unit_id', 'is_active', 'updated_at']);

        $userIds = User::whereIn('username', array_column($userSpecs, 1))
            ->pluck('id', 'username');

        $eventKeys = array_keys(config('service_hardware.notification_events'));
        $preferenceRows = [];
        foreach ($userIds as $userId) {
            foreach ($eventKeys as $eventKey) {
                $preferenceRows[] = [
                    'user_id' => (int) $userId,
                    'event_key' => $eventKey,
                    'via_inapp' => true,
                    'via_email' => false,
                    'via_wa' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        NotificationPreference::insertOrIgnore($preferenceRows);

        // 6. Master Teknisi
        $techProfile = Technician::updateOrCreate(['user_id' => (int) $userIds['teknisi']], [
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
            DB::transaction(function () use (
                $userIds,
                $ditFasjasId,
                $setditjenId,
                $damageIds,
                $serviceIds,
                $statusIds,
                $techProfile,
                $now
            ): void {
                $satkerFasjasId = (int) $userIds['dit_fasjas'];
                $adminUserId = (int) $userIds['admin'];
                $techUserId = (int) $userIds['teknisi'];

                $ticket1 = Ticket::create([
                    'code' => 'SRV/2026/00001',
                    'title' => 'PC All-in-One Ruang Kasubdit Sisinfokomlek Melambat',
                    'device_name' => 'PC All-in-One HP ProOne 440',
                    'reporter_name' => 'Kolonel Budi Santoso',
                    'requester_position' => 'Kabag / Kasubdit',
                    'room_name' => 'Ruang Kasubdit Sisinfokomlek Lantai 2',
                    'damage_type_id' => (int) $damageIds['HW_LAMBAT'],
                    'damage_text' => 'Booting sangat lama dan sering hang saat membuka dokumen',
                    'service_type_id' => (int) $serviceIds['CORRECTIVE'],
                    'priority' => Ticket::priorityForPosition('Kabag / Kasubdit'),
                    'description' => 'Perangkat PC All-in-One di meja kerja melambat drastis sejak dua hari lalu. Mohon pengecekan kesehatan SSD dan RAM.',
                    'requester_id' => $satkerFasjasId,
                    'unit_id' => $ditFasjasId,
                    'status_id' => (int) $statusIds['dalam_perbaikan'],
                    'primary_technician_id' => $techProfile->id,
                    'sla_due_at' => $now->copy()->addHours(config('service_hardware.sla_hours.Tinggi', 24)),
                ]);

                $ticket2 = Ticket::create([
                    'code' => 'SRV/2026/00002',
                    'title' => 'Laptop Ruang Direktur Fasjas Tidak Menyala',
                    'device_name' => 'Laptop Lenovo ThinkPad X1 Carbon',
                    'reporter_name' => 'Brigjen TNI Hendra Wijaya',
                    'requester_position' => 'Sesditjen / Direktur',
                    'room_name' => 'Ruang Direktur Fasjas Lantai 3',
                    'damage_type_id' => (int) $damageIds['HW_MATI'],
                    'damage_text' => 'Lampu indikator daya tidak menyala',
                    'service_type_id' => (int) $serviceIds['CORRECTIVE'],
                    'priority' => Ticket::priorityForPosition('Sesditjen / Direktur'),
                    'description' => 'Laptop tidak merespons saat tombol power ditekan meski adaptor terhubung.',
                    'requester_id' => $satkerFasjasId,
                    'unit_id' => $ditFasjasId,
                    'status_id' => (int) $statusIds['diajukan'],
                    'sla_due_at' => $now->copy()->addHours(config('service_hardware.sla_hours.Kritis', 8)),
                ]);

                TicketAssignment::create([
                    'ticket_id' => $ticket1->id,
                    'technician_id' => $techProfile->id,
                    'role_label' => 'Teknisi Utama',
                    'status' => 'dikerjakan',
                    'target_at' => $ticket1->sla_due_at,
                    'started_at' => $now->copy()->subHour(),
                    'assigned_by' => $adminUserId,
                    'note' => 'Segera periksa SSD & RAM.',
                ]);

                TicketLog::insert([
                    [
                        'ticket_id' => $ticket1->id,
                        'from_status_id' => null,
                        'to_status_id' => (int) $statusIds['diajukan'],
                        'actor_id' => $satkerFasjasId,
                        'note' => 'Tiket diajukan atas nama Kolonel Budi Santoso (Kabag / Kasubdit) - Ruang Kasubdit Sisinfokomlek Lantai 2.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'ticket_id' => $ticket1->id,
                        'from_status_id' => (int) $statusIds['diajukan'],
                        'to_status_id' => (int) $statusIds['dalam_perbaikan'],
                        'actor_id' => $techUserId,
                        'note' => 'Teknisi mulai mengerjakan perbaikan perangkat.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'ticket_id' => $ticket2->id,
                        'from_status_id' => null,
                        'to_status_id' => (int) $statusIds['diajukan'],
                        'actor_id' => $satkerFasjasId,
                        'note' => 'Tiket diajukan atas nama Brigjen TNI Hendra Wijaya (Sesditjen / Direktur) - Ruang Direktur Fasjas Lantai 3.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);

                if (WarehouseDisbursement::count() === 0) {
                    WarehouseDisbursement::insert([
                        [
                            'code' => 'GDG/2026/00001',
                            'ticket_id' => $ticket1->id,
                            'unit_id' => $ditFasjasId,
                            'room_name' => $ticket1->room_name,
                            'category' => 'SSD',
                            'part_name' => 'SSD NVMe M.2 512GB Samsung 980',
                            'quantity' => 1,
                            'old_part_status' => 'dikembalikan',
                            'note' => 'Penggantian SSD lama yang mengalami bad sector.',
                            'requested_by' => $techUserId,
                            'verification_status' => 'menunggu',
                            'verified_by' => null,
                            'verified_at' => null,
                            'verification_note' => null,
                            'disbursed_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                        [
                            'code' => 'GDG/2026/00002',
                            'ticket_id' => null,
                            'unit_id' => $setditjenId,
                            'room_name' => 'Ruang Subbag Lahta (Bag Infarsip) Lantai 1',
                            'category' => 'RAM',
                            'part_name' => 'RAM DDR4 8GB 3200MHz Kingston',
                            'quantity' => 2,
                            'old_part_status' => 'tidak_ada',
                            'note' => 'Upgrade memori workstation pengolahan data.',
                            'requested_by' => $adminUserId,
                            'verification_status' => 'disetujui',
                            'verified_by' => $adminUserId,
                            'verified_at' => $now,
                            'verification_note' => 'Dicatat langsung oleh Admin.',
                            'disbursed_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                    ]);
                }
            });
        }
    }
}
