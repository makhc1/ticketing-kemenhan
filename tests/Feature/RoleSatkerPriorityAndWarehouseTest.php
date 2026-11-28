<?php

namespace Tests\Feature;

use App\Models\DamageType;
use App\Models\NotificationPreference;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketStatus;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarehouseDisbursement;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleSatkerPriorityAndWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unitA;

    private Unit $unitB;

    private DamageType $damageType;

    private ServiceType $serviceType;

    /** @var array<string, TicketStatus> */
    private array $statuses = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->unitA = Unit::create([
            'kode' => 'DIT_FASJAS',
            'name' => 'Direktorat Fasilitas dan Jasa',
            'short_name' => 'Dit Fasjas',
            'level' => 'direktorat',
            'is_satker' => true,
            'is_active' => true,
        ]);

        $this->unitB = Unit::create([
            'kode' => 'DIT_SDM',
            'name' => 'Direktorat Sumber Daya Manusia',
            'short_name' => 'Dit SDM',
            'level' => 'direktorat',
            'is_satker' => true,
            'is_active' => true,
        ]);

        $this->damageType = DamageType::create([
            'kode' => 'HW_MATI',
            'name' => 'Perangkat Tidak Menyala',
            'category' => 'Hardware',
            'is_active' => true,
        ]);

        $this->serviceType = ServiceType::create([
            'kode' => 'CORRECTIVE',
            'name' => 'Corrective',
            'is_active' => true,
        ]);

        foreach ([
            ['diajukan', 'Diajukan', 1, false, false, 'slate'],
            ['ditugaskan', 'Ditugaskan', 2, false, false, 'blue'],
            ['dalam_perbaikan', 'Dikerjakan', 3, false, false, 'blue'],
            ['menunggu_sparepart', 'Menunggu Sparepart', null, false, true, 'amber'],
            ['serah_terima', 'Serah Terima', 4, false, false, 'blue'],
            ['selesai', 'Selesai', 5, true, false, 'emerald'],
            ['ditolak', 'Ditolak', null, true, false, 'red'],
            ['dibatalkan', 'Dibatalkan', null, true, false, 'red'],
        ] as [$slug, $name, $order, $terminal, $pauses, $color]) {
            $this->statuses[$slug] = TicketStatus::create([
                'slug' => $slug,
                'name' => $name,
                'step_order' => $order,
                'is_terminal' => $terminal,
                'pauses_sla' => $pauses,
                'color_token' => $color,
            ]);
        }
    }

    private function makeUser(string $role, string $username, string $email, ?Unit $unit = null): User
    {
        return User::create([
            'name' => "User {$username}",
            'username' => $username,
            'email' => $email,
            'password' => Hash::make('password123'),
            'unit_id' => $unit?->id ?? $this->unitA->id,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_users_can_login_with_username_and_redirect_to_role_home(): void
    {
        $this->makeUser('satker', 'dit_fasjas', 'fasjas@test.local', $this->unitA);
        $this->makeUser('teknisi', 'tech_andi', 'andi@test.local', $this->unitA);
        $this->makeUser('admin', 'admin_utama', 'admin@test.local', $this->unitA);

        $this->post('/login', ['identity' => 'dit_fasjas', 'password' => 'password123'])
            ->assertRedirect('/tiket');
        $this->post('/logout');

        $this->post('/login', ['identity' => 'tech_andi', 'password' => 'password123'])
            ->assertRedirect('/teknisi');
        $this->post('/logout');

        $this->post('/login', ['identity' => 'admin_utama', 'password' => 'password123'])
            ->assertRedirect('/dashboard');
    }

    public function test_single_satker_account_rule_is_enforced_and_manageable_from_master_unit(): void
    {
        $admin = $this->makeUser('admin', 'admin1', 'admin1@test.local', $this->unitA);

        // Admin creates 1 Satker account directly from Master Satker
        $this->actingAs($admin)
            ->post("/master/unit/{$this->unitA->id}/akun-satker", [
                'name' => 'Akun Satker Dit Fasjas',
                'username' => 'dit_fasjas',
                'email' => 'dit.fasjas@kuathan.go.id',
                'password' => 'password123',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'username' => 'dit_fasjas',
            'role' => 'satker',
            'unit_id' => $this->unitA->id,
        ]);

        // Creating a second Satker account for the same unit via Master Pengguna is rejected
        $this->actingAs($admin)
            ->post('/master/pengguna', [
                'name' => 'Akun Dobel Dit Fasjas',
                'username' => 'dit_fasjas_2',
                'email' => 'dobel@kuathan.go.id',
                'password' => 'password123',
                'role' => 'satker',
                'unit_id' => $this->unitA->id,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('unit_id');

        // Updating the existing Satker account via Master Satker succeeds without duplicate error
        $this->actingAs($admin)
            ->post("/master/unit/{$this->unitA->id}/akun-satker", [
                'name' => 'Akun Resmi Dit Fasjas',
                'username' => 'satker_fasjas',
                'email' => 'dit.fasjas@kuathan.go.id',
                'password' => '',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertSame(1, User::where('role', 'satker')->where('unit_id', $this->unitA->id)->count());
        $this->assertDatabaseHas('users', ['username' => 'satker_fasjas', 'unit_id' => $this->unitA->id]);
    }

    public function test_ticket_priority_is_locked_by_position_and_admin_can_override_for_emergencies(): void
    {
        $admin = $this->makeUser('admin', 'admin_prio', 'admin.prio@test.local', $this->unitA);
        $satker = $this->makeUser('satker', 'satker_prio', 'satker.prio@test.local', $this->unitA);

        $this->actingAs($satker)
            ->get('/tiket/buat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Create', shouldExist: false)
                ->has('positions', 5)
                ->where('positions.0.value', 'Dirjen Kuathan')
                ->where('positions.0.label', 'Dirjen Kuathan (Eselon I.a)')
                ->where('positions.0.priority', 'Kritis')
                ->where('positions.2.value', 'Kabag / Kasubdit')
                ->where('positions.2.priority', 'Tinggi')
                ->where('positions.4.value', 'Jabatan Fungsional / Staf')
                ->where('positions.4.priority', 'Rendah')
            );

        $expectedMap = [
            'Dirjen Kuathan' => 'Kritis',
            'Sesditjen / Direktur' => 'Kritis',
            'Kabag / Kasubdit' => 'Tinggi',
            'Kasubbag / Kasi' => 'Sedang',
            'Jabatan Fungsional / Staf' => 'Rendah',
        ];

        foreach ($expectedMap as $position => $expectedPriority) {
            $this->actingAs($satker)->post('/tiket', [
                'title' => "Tiket {$position}",
                'device_name' => 'Laptop Dinas',
                'reporter_name' => "Personel {$position}",
                'requester_position' => $position,
                'room_name' => "Ruang {$position} Lt 2",
                'damage_type_id' => $this->damageType->id,
                'service_type_id' => $this->serviceType->id,
                'priority' => 'Kritis', // Client tamper attempt must be ignored
                'description' => 'Perangkat tidak menyala.',
            ])->assertRedirect();

            $ticket = Ticket::where('title', "Tiket {$position}")->firstOrFail();
            $this->assertSame($expectedPriority, $ticket->priority);
            $this->assertSame($position, $ticket->requester_position);
            $this->assertSame("Ruang {$position} Lt 2", $ticket->room_name);
            $this->assertFalse($ticket->priority_overridden);
        }

        // Legacy / non-structural position values must be rejected
        $this->actingAs($satker)->post('/tiket', [
            'title' => 'Tiket Jabatan Lama',
            'device_name' => 'Laptop Dinas',
            'reporter_name' => 'Personel Lama',
            'requester_position' => 'Staff',
            'room_name' => 'Ruang Staf Lt 1',
            'damage_type_id' => $this->damageType->id,
            'service_type_id' => $this->serviceType->id,
            'description' => 'Perangkat bermasalah.',
        ])->assertSessionHasErrors('requester_position');

        $staffTicket = Ticket::where('title', 'Tiket Jabatan Fungsional / Staf')->firstOrFail();

        // Satker cannot override priority
        $this->actingAs($satker)
            ->post("/tiket/{$staffTicket->id}/prioritas", [
                'priority' => 'Kritis',
                'note' => 'Coba ubah sendiri',
            ])
            ->assertForbidden();

        // Admin CAN override priority for emergencies
        $this->actingAs($admin)
            ->post("/tiket/{$staffTicket->id}/prioritas", [
                'priority' => 'Kritis',
                'note' => 'Dipakai untuk paparan pimpinan sore ini.',
            ])
            ->assertRedirect();

        $staffTicket->refresh();
        $this->assertSame('Kritis', $staffTicket->priority);
        $this->assertTrue($staffTicket->priority_overridden);
        $this->assertSame('Dipakai untuk paparan pimpinan sore ini.', $staffTicket->priority_override_note);
    }

    public function test_satker_isolation_and_independent_closing_despite_pending_warehouse_verification(): void
    {
        $admin = $this->makeUser('admin', 'admin_iso', 'admin.iso@test.local', $this->unitA);
        $satkerA = $this->makeUser('satker', 'satker_a', 'a@test.local', $this->unitA);
        $satkerB = $this->makeUser('satker', 'satker_b', 'b@test.local', $this->unitB);
        $techUser = $this->makeUser('teknisi', 'tech_iso', 'tech.iso@test.local', $this->unitA);
        $tech = Technician::create(['name' => 'Teknisi Iso', 'type' => 'internal', 'user_id' => $techUser->id, 'is_active' => true]);

        $ticketA = Ticket::create([
            'code' => 'SRV/2026/00010',
            'title' => 'PC Ruang Staf Dit Fasjas',
            'device_name' => 'PC Dell OptiPlex',
            'reporter_name' => 'Serma Andi',
            'requester_position' => 'Jabatan Fungsional / Staf',
            'room_name' => 'Ruang Staf Lt 1',
            'damage_type_id' => $this->damageType->id,
            'service_type_id' => $this->serviceType->id,
            'priority' => 'Rendah',
            'description' => 'Mati total',
            'requester_id' => $satkerA->id,
            'unit_id' => $this->unitA->id,
            'status_id' => $this->statuses['diajukan']->id,
            'sla_due_at' => now()->addHours(168),
        ]);

        // Satker B cannot view or transition Satker A's ticket
        $this->actingAs($satkerB)->get("/tiket/{$ticketA->id}")->assertForbidden();
        $this->actingAs($satkerB)->post("/tiket/{$ticketA->id}/transition", [
            'action' => 'batalkan',
            'note' => 'Ilegal',
        ])->assertForbidden();

        // 5-stage workflow: Diajukan -> Ditugaskan -> Dikerjakan -> Serah Terima -> Selesai
        $this->actingAs($admin)->post("/tiket/{$ticketA->id}/transition", [
            'action' => 'tugaskan',
            'technician_id' => $tech->id,
        ])->assertRedirect();
        $this->assertSame('ditugaskan', $ticketA->fresh()->status->slug);

        $this->actingAs($techUser)->post("/tiket/{$ticketA->id}/transition", [
            'action' => 'mulai_perbaikan',
        ])->assertRedirect();
        $this->assertSame('dalam_perbaikan', $ticketA->fresh()->status->slug);

        // Technician requests a pending RAM disbursement for this ticket
        $this->actingAs($techUser)->post('/gudang/pengeluaran', [
            'source_type' => 'tiket',
            'ticket_id' => $ticketA->id,
            'category' => 'RAM',
            'part_name' => 'DDR4 8GB Kingston',
            'quantity' => 1,
            'old_part_status' => 'belum_dikembalikan',
            'note' => 'Ganti RAM rusak',
        ])->assertRedirect();

        $this->assertDatabaseHas('warehouse_disbursements', [
            'ticket_id' => $ticketA->id,
            'verification_status' => 'menunggu',
        ]);

        // Move to serah_terima
        $this->actingAs($techUser)->post("/tiket/{$ticketA->id}/transition", [
            'action' => 'serah_terima',
        ])->assertRedirect();
        $this->assertSame('serah_terima', $ticketA->fresh()->status->slug);

        // Satker A can close ticket to selesai WITHOUT waiting for warehouse verification
        $this->actingAs($satkerA)->post("/tiket/{$ticketA->id}/transition", [
            'action' => 'selesai',
            'customer_rating' => 5,
            'note' => 'Sudah menyala normal.',
        ])->assertRedirect();

        $ticketA->refresh();
        $this->assertSame('selesai', $ticketA->status->slug);
        $this->assertNotNull($ticketA->completed_at);

        // Warehouse disbursement remains independently pending for Admin verification
        $this->assertDatabaseHas('warehouse_disbursements', [
            'ticket_id' => $ticketA->id,
            'verification_status' => 'menunggu',
        ]);
    }

    public function test_warehouse_non_ticket_request_admin_verification_old_part_update_and_report_filtering(): void
    {
        $admin = $this->makeUser('admin', 'admin_wh', 'admin.wh@test.local', $this->unitA);
        $techUser = $this->makeUser('teknisi', 'tech_wh', 'tech.wh@test.local', $this->unitA);
        $satker = $this->makeUser('satker', 'satker_wh', 'satker.wh@test.local', $this->unitA);

        // Satker cannot access warehouse module or reports
        $this->actingAs($satker)->get('/gudang/pengeluaran')->assertForbidden();
        $this->actingAs($satker)->get('/laporan/gudang')->assertForbidden();
        $this->actingAs($techUser)->get('/laporan/gudang')->assertForbidden();

        // Teknisi submits a non-ticket outgoing SSD request
        $this->actingAs($techUser)->post('/gudang/pengeluaran', [
            'source_type' => 'non_tiket',
            'unit_id' => $this->unitB->id,
            'room_name' => 'Ruang Rapat Dit SDM Lt 3',
            'category' => 'SSD',
            'part_name' => 'SSD NVMe 512GB Samsung',
            'quantity' => 2,
            'old_part_status' => 'belum_dikembalikan',
            'note' => 'Upgrade mendadak PC presentasi.',
        ])->assertRedirect();

        $pending = WarehouseDisbursement::firstOrFail();
        $this->assertNull($pending->ticket_id);
        $this->assertSame('menunggu', $pending->verification_status);
        $this->assertSame('belum_dikembalikan', $pending->old_part_status);

        // Pending item MUST NOT appear in official Warehouse Report
        $this->actingAs($admin)
            ->get('/laporan/gudang')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index', shouldExist: false)
                ->has('rows', 0)
            );

        // Teknisi cannot verify own request
        $this->actingAs($techUser)
            ->post("/gudang/pengeluaran/{$pending->id}/verifikasi", ['decision' => 'disetujui'])
            ->assertForbidden();

        // Admin approves the disbursement
        $this->actingAs($admin)
            ->post("/gudang/pengeluaran/{$pending->id}/verifikasi", [
                'decision' => 'disetujui',
                'old_part_status' => 'belum_dikembalikan',
                'verification_note' => 'Cocok dengan pengeluaran gudang.',
            ])
            ->assertRedirect();

        $pending->refresh();
        $this->assertSame('disetujui', $pending->verification_status);
        $this->assertSame($admin->id, $pending->verified_by);

        // Approved item NOW appears in official Warehouse Report
        $this->actingAs($admin)
            ->get('/laporan/gudang')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index', shouldExist: false)
                ->has('rows', 1)
                ->where('rows.0.code', $pending->code)
                ->where('rows.0.category', 'SSD')
                ->where('rows.0.quantity', 2)
                ->where('rows.0.source', 'Non-Tiket')
            );

        // Admin updates old part status to dikembalikan once returned
        $this->actingAs($admin)
            ->patch("/gudang/pengeluaran/{$pending->id}/barang-bekas", [
                'old_part_status' => 'dikembalikan',
            ])
            ->assertRedirect();

        $this->assertSame('dikembalikan', $pending->fresh()->old_part_status);

        // Removed legacy routes return 404
        $this->actingAs($admin)->get('/master/lokasi')->assertNotFound();
        $this->actingAs($admin)->get('/approval')->assertNotFound();
        $this->actingAs($admin)->get('/laporan/biaya')->assertNotFound();
    }

    public function test_database_seeder_runs_cleanly_with_three_roles_and_warehouse_data(): void
    {
        DB::enableQueryLog();
        $this->seed(DatabaseSeeder::class);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(40, $queryCount);

        $subbagLahta = Unit::where('kode', 'SUBBAG_LAHTA')->firstOrFail();
        $ditFasjas = Unit::where('kode', 'DIT_FASJAS')->firstOrFail();

        $this->assertSame('DITJEN_KUATHAN/SET_DITJEN/BAG_INFARSIP/SUBBAG_LAHTA', $subbagLahta->path);
        $this->assertSame('DITJEN_KUATHAN/DIT_FASJAS', $ditFasjas->path);

        $this->assertDatabaseHas('users', [
            'username' => 'admin',
            'role' => 'admin',
            'unit_id' => $subbagLahta->id,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'teknisi',
            'role' => 'teknisi',
            'unit_id' => $subbagLahta->id,
        ]);
        $this->assertDatabaseHas('users', ['username' => 'dit_fasjas', 'role' => 'satker']);

        // Permenhan No. 30 Tahun 2025 Pasal 578 & 581 structure check
        foreach ([
            'DITJEN_KUATHAN',
            'SET_DITJEN',
            'BAG_PROGLAP',
            'SUBBAG_PROGAR',
            'SUBBAG_BENDAHARA',
            'SUBBAG_EVALAP',
            'BAG_INFARSIP',
            'SUBBAG_LAHTA',
            'SUBBAG_DOKTAKA',
            'SUBBAG_RBTL',
            'BAG_UMUM',
            'SUBBAG_KEPEG',
            'SUBBAG_TURT',
            'DIT_SDM',
            'SUBDIT_RANTAM',
            'SUBDIT_BANGDIK',
            'SUBDIT_WATPERS',
            'SUBDIT_SAHLUR',
            'SUBBAG_TU_SDM',
            'DIT_MAT',
            'SUBDIT_RENBUT',
            'SUBDIT_BANGMAT',
            'SUBDIT_INVENTORI',
            'SUBDIT_IZIN_HIBAH',
            'SUBBAG_TU_MAT',
            'DIT_FASJAS',
            'SUBDIT_FASPANG',
            'SUBDIT_LGA',
            'SUBDIT_BBP',
            'SUBDIT_IKE',
            'SUBDIT_TB',
            'SUBBAG_TU_FASJAS',
            'DIT_KES',
            'SUBDIT_KUATKES',
            'SUBDIT_NAKES',
            'SUBDIT_MATFASKES',
            'SUBDIT_DUKKES',
            'SUBBAG_TU_KES',
        ] as $unitKode) {
            $this->assertDatabaseHas('units', ['kode' => $unitKode, 'is_active' => true]);
        }

        $expectedPreferences = 7 * count(config('service_hardware.notification_events'));

        $this->assertSame(38, Unit::count());
        $this->assertSame(8, TicketStatus::count());
        $this->assertSame(7, User::count());
        $this->assertSame($expectedPreferences, NotificationPreference::count());
        $this->assertGreaterThanOrEqual(2, Ticket::count());
        $this->assertGreaterThanOrEqual(2, WarehouseDisbursement::count());

        // Verify updated role labels and seeded password exposed via Inertia shared auth props
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $admin->password));

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.role_label', 'Admin Bag Infarsip / Lahta')
                ->where('auth.user.unit_name', 'Subbagian Pengolahan Data dan Informasi')
            );

        // Re-seeding stays idempotent
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(38, Unit::count());
        $this->assertSame(7, User::count());
        $this->assertSame($expectedPreferences, NotificationPreference::count());
    }
}
