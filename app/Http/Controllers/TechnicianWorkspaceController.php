<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteTechnicianJobRequest;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketLog;
use App\Models\TicketStatus;
use App\Models\User;
use App\Models\WarehouseDisbursement;
use App\Services\NotificationDispatcher;
use App\Services\SlaMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TechnicianWorkspaceController extends Controller
{
    public function index(Request $request, SlaMetricsService $slaService): Response
    {
        $user = $request->user();
        $tab = (string) $request->query('status', 'aktif');
        $search = trim((string) $request->query('search', ''));
        $technician = $user->isTechnician()
            ? Technician::where('user_id', $user->id)->first()
            : null;

        $baseQuery = Ticket::query()
            ->with([
                'status',
                'unit',
                'requester',
                'damageType',
                'primaryTechnician',
                'warehouseDisbursements',
                'attachments' => fn ($q) => $q->where('category', 'completion_proof')->latest('id'),
            ]);

        if ($user->isTechnician()) {
            if ($technician) {
                $baseQuery->where(function ($q) use ($technician): void {
                    $q->where('primary_technician_id', $technician->id)
                        ->orWhereHas('assignments', function ($sub) use ($technician): void {
                            $sub->where('technician_id', $technician->id)
                                ->where('status', '!=', 'dibatalkan');
                        });
                });
            } else {
                $baseQuery->whereRaw('1 = 0');
            }
        } else {
            $baseQuery->where(function ($q): void {
                $q->whereNotNull('primary_technician_id')
                    ->orWhereHas('assignments', fn ($sub) => $sub->where('status', '!=', 'dibatalkan'));
            });
        }

        $allScoped = (clone $baseQuery)->get();

        $counts = [
            'siap_dikerjakan' => $allScoped->filter(fn (Ticket $t) => $t->status?->slug === 'ditugaskan')->count(),
            'dikerjakan' => $allScoped->filter(fn (Ticket $t) => in_array($t->status?->slug, ['dalam_perbaikan', 'menunggu_sparepart'], true))->count(),
            'selesai' => $allScoped->filter(fn (Ticket $t) => in_array($t->status?->slug, ['serah_terima', 'selesai'], true))->count(),
        ];

        $filteredQuery = (clone $baseQuery)
            ->when($tab === 'aktif', fn ($q) => $q->whereHas('status', fn ($s) => $s->whereIn('slug', [
                'ditugaskan',
                'dalam_perbaikan',
                'menunggu_sparepart',
            ])))
            ->when($tab === 'siap_dikerjakan', fn ($q) => $q->whereHas('status', fn ($s) => $s->where('slug', 'ditugaskan')))
            ->when($tab === 'dikerjakan', fn ($q) => $q->whereHas('status', fn ($s) => $s->whereIn('slug', [
                'dalam_perbaikan',
                'menunggu_sparepart',
            ])))
            ->when($tab === 'selesai', fn ($q) => $q->whereHas('status', fn ($s) => $s->whereIn('slug', ['serah_terima', 'selesai'])))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%")
                    ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            }));

        $tickets = $filteredQuery
            ->orderByRaw("CASE priority WHEN 'Kritis' THEN 1 WHEN 'Tinggi' THEN 2 WHEN 'Sedang' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN sla_due_at IS NULL THEN 1 ELSE 0 END, sla_due_at ASC')
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString()
            ->through(function (Ticket $t) use ($slaService): array {
                $slug = $t->status?->slug ?? '';

                return [
                    'id' => $t->id,
                    'code' => $t->code,
                    'title' => $t->title,
                    'device_name' => $t->device_name,
                    'category_display' => $t->category_display,
                    'room_name' => $t->display_room,
                    'unit_name' => $t->unit?->name ?? '-',
                    'reporter_name' => $t->display_reporter,
                    'requester_position' => $t->requester_position ?? '-',
                    'technician_name' => $t->primaryTechnician?->name ?? '-',
                    'priority' => $t->priority,
                    'status_slug' => $slug,
                    'status_name' => $t->status?->name ?? '-',
                    'status_color' => $t->status?->color_token ?? 'slate',
                    'sla_state' => $slaService->evaluateTicket($t),
                    'sla_due_wib' => $t->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                    'can_start' => in_array($slug, ['ditugaskan', 'menunggu_sparepart'], true),
                    'can_complete' => in_array($slug, ['dalam_perbaikan', 'menunggu_sparepart'], true),
                    'proof_photos' => $t->attachments->take(3)->map(fn (TicketAttachment $a) => [
                        'id' => $a->id,
                        'url' => '/storage/'.$a->file_path,
                        'original_name' => $a->original_name,
                    ])->values(),
                    'proof_count' => $t->attachments->count(),
                    'disbursements' => $t->warehouseDisbursements->map(fn (WarehouseDisbursement $d) => [
                        'id' => $d->id,
                        'category' => $d->category,
                        'part_name' => $d->part_name,
                        'quantity' => $d->quantity,
                        'verification_status' => $d->verification_status,
                        'verification_status_label' => $d->verification_status_label,
                    ])->values(),
                ];
            });

        return Inertia::render('Technician/Workspace', [
            'technician' => $technician ? [
                'name' => $technician->name,
                'skills' => $technician->skills,
                'type' => $technician->type,
            ] : null,
            'isTechnicianRole' => $user->isTechnician(),
            'counts' => $counts,
            'filters' => [
                'status' => $tab,
                'search' => $search,
            ],
            'tickets' => $tickets,
        ]);
    }

    public function startWork(Request $request, Ticket $ticket, NotificationDispatcher $notifier): RedirectResponse
    {
        $user = $request->user();
        $this->ensureAuthorizedForTicket($user, $ticket);

        $ticket->load('status', 'requester');
        $fromStatus = $ticket->status;

        if (! in_array($fromStatus?->slug, ['ditugaskan', 'menunggu_sparepart'], true)) {
            return back()->with('error', 'Tiket tidak berada pada tahap ditugaskan atau menunggu sparepart.');
        }

        $toStatus = TicketStatus::where('slug', 'dalam_perbaikan')->firstOrFail();

        DB::transaction(function () use ($ticket, $fromStatus, $toStatus, $user): void {
            if ($fromStatus?->pauses_sla && ! $toStatus->pauses_sla && $ticket->sla_paused_at) {
                $pausedMins = (int) $ticket->sla_paused_at->diffInMinutes(now());
                $ticket->sla_paused_minutes += $pausedMins;
                if ($ticket->sla_due_at) {
                    $ticket->sla_due_at = $ticket->sla_due_at->copy()->addMinutes($pausedMins);
                }
                $ticket->sla_paused_at = null;
            }

            $ticket->status_id = $toStatus->id;
            $ticket->save();

            TicketAssignment::where('ticket_id', $ticket->id)
                ->where('status', 'ditugaskan')
                ->update(['status' => 'dikerjakan', 'started_at' => now()]);

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'from_status_id' => $fromStatus?->id,
                'to_status_id' => $toStatus->id,
                'actor_id' => $user->id,
                'note' => 'Teknisi mulai mengerjakan perbaikan perangkat.',
            ]);
        });

        if ($ticket->requester && $ticket->requester->id !== $user->id) {
            $notifier->send(
                [$ticket->requester],
                'ticket_status_changed',
                "Status {$ticket->code}: {$toStatus->name}",
                "Teknisi {$user->name} mulai mengerjakan perangkat {$ticket->device_name} di {$ticket->display_room}.",
                "/tiket/{$ticket->id}"
            );
        }

        return back()->with('success', "Tiket {$ticket->code} mulai dikerjakan.");
    }

    public function showCompleteForm(Request $request, Ticket $ticket, SlaMetricsService $slaService): Response|RedirectResponse
    {
        $user = $request->user();
        $this->ensureAuthorizedForTicket($user, $ticket);

        $ticket->load([
            'status',
            'requester',
            'unit',
            'damageType',
            'primaryTechnician',
            'warehouseDisbursements.requester',
            'attachments' => fn ($q) => $q->where('category', 'completion_proof')->with('uploader')->latest('id'),
        ]);

        $slug = $ticket->status?->slug ?? '';
        if (! in_array($slug, ['dalam_perbaikan', 'menunggu_sparepart'], true)) {
            return redirect('/teknisi')->with('error', "Tiket {$ticket->code} tidak dapat disetor selesai pada status {$ticket->status?->name}.");
        }

        $oldPartStatuses = collect(config('service_hardware.old_part_statuses', []))
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();

        return Inertia::render('Technician/Complete', [
            'ticket' => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'title' => $ticket->title,
                'device_name' => $ticket->device_name,
                'category_display' => $ticket->category_display,
                'room_name' => $ticket->display_room,
                'unit_name' => $ticket->unit?->name ?? '-',
                'reporter_name' => $ticket->display_reporter,
                'requester_position' => $ticket->requester_position ?? '-',
                'priority' => $ticket->priority,
                'description' => $ticket->description,
                'status_slug' => $slug,
                'status_name' => $ticket->status?->name ?? '-',
                'status_color' => $ticket->status?->color_token ?? 'slate',
                'sla_state' => $slaService->evaluateTicket($ticket),
                'sla_due_wib' => $ticket->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
            ],
            'partCategories' => config('service_hardware.part_categories', []),
            'oldPartStatuses' => $oldPartStatuses,
            'isAdmin' => $user->isAdmin(),
            'existingProofs' => $ticket->attachments->map(fn (TicketAttachment $a) => [
                'id' => $a->id,
                'original_name' => $a->original_name,
                'file_size_kb' => round($a->file_size / 1024, 1),
                'url' => '/storage/'.$a->file_path,
                'uploader_name' => $a->uploader?->name ?? '-',
                'uploaded_wib' => $a->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
            ])->values(),
            'existingParts' => $ticket->warehouseDisbursements->map(fn (WarehouseDisbursement $d) => [
                'id' => $d->id,
                'code' => $d->code,
                'category' => $d->category,
                'part_name' => $d->part_name,
                'quantity' => $d->quantity,
                'old_part_status' => $d->old_part_status,
                'old_part_status_label' => $d->old_part_status_label,
                'verification_status' => $d->verification_status,
                'verification_status_label' => $d->verification_status_label,
                'requester_name' => $d->requester?->name ?? '-',
                'recorded_wib' => $d->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
            ])->values(),
        ]);
    }

    public function submitCompletion(
        CompleteTechnicianJobRequest $request,
        Ticket $ticket,
        NotificationDispatcher $notifier
    ): RedirectResponse {
        $user = $request->user();
        $validated = $request->validated();

        $ticket->load('status', 'requester', 'unit');
        $fromStatus = $ticket->status;
        $toStatus = TicketStatus::where('slug', 'serah_terima')->firstOrFail();
        $partsInput = $validated['parts'] ?? [];
        $autoApprove = $user->isAdmin();

        DB::transaction(function () use ($ticket, $fromStatus, $toStatus, $validated, $partsInput, $request, $user, $autoApprove): void {
            if ($fromStatus?->pauses_sla && ! $toStatus->pauses_sla && $ticket->sla_paused_at) {
                $pausedMins = (int) $ticket->sla_paused_at->diffInMinutes(now());
                $ticket->sla_paused_minutes += $pausedMins;
                if ($ticket->sla_due_at) {
                    $ticket->sla_due_at = $ticket->sla_due_at->copy()->addMinutes($pausedMins);
                }
                $ticket->sla_paused_at = null;
            }

            $ticket->status_id = $toStatus->id;
            $ticket->save();

            TicketAssignment::where('ticket_id', $ticket->id)
                ->whereIn('status', ['ditugaskan', 'dikerjakan'])
                ->update([
                    'status' => 'selesai',
                    'finished_at' => now(),
                ]);

            $partSummaries = collect($partsInput)
                ->map(fn (array $p) => "{$p['category']}: ".trim((string) $p['part_name'])." (x{$p['quantity']})")
                ->all();

            $noteParts = [];
            $userNote = trim((string) ($validated['note'] ?? ''));
            $noteParts[] = $userNote !== ''
                ? $userNote
                : 'Teknisi menyetor foto bukti selesai dan menyiapkan perangkat untuk serah terima.';

            if ($partSummaries !== []) {
                $suffix = $autoApprove ? 'tercatat & disetujui gudang' : 'diajukan menunggu verifikasi Admin gudang';
                $noteParts[] = 'Barang keluar gudang ('.$suffix.'): '.implode(', ', $partSummaries).'.';
            }

            $log = TicketLog::create([
                'ticket_id' => $ticket->id,
                'from_status_id' => $fromStatus?->id,
                'to_status_id' => $toStatus->id,
                'actor_id' => $user->id,
                'note' => implode(' ', $noteParts),
            ]);

            foreach ($request->file('photos', []) as $photo) {
                $path = $photo->store('ticket-attachments', 'public');
                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'ticket_log_id' => $log->id,
                    'category' => 'completion_proof',
                    'file_path' => $path,
                    'original_name' => $photo->getClientOriginalName(),
                    'mime_type' => (string) $photo->getMimeType(),
                    'file_size' => (int) $photo->getSize(),
                    'uploaded_by' => $user->id,
                ]);
            }

            foreach ($partsInput as $part) {
                WarehouseDisbursement::create([
                    'code' => WarehouseDisbursement::generateNextCode(),
                    'ticket_id' => $ticket->id,
                    'ticket_log_id' => $log->id,
                    'unit_id' => $ticket->unit_id,
                    'room_name' => $ticket->display_room,
                    'category' => (string) $part['category'],
                    'part_name' => trim((string) $part['part_name']),
                    'quantity' => (int) $part['quantity'],
                    'old_part_status' => (string) $part['old_part_status'],
                    'note' => isset($part['note']) && trim((string) $part['note']) !== ''
                        ? trim((string) $part['note'])
                        : ($userNote !== '' ? $userNote : null),
                    'requested_by' => $user->id,
                    'verification_status' => $autoApprove ? 'disetujui' : 'menunggu',
                    'verified_by' => $autoApprove ? $user->id : null,
                    'verified_at' => $autoApprove ? now() : null,
                    'verification_note' => $autoApprove ? 'Dicatat langsung oleh Admin.' : null,
                    'disbursed_at' => now(),
                ]);
            }
        });

        $partsCount = count($partsInput);
        $summarySuffix = $partsCount > 0
            ? ($autoApprove
                ? " ({$partsCount} barang keluar gudang tercatat)"
                : " ({$partsCount} barang keluar gudang diajukan menunggu verifikasi Admin)")
            : '';

        $admins = User::where('role', 'admin')
            ->where('is_active', true)
            ->get();

        $recipients = collect([$ticket->requester])
            ->merge($admins)
            ->filter()
            ->unique('id')
            ->reject(fn (User $u) => $u->id === $user->id);

        $notifier->send(
            $recipients,
            'ticket_status_changed',
            "Bukti Selesai {$ticket->code}: {$toStatus->name}",
            "{$user->name} telah menyetor foto bukti hasil servis{$summarySuffix}.",
            "/tiket/{$ticket->id}"
        );

        if ($partsCount > 0 && ! $autoApprove) {
            $notifier->send(
                $admins->reject(fn (User $u) => $u->id === $user->id),
                'warehouse_requested',
                "Verifikasi Barang Gudang {$ticket->code}",
                "{$user->name} mengajukan {$partsCount} item barang keluar gudang untuk tiket {$ticket->code}.",
                '/gudang/pengeluaran?status=menunggu'
            );
        }

        return redirect('/teknisi')->with(
            'success',
            "Hasil servis untuk {$ticket->code} berhasil disetor ke tahap {$toStatus->name}{$summarySuffix}."
        );
    }

    private function ensureAuthorizedForTicket(User $user, Ticket $ticket): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if (! $user->isTechnician()) {
            abort(403, 'Anda tidak memiliki izin mengakses pekerjaan teknisi ini.');
        }

        $technicianId = Technician::where('user_id', $user->id)->value('id');
        if (! $technicianId) {
            abort(403, 'Profil teknisi tidak ditemukan untuk akun Anda.');
        }

        $isAssigned = (int) $ticket->primary_technician_id === (int) $technicianId
            || TicketAssignment::where('ticket_id', $ticket->id)
                ->where('technician_id', $technicianId)
                ->where('status', '!=', 'dibatalkan')
                ->exists();

        if (! $isAssigned) {
            abort(403, 'Tiket ini tidak ditugaskan kepada Anda.');
        }
    }
}
