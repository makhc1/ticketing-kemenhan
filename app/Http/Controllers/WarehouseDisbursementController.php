<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWarehouseDisbursementRequest;
use App\Http\Requests\VerifyWarehouseDisbursementRequest;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarehouseDisbursement;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WarehouseDisbursementController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $tab = (string) $request->query('status', $user->isAdmin() ? 'menunggu' : 'semua');
        $kategori = (string) $request->query('kategori', 'semua');
        $unitId = (string) $request->query('unit_id', '');
        $sumber = (string) $request->query('sumber', 'semua');
        $search = trim((string) $request->query('search', ''));

        $technicianId = $user->isTechnician()
            ? Technician::where('user_id', $user->id)->value('id')
            : null;

        $baseQuery = WarehouseDisbursement::query()
            ->with(['ticket:id,code,title,device_name', 'unit:id,name', 'requester:id,name', 'verifier:id,name'])
            ->when($user->isTechnician(), function ($q) use ($user, $technicianId): void {
                $q->where(function ($sub) use ($user, $technicianId): void {
                    $sub->where('requested_by', $user->id);
                    if ($technicianId) {
                        $sub->orWhereHas('ticket', fn ($t) => $t->where('primary_technician_id', $technicianId));
                    }
                });
            });

        $allScoped = (clone $baseQuery)->get();

        $counts = [
            'semua' => $allScoped->count(),
            'menunggu' => $allScoped->where('verification_status', 'menunggu')->count(),
            'disetujui' => $allScoped->where('verification_status', 'disetujui')->count(),
            'ditolak' => $allScoped->where('verification_status', 'ditolak')->count(),
            'bekas_belum_kembali' => $allScoped
                ->where('verification_status', 'disetujui')
                ->where('old_part_status', 'belum_dikembalikan')
                ->count(),
            'total_approved_qty' => (int) $allScoped->where('verification_status', 'disetujui')->sum('quantity'),
        ];

        $rows = (clone $baseQuery)
            ->when(in_array($tab, ['menunggu', 'disetujui', 'ditolak'], true), fn ($q) => $q->where('verification_status', $tab))
            ->when($tab === 'bekas_belum_kembali', fn ($q) => $q->where('verification_status', 'disetujui')->where('old_part_status', 'belum_dikembalikan'))
            ->when($kategori !== '' && $kategori !== 'semua', fn ($q) => $q->where('category', $kategori))
            ->when($unitId !== '', fn ($q) => $q->where('unit_id', $unitId))
            ->when($sumber === 'tiket', fn ($q) => $q->whereNotNull('ticket_id'))
            ->when($sumber === 'non_tiket', fn ($q) => $q->whereNull('ticket_id'))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('part_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('ticket', fn ($t) => $t->where('code', 'like', "%{$search}%")->orWhere('device_name', 'like', "%{$search}%"))
                    ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            }))
            ->orderByRaw("CASE verification_status WHEN 'menunggu' THEN 1 WHEN 'disetujui' THEN 2 ELSE 3 END")
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (WarehouseDisbursement $d) => [
                'id' => $d->id,
                'code' => $d->code,
                'ticket_id' => $d->ticket_id,
                'ticket_code' => $d->ticket?->code,
                'ticket_device' => $d->ticket?->device_name,
                'unit_id' => $d->unit_id,
                'unit_name' => $d->unit?->name ?? '-',
                'room_name' => $d->room_name,
                'category' => $d->category,
                'part_name' => $d->part_name,
                'quantity' => $d->quantity,
                'old_part_status' => $d->old_part_status,
                'old_part_status_label' => $d->old_part_status_label,
                'note' => $d->note,
                'requester_name' => $d->requester?->name ?? '-',
                'verification_status' => $d->verification_status,
                'verification_status_label' => $d->verification_status_label,
                'verifier_name' => $d->verifier?->name ?? '-',
                'verification_note' => $d->verification_note,
                'verified_wib' => $d->verified_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'created_wib' => ($d->disbursed_at ?? $d->created_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
            ]);

        $availableTickets = Ticket::query()
            ->with(['unit:id,name', 'status:id,slug,name,is_terminal'])
            ->whereHas('status', fn ($s) => $s->where('is_terminal', false))
            ->when($user->isTechnician(), function ($q) use ($technicianId): void {
                if (! $technicianId) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->where(function ($sub) use ($technicianId): void {
                    $sub->where('primary_technician_id', $technicianId)
                        ->orWhereHas('assignments', fn ($as) => $as->where('technician_id', $technicianId)->where('status', '!=', 'dibatalkan'));
                });
            })
            ->latest('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Ticket $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'label' => "{$t->code} — {$t->device_name} ({$t->display_room})",
                'unit_name' => $t->unit?->name ?? '-',
                'room_name' => $t->display_room,
            ])
            ->values();

        $oldPartStatuses = collect(config('service_hardware.old_part_statuses', []))
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();

        return Inertia::render('Warehouse/Index', [
            'counts' => $counts,
            'filters' => [
                'status' => $tab,
                'kategori' => $kategori,
                'unit_id' => $unitId,
                'sumber' => $sumber,
                'search' => $search,
            ],
            'rows' => $rows,
            'units' => Unit::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'availableTickets' => $availableTickets,
            'partCategories' => config('service_hardware.part_categories', []),
            'oldPartStatuses' => $oldPartStatuses,
            'canVerify' => $user->isAdmin(),
        ]);
    }

    public function store(StoreWarehouseDisbursementRequest $request, NotificationDispatcher $notifier): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $autoApprove = $user->isAdmin();

        $ticketId = null;
        if ($validated['source_type'] === 'tiket') {
            $ticket = Ticket::findOrFail($validated['ticket_id']);
            $ticketId = $ticket->id;
            $unitId = $ticket->unit_id;
            $roomName = $ticket->display_room;
        } else {
            $unitId = (int) $validated['unit_id'];
            $roomName = trim((string) $validated['room_name']);
        }

        $disbursement = WarehouseDisbursement::create([
            'code' => WarehouseDisbursement::generateNextCode(),
            'ticket_id' => $ticketId,
            'unit_id' => $unitId,
            'room_name' => $roomName,
            'category' => (string) $validated['category'],
            'part_name' => trim((string) $validated['part_name']),
            'quantity' => (int) $validated['quantity'],
            'old_part_status' => (string) $validated['old_part_status'],
            'note' => isset($validated['note']) && trim((string) $validated['note']) !== ''
                ? trim((string) $validated['note'])
                : null,
            'requested_by' => $user->id,
            'verification_status' => $autoApprove ? 'disetujui' : 'menunggu',
            'verified_by' => $autoApprove ? $user->id : null,
            'verified_at' => $autoApprove ? now() : null,
            'verification_note' => $autoApprove ? 'Dicatat langsung oleh Admin.' : null,
            'disbursed_at' => now(),
        ]);

        if (! $autoApprove) {
            $admins = User::where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->get();

            $sourceLabel = $disbursement->ticket ? "tiket {$disbursement->ticket->code}" : "non-tiket ({$disbursement->room_name})";
            $notifier->send(
                $admins,
                'warehouse_requested',
                "Pengajuan Barang Gudang {$disbursement->code}",
                "{$user->name} mengajukan {$disbursement->category}: {$disbursement->part_name} (x{$disbursement->quantity}) untuk {$sourceLabel}.",
                '/gudang/pengeluaran?status=menunggu'
            );

            return back()->with('success', "Pengajuan barang keluar {$disbursement->code} terkirim dan menunggu verifikasi Admin.");
        }

        return back()->with('success', "Pengeluaran barang {$disbursement->code} berhasil dicatat dan sah masuk laporan gudang.");
    }

    public function verify(
        VerifyWarehouseDisbursementRequest $request,
        WarehouseDisbursement $disbursement,
        NotificationDispatcher $notifier
    ): RedirectResponse {
        if ($disbursement->verification_status !== 'menunggu') {
            return back()->with('error', "Pengajuan {$disbursement->code} sudah diverifikasi sebelumnya.");
        }

        $user = $request->user();
        $validated = $request->validated();
        $decision = $validated['decision'];

        $disbursement->verification_status = $decision;
        $disbursement->verified_by = $user->id;
        $disbursement->verified_at = now();
        $disbursement->verification_note = isset($validated['verification_note']) && trim((string) $validated['verification_note']) !== ''
            ? trim((string) $validated['verification_note'])
            : ($decision === 'disetujui' ? 'Diverifikasi & disetujui Admin.' : null);

        if (! empty($validated['old_part_status'])) {
            $disbursement->old_part_status = (string) $validated['old_part_status'];
        }

        $disbursement->save();

        if ($disbursement->requester && $disbursement->requester->id !== $user->id) {
            $label = $decision === 'disetujui' ? 'Disetujui' : 'Ditolak';
            $notifier->send(
                [$disbursement->requester],
                'warehouse_verified',
                "Barang Gudang {$disbursement->code} {$label}",
                "{$disbursement->category}: {$disbursement->part_name} (x{$disbursement->quantity}) {$label} oleh {$user->name}.",
                '/gudang/pengeluaran'
            );
        }

        $msg = $decision === 'disetujui'
            ? "Pengeluaran {$disbursement->code} disetujui dan sah masuk laporan gudang."
            : "Pengajuan {$disbursement->code} ditolak.";

        return back()->with('success', $msg);
    }

    public function updateOldPartStatus(Request $request, WarehouseDisbursement $disbursement): RedirectResponse
    {
        $validated = $request->validate([
            'old_part_status' => ['required', 'string', Rule::in(array_keys(config('service_hardware.old_part_statuses', [])))],
        ]);

        $disbursement->update([
            'old_part_status' => $validated['old_part_status'],
        ]);

        return back()->with('success', "Status barang bekas untuk {$disbursement->code} diperbarui menjadi {$disbursement->old_part_status_label}.");
    }
}
