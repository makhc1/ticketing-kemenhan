<?php

namespace App\Http\Controllers;

use App\Models\DamageType;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketLog;
use App\Models\TicketStatus;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarehouseDisbursement;
use App\Services\NotificationDispatcher;
use App\Services\SlaMetricsService;
use App\Support\RoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request, SlaMetricsService $slaService): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $priority = (string) $request->query('prioritas', 'semua');
        $kategori = (string) $request->query('kategori', 'semua');
        $statusTab = (string) $request->query('status', 'semua');

        $baseQuery = Ticket::query()
            ->with([
                'status',
                'requester',
                'unit',
                'damageType',
                'serviceType',
                'primaryTechnician',
                'logs' => fn ($q) => $q->latest()->limit(3),
            ])
            ->when($user->isSatker(), fn ($q) => $q->where('unit_id', $user->unit_id));

        $allScoped = (clone $baseQuery)->get();

        $tabCounts = [
            'semua' => $allScoped->count(),
            'dibuat' => $allScoped->filter(fn (Ticket $t) => $t->status?->slug === 'diajukan')->count(),
            'proses' => $allScoped->filter(fn (Ticket $t) => in_array($t->status?->slug, ['ditugaskan', 'dalam_perbaikan', 'serah_terima'], true))->count(),
            'menunggu' => $allScoped->filter(fn (Ticket $t) => $t->status?->slug === 'menunggu_sparepart')->count(),
            'selesai' => $allScoped->filter(fn (Ticket $t) => $t->status?->slug === 'selesai')->count(),
            'terlambat' => $allScoped->filter(fn (Ticket $t) => $slaService->evaluateTicket($t) === 'Terlambat')->count(),
        ];

        $completedTickets = $allScoped->filter(fn (Ticket $t) => $t->status?->slug === 'selesai' && $t->completed_at);
        $avgResolutionHours = $completedTickets->count() > 0
            ? round($completedTickets->avg(fn (Ticket $t) => max(0, $t->created_at->diffInMinutes($t->completed_at)) / 60), 1)
            : null;

        $ratedTickets = $allScoped->filter(fn (Ticket $t) => $t->customer_rating !== null);
        $avgRating = $ratedTickets->count() > 0 ? round($ratedTickets->avg('customer_rating'), 1) : null;

        $filteredQuery = (clone $baseQuery)
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%")
                    ->orWhere('damage_text', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when($priority !== '' && $priority !== 'semua', fn ($q) => $q->where('priority', $priority))
            ->when($kategori !== '' && $kategori !== 'semua', fn ($q) => $q->where('damage_type_id', $kategori))
            ->when($statusTab === 'dibuat', fn ($q) => $q->whereHas('status', fn ($s) => $s->where('slug', 'diajukan')))
            ->when($statusTab === 'proses', fn ($q) => $q->whereHas('status', fn ($s) => $s->whereIn('slug', ['ditugaskan', 'dalam_perbaikan', 'serah_terima'])))
            ->when($statusTab === 'menunggu', fn ($q) => $q->whereHas('status', fn ($s) => $s->where('slug', 'menunggu_sparepart')))
            ->when($statusTab === 'selesai', fn ($q) => $q->whereHas('status', fn ($s) => $s->where('slug', 'selesai')))
            ->when($statusTab === 'terlambat', fn ($q) => $q->whereNotNull('sla_due_at')->where('sla_due_at', '<', now())->whereNull('completed_at'));

        $tickets = $filteredQuery
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Ticket $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'title' => $t->title,
                'device_name' => $t->device_name,
                'reporter_name' => $t->display_reporter,
                'requester_position' => $t->requester_position ?? '-',
                'room_name' => $t->display_room,
                'category_display' => $t->category_display,
                'priority' => $t->priority,
                'priority_overridden' => (bool) $t->priority_overridden,
                'description' => $t->description,
                'status_name' => $t->status?->name ?? '-',
                'status_slug' => $t->status?->slug ?? '',
                'status_color' => $t->status?->color_token ?? 'slate',
                'requester_name' => $t->display_reporter,
                'unit_name' => $t->unit?->name ?? '-',
                'technician_name' => $t->primaryTechnician?->name ?? 'Belum ditugaskan',
                'created_at_wib' => $t->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'sla_due_wib' => $t->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'sla_remaining_human' => $t->sla_due_at ? $t->sla_due_at->locale('id')->diffForHumans() : '-',
                'sla_state' => $slaService->evaluateTicket($t),
                'recent_logs' => $t->logs->map(fn (TicketLog $log) => [
                    'id' => $log->id,
                    'note' => $log->note ?? 'Perubahan status tiket.',
                    'created_wib' => $log->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                ])->values(),
            ]);

        return Inertia::render('Tickets/Index', [
            'kpis' => [
                'total' => $tabCounts['semua'],
                'completed' => $tabCounts['selesai'],
                'in_progress' => $tabCounts['proses'],
                'overdue' => $tabCounts['terlambat'],
                'avg_resolution_hours' => $avgResolutionHours,
                'avg_rating' => $avgRating,
            ],
            'tabCounts' => $tabCounts,
            'filters' => [
                'search' => $search,
                'prioritas' => $priority,
                'kategori' => $kategori,
                'status' => $statusTab,
            ],
            'damageTypes' => DamageType::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'tickets' => $tickets,
            'canCreate' => RoleAccess::permissionsFor($user->role)['create_ticket'],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $slaHours = config('service_hardware.sla_hours', []);
        $positionEselons = config('service_hardware.position_eselons', []);
        $positions = collect(config('service_hardware.positions', []))
            ->map(function (string $priority, string $position) use ($slaHours, $positionEselons): array {
                $eselon = $positionEselons[$position] ?? null;

                return [
                    'value' => $position,
                    'label' => $eselon ? "{$position} ({$eselon})" : $position,
                    'eselon' => $eselon,
                    'priority' => $priority,
                    'sla_hours' => (int) ($slaHours[$priority] ?? 168),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Tickets/Create', [
            'damageTypes' => DamageType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'category']),
            'serviceTypes' => ServiceType::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'positions' => $positions,
            'isAdmin' => $user->isAdmin(),
            'units' => $user->isAdmin()
                ? Unit::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
                : [],
        ]);
    }

    public function store(Request $request, NotificationDispatcher $notifier): RedirectResponse
    {
        $user = $request->user();
        $allowedPositions = array_keys(config('service_hardware.positions', []));

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:255'],
            'reporter_name' => ['required', 'string', 'max:120'],
            'requester_position' => ['required', 'string', Rule::in($allowedPositions)],
            'room_name' => ['required', 'string', 'max:150'],
            'damage_type_id' => ['required', 'exists:damage_types,id'],
            'damage_text' => ['nullable', 'string', 'max:255'],
            'service_type_id' => ['required', 'exists:service_types,id'],
            'description' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];

        if ($user->isAdmin()) {
            $rules['unit_id'] = ['required', 'exists:units,id'];
        }

        $data = $request->validate($rules, [
            'title.required' => 'Judul laporan wajib diisi.',
            'device_name.required' => 'Nama barang atau perangkat yang rusak wajib diisi.',
            'reporter_name.required' => 'Nama pelapor / pemilik perangkat wajib diisi.',
            'requester_position.required' => 'Jabatan pemilik perangkat wajib dipilih.',
            'requester_position.in' => 'Jabatan yang dipilih tidak valid.',
            'room_name.required' => 'Nama atau nomor ruangan wajib diisi.',
            'unit_id.required' => 'Satker / Unit wajib dipilih.',
            'damage_type_id.required' => 'Kategori kerusakan wajib dipilih.',
            'service_type_id.required' => 'Jenis service wajib dipilih.',
            'description.required' => 'Deskripsi kerusakan wajib diisi.',
            'attachments.*.mimes' => 'Lampiran harus berformat jpg, jpeg, png, atau pdf.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 2 MB.',
        ]);

        // Prioritas otomatis terkunci dari Jabatan di sisi server
        $priority = Ticket::priorityForPosition($data['requester_position']);
        $slaHours = (int) config('service_hardware.sla_hours.'.$priority, 168);
        $unitId = $user->isAdmin() ? (int) $data['unit_id'] : $user->unit_id;
        $initialStatus = TicketStatus::where('slug', 'diajukan')->firstOrFail();

        $ticket = DB::transaction(function () use ($data, $request, $user, $unitId, $initialStatus, $priority, $slaHours) {
            $ticket = Ticket::create([
                'code' => Ticket::generateNextCode(),
                'title' => trim($data['title']),
                'device_name' => trim($data['device_name']),
                'reporter_name' => trim($data['reporter_name']),
                'requester_position' => $data['requester_position'],
                'room_name' => trim($data['room_name']),
                'damage_type_id' => $data['damage_type_id'],
                'damage_text' => isset($data['damage_text']) ? trim((string) $data['damage_text']) : null,
                'service_type_id' => $data['service_type_id'],
                'priority' => $priority,
                'priority_overridden' => false,
                'description' => trim($data['description']),
                'requester_id' => $user->id,
                'unit_id' => $unitId,
                'status_id' => $initialStatus->id,
                'sla_due_at' => now()->addHours($slaHours),
            ]);

            $log = TicketLog::create([
                'ticket_id' => $ticket->id,
                'from_status_id' => null,
                'to_status_id' => $initialStatus->id,
                'actor_id' => $user->id,
                'note' => "Tiket diajukan atas nama {$ticket->reporter_name} ({$ticket->requester_position}) - {$ticket->room_name}. Prioritas otomatis: {$priority}.",
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $path = $file->store('ticket-attachments', 'public');
                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'ticket_log_id' => $log->id,
                    'category' => 'general',
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => (string) $file->getMimeType(),
                    'file_size' => (int) $file->getSize(),
                    'uploaded_by' => $user->id,
                ]);
            }

            return $ticket;
        });

        $admins = User::where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->get();

        $notifier->send(
            $admins,
            'ticket_status_changed',
            "Tiket Baru {$ticket->code} ({$ticket->priority})",
            "{$ticket->reporter_name} ({$ticket->requester_position}, {$ticket->room_name}) mengajukan servis {$ticket->device_name}: {$ticket->title}",
            "/tiket/{$ticket->id}"
        );

        return redirect("/tiket/{$ticket->id}")->with('success', "Tiket {$ticket->code} berhasil diajukan dengan prioritas {$priority}.");
    }

    public function show(Request $request, Ticket $ticket, SlaMetricsService $slaService): Response
    {
        $user = $request->user();
        $this->ensureCanViewTicket($user, $ticket);

        $ticket->load([
            'status',
            'requester',
            'unit',
            'damageType',
            'serviceType',
            'primaryTechnician',
            'logs.actor',
            'logs.toStatus',
            'attachments.uploader',
            'assignments.technician',
            'warehouseDisbursements.requester',
            'warehouseDisbursements.verifier',
        ]);

        $steps = TicketStatus::whereNotNull('step_order')
            ->orderBy('step_order')
            ->get(['id', 'slug', 'name', 'step_order']);

        $availableActions = $this->availableActionsFor($ticket, $user);
        $canSubmitCompletion = $this->canSubmitTechnicianCompletion($ticket, $user);

        return Inertia::render('Tickets/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'title' => $ticket->title,
                'device_name' => $ticket->device_name,
                'reporter_name' => $ticket->display_reporter,
                'requester_position' => $ticket->requester_position ?? '-',
                'room_name' => $ticket->display_room,
                'category_display' => $ticket->category_display,
                'service_type_name' => $ticket->serviceType?->name ?? '-',
                'priority' => $ticket->priority,
                'priority_overridden' => (bool) $ticket->priority_overridden,
                'priority_override_note' => $ticket->priority_override_note,
                'description' => $ticket->description,
                'requester_account_name' => $ticket->requester?->name ?? '-',
                'unit_name' => $ticket->unit?->name ?? '-',
                'technician_name' => $ticket->primaryTechnician?->name ?? 'Belum ditugaskan',
                'status' => [
                    'slug' => $ticket->status?->slug,
                    'name' => $ticket->status?->name,
                    'step_order' => $ticket->status?->step_order,
                    'color_token' => $ticket->status?->color_token ?? 'slate',
                    'is_terminal' => (bool) $ticket->status?->is_terminal,
                    'pauses_sla' => (bool) $ticket->status?->pauses_sla,
                ],
                'sla_due_wib' => $ticket->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'sla_state' => $slaService->evaluateTicket($ticket),
                'sla_paused_minutes' => $ticket->sla_paused_minutes,
                'customer_rating' => $ticket->customer_rating,
                'customer_feedback' => $ticket->customer_feedback,
                'created_at_wib' => $ticket->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'attachments' => $ticket->attachments->map(fn (TicketAttachment $a) => [
                    'id' => $a->id,
                    'category' => $a->category ?? 'general',
                    'is_image' => $a->isImage(),
                    'original_name' => $a->original_name,
                    'mime_type' => $a->mime_type,
                    'file_size_kb' => round($a->file_size / 1024, 1),
                    'url' => '/storage/'.$a->file_path,
                    'uploader_name' => $a->uploader?->name ?? '-',
                    'uploaded_wib' => $a->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                ])->values(),
                'disbursements' => $ticket->warehouseDisbursements->map(fn (WarehouseDisbursement $d) => [
                    'id' => $d->id,
                    'code' => $d->code,
                    'category' => $d->category,
                    'part_name' => $d->part_name,
                    'quantity' => $d->quantity,
                    'old_part_status' => $d->old_part_status,
                    'old_part_status_label' => $d->old_part_status_label,
                    'verification_status' => $d->verification_status,
                    'verification_status_label' => $d->verification_status_label,
                    'verification_note' => $d->verification_note,
                    'requester_name' => $d->requester?->name ?? '-',
                    'verifier_name' => $d->verifier?->name ?? '-',
                    'recorded_wib' => $d->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                ])->values(),
                'assignments' => $ticket->assignments->map(fn (TicketAssignment $as) => [
                    'id' => $as->id,
                    'technician_name' => $as->technician?->name ?? '-',
                    'role_label' => $as->role_label,
                    'status' => $as->status,
                    'target_wib' => $as->target_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                ]),
                'logs' => $ticket->logs->map(fn (TicketLog $log) => [
                    'id' => $log->id,
                    'status_name' => $log->toStatus?->name ?? '-',
                    'actor_name' => $log->actor?->name ?? 'Sistem',
                    'created_wib' => $log->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                    'note' => $log->note,
                ]),
            ],
            'steps' => $steps,
            'availableActions' => $availableActions,
            'canSubmitCompletion' => $canSubmitCompletion,
            'canOverridePriority' => $user->isAdmin() && ! (bool) $ticket->status?->is_terminal,
            'canVerifyWarehouse' => $user->isAdmin(),
            'canRequestWarehouse' => ($user->isAdmin() || $this->isAssignedTechnician($ticket, $user)) && ! (bool) $ticket->status?->is_terminal,
            'priorities' => config('service_hardware.priorities', ['Kritis', 'Tinggi', 'Sedang', 'Rendah']),
            'technicians' => Technician::where('is_active', true)->orderBy('name')->get(['id', 'name', 'skills']),
        ]);
    }

    public function overridePriority(Request $request, Ticket $ticket, NotificationDispatcher $notifier): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat melakukan override prioritas.');
        }

        $ticket->load('status', 'requester', 'primaryTechnician.user');
        if ($ticket->status?->is_terminal) {
            return back()->with('error', 'Prioritas tidak dapat diubah pada tiket yang sudah selesai/ditutup.');
        }

        $validated = $request->validate([
            'priority' => ['required', 'string', Rule::in(config('service_hardware.priorities', []))],
            'note' => ['required', 'string', 'max:255'],
        ], [
            'priority.required' => 'Prioritas baru wajib dipilih.',
            'note.required' => 'Alasan override darurat wajib diisi.',
        ]);

        $oldPriority = $ticket->priority;
        $newPriority = $validated['priority'];
        $slaHours = (int) config('service_hardware.sla_hours.'.$newPriority, 168);

        DB::transaction(function () use ($ticket, $user, $oldPriority, $newPriority, $slaHours, $validated): void {
            $baseTime = $ticket->created_at ?? now();
            $ticket->priority = $newPriority;
            $ticket->priority_overridden = true;
            $ticket->priority_override_note = trim($validated['note']);
            $ticket->sla_due_at = $baseTime->copy()->addHours($slaHours)->addMinutes($ticket->sla_paused_minutes);
            $ticket->save();

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'from_status_id' => $ticket->status_id,
                'to_status_id' => $ticket->status_id,
                'actor_id' => $user->id,
                'note' => "Override prioritas darurat: {$oldPriority} → {$newPriority}. Alasan: ".trim($validated['note']),
            ]);
        });

        $recipients = collect([$ticket->requester, $ticket->primaryTechnician?->user])
            ->filter()
            ->unique('id')
            ->reject(fn (User $u) => $u->id === $user->id);

        $notifier->send(
            $recipients,
            'ticket_status_changed',
            "Prioritas {$ticket->code} Diubah ke {$newPriority}",
            "Admin mengubah prioritas tiket menjadi {$newPriority} ({$validated['note']}).",
            "/tiket/{$ticket->id}"
        );

        return back()->with('success', "Prioritas tiket {$ticket->code} berhasil diubah menjadi {$newPriority}.");
    }

    public function transition(Request $request, Ticket $ticket, NotificationDispatcher $notifier): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanViewTicket($user, $ticket);
        $ticket->load('status', 'requester', 'primaryTechnician.user', 'assignments');

        $allowedSlugs = collect($this->availableActionsFor($ticket, $user))->pluck('action')->all();

        $validated = $request->validate([
            'action' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:2000'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
            'role_label' => ['nullable', 'string', 'max:40'],
            'customer_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $action = $validated['action'];
        if (! in_array($action, $allowedSlugs, true)) {
            abort(403, 'Aksi transisi tidak diizinkan untuk status atau peran Anda saat ini.');
        }

        if (in_array($action, ['tolak', 'batalkan', 'tunggu_sparepart'], true) && trim((string) ($validated['note'] ?? '')) === '') {
            return back()->withErrors(['note' => 'Catatan wajib diisi untuk aksi ini.']);
        }

        $targetSlug = match ($action) {
            'tugaskan' => 'ditugaskan',
            'tolak' => 'ditolak',
            'batalkan' => 'dibatalkan',
            'mulai_perbaikan' => 'dalam_perbaikan',
            'tunggu_sparepart' => 'menunggu_sparepart',
            'serah_terima' => 'serah_terima',
            'selesai' => 'selesai',
            default => abort(422, 'Aksi tidak dikenal.'),
        };

        $fromStatus = $ticket->status;
        $toStatus = TicketStatus::where('slug', $targetSlug)->firstOrFail();

        DB::transaction(function () use ($ticket, $fromStatus, $toStatus, $action, $validated, $request, $user): void {
            if ($fromStatus?->pauses_sla && ! $toStatus->pauses_sla && $ticket->sla_paused_at) {
                $pausedMins = (int) $ticket->sla_paused_at->diffInMinutes(now());
                $ticket->sla_paused_minutes += $pausedMins;
                if ($ticket->sla_due_at) {
                    $ticket->sla_due_at = $ticket->sla_due_at->copy()->addMinutes($pausedMins);
                }
                $ticket->sla_paused_at = null;
            } elseif (! $fromStatus?->pauses_sla && $toStatus->pauses_sla) {
                $ticket->sla_paused_at = now();
            }

            if ($action === 'tugaskan') {
                $techId = $validated['technician_id'] ?? null;
                if (! $techId) {
                    abort(422, 'Teknisi wajib dipilih.');
                }
                $ticket->primary_technician_id = $techId;
                TicketAssignment::create([
                    'ticket_id' => $ticket->id,
                    'technician_id' => $techId,
                    'role_label' => ($validated['role_label'] ?? null) ?: 'Teknisi Utama',
                    'status' => 'ditugaskan',
                    'target_at' => $ticket->sla_due_at,
                    'assigned_by' => $user->id,
                    'note' => $validated['note'] ?? null,
                ]);
            }

            if ($action === 'mulai_perbaikan') {
                TicketAssignment::where('ticket_id', $ticket->id)
                    ->where('status', 'ditugaskan')
                    ->update(['status' => 'dikerjakan', 'started_at' => now()]);
            }

            if ($action === 'serah_terima') {
                TicketAssignment::where('ticket_id', $ticket->id)
                    ->whereIn('status', ['ditugaskan', 'dikerjakan'])
                    ->update(['status' => 'selesai', 'finished_at' => now()]);
            }

            if ($action === 'selesai') {
                $ticket->completed_at = now();
                $ticket->customer_rating = $validated['customer_rating'] ?? null;
                $ticket->customer_feedback = $validated['note'] ?? null;

                TicketAssignment::where('ticket_id', $ticket->id)
                    ->whereIn('status', ['ditugaskan', 'dikerjakan'])
                    ->update(['status' => 'selesai', 'finished_at' => now()]);
            }

            if (in_array($action, ['tolak', 'batalkan'], true)) {
                TicketAssignment::where('ticket_id', $ticket->id)
                    ->whereIn('status', ['ditugaskan', 'dikerjakan'])
                    ->update(['status' => 'dibatalkan']);
            }

            $ticket->status_id = $toStatus->id;
            $ticket->save();

            $log = TicketLog::create([
                'ticket_id' => $ticket->id,
                'from_status_id' => $fromStatus?->id,
                'to_status_id' => $toStatus->id,
                'actor_id' => $user->id,
                'note' => ($validated['note'] ?? null) ?: "Status diubah menjadi {$toStatus->name}.",
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $path = $file->store('ticket-attachments', 'public');
                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'ticket_log_id' => $log->id,
                    'category' => 'general',
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => (string) $file->getMimeType(),
                    'file_size' => (int) $file->getSize(),
                    'uploaded_by' => $user->id,
                ]);
            }
        });

        $recipients = collect([$ticket->requester])->filter();
        if ($action === 'tugaskan' && $ticket->fresh('primaryTechnician.user')?->primaryTechnician?->user) {
            $notifier->send(
                [$ticket->fresh('primaryTechnician.user')->primaryTechnician->user],
                'ticket_assigned',
                "Penugasan Baru {$ticket->code} ({$ticket->priority})",
                "Anda ditugaskan menangani {$ticket->device_name} di {$ticket->display_room}: {$ticket->title}",
                "/tiket/{$ticket->id}"
            );
        }

        if ($action === 'selesai') {
            $admins = User::where('role', 'admin')->where('is_active', true)->get();
            $recipients = $recipients->merge($admins);
        }

        $notifier->send(
            $recipients->unique('id')->reject(fn (User $u) => $u->id === $user->id),
            'ticket_status_changed',
            "Status {$ticket->code}: {$toStatus->name}",
            ($validated['note'] ?? null) ?: "Tiket diperbarui ke status {$toStatus->name} oleh {$user->name}.",
            "/tiket/{$ticket->id}"
        );

        return back()->with('success', "Status tiket berhasil diperbarui ke {$toStatus->name}.");
    }

    private function ensureCanViewTicket(User $user, Ticket $ticket): void
    {
        if ($user->isSatker() && (int) $ticket->unit_id !== (int) $user->unit_id) {
            abort(403, 'Anda hanya dapat mengakses tiket milik Satker Anda.');
        }
    }

    private function isAssignedTechnician(Ticket $ticket, User $user): bool
    {
        if (! $user->isTechnician()) {
            return false;
        }

        $technicianId = Technician::where('user_id', $user->id)->value('id');
        if (! $technicianId) {
            return false;
        }

        return (int) $ticket->primary_technician_id === (int) $technicianId
            || $ticket->assignments->contains(
                fn (TicketAssignment $as) => (int) $as->technician_id === (int) $technicianId && $as->status !== 'dibatalkan'
            );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function availableActionsFor(Ticket $ticket, User $user): array
    {
        $slug = $ticket->status?->slug;
        $isAdmin = $user->isAdmin();
        $isAssignedTech = $this->isAssignedTechnician($ticket, $user);
        $isSameSatker = $user->isSatker() && (int) $ticket->unit_id === (int) $user->unit_id;

        $actions = [];

        if ($slug === 'diajukan') {
            if ($isAdmin) {
                $actions[] = ['action' => 'tugaskan', 'label' => 'Tugaskan Teknisi', 'target_label' => 'Ditugaskan', 'variant' => 'primary', 'requires_technician' => true, 'note_required' => false];
                $actions[] = ['action' => 'tolak', 'label' => 'Tolak Tiket', 'target_label' => 'Ditolak', 'variant' => 'danger', 'note_required' => true];
                $actions[] = ['action' => 'batalkan', 'label' => 'Batalkan', 'target_label' => 'Dibatalkan', 'variant' => 'danger_outline', 'note_required' => true];
            } elseif ($isSameSatker) {
                $actions[] = ['action' => 'batalkan', 'label' => 'Batalkan Tiket', 'target_label' => 'Dibatalkan', 'variant' => 'danger_outline', 'note_required' => true];
            }
        } elseif ($slug === 'ditugaskan') {
            if ($isAssignedTech || $isAdmin) {
                $actions[] = ['action' => 'mulai_perbaikan', 'label' => 'Mulai Kerjakan', 'target_label' => 'Dikerjakan', 'variant' => 'primary', 'note_required' => false];
            }
            if ($isAdmin) {
                $actions[] = ['action' => 'batalkan', 'label' => 'Batalkan', 'target_label' => 'Dibatalkan', 'variant' => 'danger_outline', 'note_required' => true];
            }
        } elseif ($slug === 'dalam_perbaikan') {
            if ($isAssignedTech || $isAdmin) {
                $actions[] = ['action' => 'tunggu_sparepart', 'label' => 'Jeda: Menunggu Sparepart', 'target_label' => 'Menunggu Sparepart', 'variant' => 'secondary', 'note_required' => true];
                $actions[] = ['action' => 'serah_terima', 'label' => 'Siap Serah Terima', 'target_label' => 'Serah Terima', 'variant' => 'primary', 'note_required' => false];
            }
        } elseif ($slug === 'menunggu_sparepart') {
            if ($isAssignedTech || $isAdmin) {
                $actions[] = ['action' => 'mulai_perbaikan', 'label' => 'Lanjut Kerjakan', 'target_label' => 'Dikerjakan', 'variant' => 'primary', 'note_required' => false];
            }
        } elseif ($slug === 'serah_terima') {
            if ($isSameSatker || $isAdmin) {
                $actions[] = ['action' => 'selesai', 'label' => 'Konfirmasi Selesai', 'target_label' => 'Selesai', 'variant' => 'primary', 'requires_rating' => true, 'note_required' => false];
            }
        }

        return $actions;
    }

    private function canSubmitTechnicianCompletion(Ticket $ticket, User $user): bool
    {
        if (! in_array($ticket->status?->slug, ['dalam_perbaikan', 'menunggu_sparepart'], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->isAssignedTechnician($ticket, $user);
    }
}
