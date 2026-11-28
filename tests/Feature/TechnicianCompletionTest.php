<?php

namespace Tests\Feature;

use App\Models\DamageType;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketStatus;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarehouseDisbursement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TechnicianCompletionTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private DamageType $damageType;

    private ServiceType $serviceType;

    /** @var array<string, TicketStatus> */
    private array $statuses = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = Unit::create([
            'kode' => 'DIT_FASJAS',
            'name' => 'Direktorat Fasilitas dan Jasa',
            'short_name' => 'Dit Fasjas',
            'level' => 'direktorat',
            'is_satker' => true,
            'is_active' => true,
        ]);

        $this->damageType = DamageType::create([
            'kode' => 'HW_MEMORI',
            'name' => 'Kerusakan Memori (RAM)',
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

    private function createUser(string $role, string $email, ?string $username = null): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'username' => $username ?? strstr($email, '@', true),
            'nrp_nip' => (string) random_int(1000000000, 9999999999),
            'email' => $email,
            'password' => Hash::make('password123'),
            'unit_id' => $this->unit->id,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createTicketForTechnician(User $requester, Technician $technician, string $statusSlug): Ticket
    {
        $ticket = Ticket::create([
            'code' => Ticket::generateNextCode(),
            'title' => 'PC Ruang Kabag Gagal Booting',
            'device_name' => 'PC HP ProOne 440',
            'reporter_name' => 'Letkol Budi Santoso',
            'requester_position' => 'Kabag / Kasubdit',
            'room_name' => 'Ruang Kabag Lantai 2',
            'damage_type_id' => $this->damageType->id,
            'service_type_id' => $this->serviceType->id,
            'priority' => 'Tinggi',
            'description' => 'Perangkat tidak tampil ke BIOS, indikasi RAM dan SSD bermasalah.',
            'requester_id' => $requester->id,
            'unit_id' => $this->unit->id,
            'status_id' => $this->statuses[$statusSlug]->id,
            'primary_technician_id' => $technician->id,
            'sla_due_at' => now()->addHours(24),
        ]);

        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'role_label' => 'Teknisi Utama',
            'status' => $statusSlug === 'ditugaskan' ? 'ditugaskan' : 'dikerjakan',
            'target_at' => $ticket->sla_due_at,
            'assigned_by' => $requester->id,
        ]);

        return $ticket;
    }

    private function fakePngFile(string $name): UploadedFile
    {
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($name, (string) $pngBytes);
    }

    public function test_guest_cannot_access_technician_workspace(): void
    {
        $this->get('/teknisi')->assertRedirect('/login');
    }

    public function test_satker_role_is_forbidden_from_technician_workspace(): void
    {
        $satker = $this->createUser('satker', 'satker@test.local', 'satker_fasjas');

        $this->actingAs($satker)->get('/teknisi')->assertForbidden();
    }

    public function test_technician_cannot_access_or_complete_unassigned_ticket(): void
    {
        Storage::fake('public');

        $requester = $this->createUser('satker', 'req@test.local', 'req_satker');
        $techUserA = $this->createUser('teknisi', 'tech.a@test.local', 'tech_a');
        $techUserB = $this->createUser('teknisi', 'tech.b@test.local', 'tech_b');

        $techA = Technician::create(['name' => 'Teknisi A', 'type' => 'internal', 'user_id' => $techUserA->id, 'is_active' => true]);
        Technician::create(['name' => 'Teknisi B', 'type' => 'internal', 'user_id' => $techUserB->id, 'is_active' => true]);

        $ticket = $this->createTicketForTechnician($requester, $techA, 'dalam_perbaikan');

        $this->actingAs($techUserB)
            ->get("/teknisi/tiket/{$ticket->id}/selesai")
            ->assertForbidden();

        $this->actingAs($techUserB)
            ->post("/teknisi/tiket/{$ticket->id}/selesai", [
                'photos' => [$this->fakePngFile('bukti.png')],
            ])
            ->assertForbidden();
    }

    public function test_assigned_technician_can_start_work_from_workspace(): void
    {
        $requester = $this->createUser('satker', 'req2@test.local', 'req_satker2');
        $techUser = $this->createUser('teknisi', 'tech2@test.local', 'tech2');
        $tech = Technician::create(['name' => 'Teknisi 2', 'type' => 'internal', 'user_id' => $techUser->id, 'is_active' => true]);

        $ticket = $this->createTicketForTechnician($requester, $tech, 'ditugaskan');

        $this->actingAs($techUser)
            ->post("/teknisi/tiket/{$ticket->id}/mulai")
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('dalam_perbaikan', $ticket->status->slug);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $tech->id,
            'status' => 'dikerjakan',
        ]);
    }

    public function test_completion_requires_at_least_one_proof_photo(): void
    {
        $requester = $this->createUser('satker', 'req3@test.local', 'req_satker3');
        $techUser = $this->createUser('teknisi', 'tech3@test.local', 'tech3');
        $tech = Technician::create(['name' => 'Teknisi 3', 'type' => 'internal', 'user_id' => $techUser->id, 'is_active' => true]);

        $ticket = $this->createTicketForTechnician($requester, $tech, 'dalam_perbaikan');

        $this->actingAs($techUser)
            ->post("/teknisi/tiket/{$ticket->id}/selesai", [
                'photos' => [],
                'parts' => [
                    [
                        'category' => 'RAM',
                        'part_name' => 'DDR4 8GB Kingston',
                        'quantity' => 1,
                        'old_part_status' => 'dikembalikan',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'photos' => 'Minimal 1 foto bukti hasil servis wajib diunggah sebelum menandai selesai.',
            ]);
    }

    public function test_completion_rejects_non_image_photo_and_invalid_parts(): void
    {
        Storage::fake('public');

        $requester = $this->createUser('satker', 'req4@test.local', 'req_satker4');
        $techUser = $this->createUser('teknisi', 'tech4@test.local', 'tech4');
        $tech = Technician::create(['name' => 'Teknisi 4', 'type' => 'internal', 'user_id' => $techUser->id, 'is_active' => true]);

        $ticket = $this->createTicketForTechnician($requester, $tech, 'dalam_perbaikan');

        $this->actingAs($techUser)
            ->post("/teknisi/tiket/{$ticket->id}/selesai", [
                'photos' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
                'parts' => [
                    [
                        'category' => 'KategoriPalsu',
                        'part_name' => '',
                        'quantity' => 0,
                        'old_part_status' => 'tidak_valid',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'photos.0',
                'parts.0.category',
                'parts.0.part_name',
                'parts.0.quantity',
                'parts.0.old_part_status',
            ]);
    }

    public function test_technician_submits_proof_photos_and_pending_warehouse_disbursements(): void
    {
        Storage::fake('public');

        $requester = $this->createUser('satker', 'req5@test.local', 'req_satker5');
        $admin = $this->createUser('admin', 'admin5@test.local', 'admin5');
        $techUser = $this->createUser('teknisi', 'tech5@test.local', 'tech5');
        $tech = Technician::create(['name' => 'Teknisi 5', 'type' => 'internal', 'user_id' => $techUser->id, 'is_active' => true]);

        $ticket = $this->createTicketForTechnician($requester, $tech, 'dalam_perbaikan');

        $photo1 = $this->fakePngFile('hasil-perbaikan.png');
        $photo2 = $this->fakePngFile('komponen-terpasang.png');

        $response = $this->actingAs($techUser)->post("/teknisi/tiket/{$ticket->id}/selesai", [
            'photos' => [$photo1, $photo2],
            'parts' => [
                [
                    'category' => 'RAM',
                    'part_name' => 'DDR4 8GB 3200MHz Kingston',
                    'quantity' => 2,
                    'old_part_status' => 'dikembalikan',
                ],
                [
                    'category' => 'SSD',
                    'part_name' => 'NVMe M.2 512GB Samsung',
                    'quantity' => 1,
                    'old_part_status' => 'belum_dikembalikan',
                ],
                [
                    'category' => 'Prosesor',
                    'part_name' => 'Intel Core i5-12400',
                    'quantity' => 1,
                    'old_part_status' => 'tidak_ada',
                ],
            ],
            'note' => 'Penggantian RAM, SSD, dan prosesor selesai dan normal.',
        ]);

        $response->assertRedirect('/teknisi');
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('serah_terima', $ticket->status->slug);

        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $tech->id,
            'status' => 'selesai',
        ]);

        $attachments = TicketAttachment::where('ticket_id', $ticket->id)
            ->where('category', 'completion_proof')
            ->get();
        $this->assertCount(2, $attachments);
        foreach ($attachments as $attachment) {
            Storage::disk('public')->assertExists($attachment->file_path);
        }

        $this->assertSame(3, WarehouseDisbursement::where('ticket_id', $ticket->id)->count());
        $this->assertDatabaseHas('warehouse_disbursements', [
            'ticket_id' => $ticket->id,
            'unit_id' => $this->unit->id,
            'room_name' => 'Ruang Kabag Lantai 2',
            'category' => 'RAM',
            'part_name' => 'DDR4 8GB 3200MHz Kingston',
            'quantity' => 2,
            'old_part_status' => 'dikembalikan',
            'requested_by' => $techUser->id,
            'verification_status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('warehouse_disbursements', [
            'ticket_id' => $ticket->id,
            'category' => 'SSD',
            'part_name' => 'NVMe M.2 512GB Samsung',
            'old_part_status' => 'belum_dikembalikan',
            'verification_status' => 'menunggu',
        ]);

        // Notifications sent to Satker & Admin
        $this->assertDatabaseHas('app_notifications', ['user_id' => $requester->id]);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id]);

        // Ticket Detail page exposes linked warehouse disbursements and proof photos
        $this->actingAs($admin)
            ->get("/tiket/{$ticket->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Show', shouldExist: false)
                ->has('ticket.disbursements', 3)
                ->where('ticket.disbursements.0.category', 'RAM')
                ->where('ticket.disbursements.0.verification_status', 'menunggu')
                ->has('ticket.attachments', 2)
                ->where('ticket.attachments.0.category', 'completion_proof')
            );
    }

    public function test_technician_can_submit_completion_without_warehouse_parts_and_admin_auto_approves(): void
    {
        Storage::fake('public');

        $requester = $this->createUser('satker', 'req6@test.local', 'req_satker6');
        $admin = $this->createUser('admin', 'admin6@test.local', 'admin6');
        $techUser = $this->createUser('teknisi', 'tech6@test.local', 'tech6');
        $tech = Technician::create(['name' => 'Teknisi 6', 'type' => 'internal', 'user_id' => $techUser->id, 'is_active' => true]);

        $ticketClean = $this->createTicketForTechnician($requester, $tech, 'dalam_perbaikan');

        $this->actingAs($techUser)
            ->post("/teknisi/tiket/{$ticketClean->id}/selesai", [
                'photos' => [$this->fakePngFile('bersih.png')],
                'note' => 'Pembersihan kipas dan reset BIOS tanpa ganti komponen.',
            ])
            ->assertRedirect('/teknisi');

        $ticketClean->refresh();
        $this->assertSame('serah_terima', $ticketClean->status->slug);
        $this->assertSame(0, WarehouseDisbursement::where('ticket_id', $ticketClean->id)->count());

        // Admin submitting completion directly auto-approves warehouse disbursement
        $ticketAdmin = $this->createTicketForTechnician($requester, $tech, 'dalam_perbaikan');
        $this->actingAs($admin)
            ->post("/teknisi/tiket/{$ticketAdmin->id}/selesai", [
                'photos' => [$this->fakePngFile('admin-bukti.png')],
                'parts' => [
                    [
                        'category' => 'SSD',
                        'part_name' => 'SSD SATA 256GB WD',
                        'quantity' => 1,
                        'old_part_status' => 'dikembalikan',
                    ],
                ],
            ])
            ->assertRedirect('/teknisi');

        $this->assertDatabaseHas('warehouse_disbursements', [
            'ticket_id' => $ticketAdmin->id,
            'category' => 'SSD',
            'verification_status' => 'disetujui',
            'verified_by' => $admin->id,
        ]);
    }
}
