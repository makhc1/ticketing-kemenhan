<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\NotificationPreference;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketStatus;
use App\Services\SlaMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OperationsController extends Controller
{
    public function assignments(Request $request, SlaMetricsService $slaService): Response
    {
        $user = $request->user();
        $tab = (string) $request->query('status', 'aktif');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = TicketAssignment::query()
            ->with(['ticket.status', 'ticket.unit', 'technician'])
            ->when($user->isTechnician(), fn ($q) => $q->whereHas('technician', fn ($t) => $t->where('user_id', $user->id)));

        $all = (clone $baseQuery)->get();

        $counts = [
            'ditugaskan' => $all->where('status', 'ditugaskan')->count(),
            'dikerjakan' => $all->where('status', 'dikerjakan')->count(),
            'lewat_target' => $all->filter(fn (TicketAssignment $a) => in_array($a->status, ['ditugaskan', 'dikerjakan'], true) && $a->target_at && now()->greaterThan($a->target_at))->count(),
            'selesai' => $all->where('status', 'selesai')->count(),
        ];

        $rows = (clone $baseQuery)
            ->when($tab === 'aktif', fn ($q) => $q->whereIn('status', ['ditugaskan', 'dikerjakan']))
            ->when(in_array($tab, ['ditugaskan', 'dikerjakan', 'selesai', 'dibatalkan'], true), fn ($q) => $q->where('status', $tab))
            ->when($search !== '', fn ($q) => $q->whereHas('ticket', fn ($t) => $t->where('code', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%")->orWhere('device_name', 'like', "%{$search}%")->orWhere('room_name', 'like', "%{$search}%")))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (TicketAssignment $a) => [
                'id' => $a->id,
                'ticket_id' => $a->ticket_id,
                'ticket_code' => $a->ticket?->code ?? '-',
                'device_name' => $a->ticket?->device_name ?? '-',
                'room_name' => $a->ticket?->display_room ?? '-',
                'unit_name' => $a->ticket?->unit?->name ?? '-',
                'role_label' => $a->role_label,
                'priority' => $a->ticket?->priority ?? '-',
                'ticket_status' => $a->ticket?->status?->name ?? '-',
                'sla_state' => $a->ticket ? $slaService->evaluateTicket($a->ticket) : 'Aman',
                'target_wib' => $a->target_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'status' => $a->status,
            ]);

        return Inertia::render('Operations/Assignments', [
            'counts' => $counts,
            'filters' => ['status' => $tab, 'search' => $search],
            'rows' => $rows,
        ]);
    }

    public function monitoringStatus(Request $request, SlaMetricsService $slaService): Response
    {
        $user = $request->user();
        $statusId = (string) $request->query('status_id', '');
        $search = trim((string) $request->query('search', ''));

        $rows = Ticket::query()
            ->with(['status', 'requester', 'unit'])
            ->when($user->isSatker(), fn ($q) => $q->where('unit_id', $user->unit_id))
            ->when($statusId !== '', fn ($q) => $q->where('status_id', $statusId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            }))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Ticket $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'device_name' => $t->device_name ?: '-',
                'requester_name' => $t->display_reporter,
                'requester_position' => $t->requester_position ?? '-',
                'room_name' => $t->display_room,
                'unit_name' => $t->unit?->name ?? '-',
                'priority' => $t->priority,
                'status_name' => $t->status?->name ?? '-',
                'status_color' => $t->status?->color_token ?? 'slate',
                'sla_state' => $slaService->evaluateTicket($t),
                'created_wib' => $t->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
            ]);

        return Inertia::render('Monitoring/Status', [
            'statuses' => TicketStatus::orderByRaw('CASE WHEN step_order IS NULL THEN 99 ELSE step_order END')->orderBy('id')->get(['id', 'name']),
            'filters' => ['status_id' => $statusId, 'search' => $search],
            'rows' => $rows,
        ]);
    }

    public function monitoringSla(Request $request, SlaMetricsService $slaService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $tickets = Ticket::with(['status', 'requester', 'unit'])->get();
        $summary = $slaService->summarize($tickets);

        $riskRows = Ticket::query()
            ->with(['status', 'requester', 'unit'])
            ->whereHas('status', fn ($q) => $q->where('is_terminal', false))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%");
            }))
            ->orderBy('sla_due_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Ticket $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'device_name' => $t->device_name ?: '-',
                'requester_name' => $t->display_reporter,
                'requester_position' => $t->requester_position ?? '-',
                'room_name' => $t->display_room,
                'priority' => $t->priority,
                'status_name' => $t->status?->name ?? '-',
                'sla_state' => $slaService->evaluateTicket($t),
                'sla_due_wib' => $t->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
                'sla_paused_minutes' => $t->sla_paused_minutes,
            ]);

        return Inertia::render('Monitoring/Sla', [
            'summary' => $summary,
            'filters' => ['search' => $search],
            'rows' => $riskRows,
        ]);
    }

    public function notifications(Request $request): Response
    {
        $rows = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15)
            ->through(fn (AppNotification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'action_url' => $n->action_url,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_wib' => $n->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB',
            ]);

        return Inertia::render('Account/Notifications', [
            'rows' => $rows,
        ]);
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function notificationSettings(Request $request): Response
    {
        $userId = $request->user()->id;
        $saved = NotificationPreference::where('user_id', $userId)->get()->keyBy('event_key');

        $events = collect(config('service_hardware.notification_events'))
            ->map(function ($label, $key) use ($saved) {
                $pref = $saved->get($key);

                return [
                    'event_key' => $key,
                    'label' => $label,
                    'via_inapp' => $pref ? (bool) $pref->via_inapp : true,
                    'via_email' => $pref ? (bool) $pref->via_email : false,
                    'via_wa' => $pref ? (bool) $pref->via_wa : false,
                ];
            })
            ->values();

        return Inertia::render('Account/NotificationSettings', [
            'events' => $events,
        ]);
    }

    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'events' => ['required', 'array'],
            'events.*.event_key' => ['required', 'string'],
            'events.*.via_inapp' => ['boolean'],
            'events.*.via_email' => ['boolean'],
            'events.*.via_wa' => ['boolean'],
        ]);

        $userId = $request->user()->id;
        $validKeys = array_keys(config('service_hardware.notification_events'));

        foreach ($validated['events'] as $row) {
            if (! in_array($row['event_key'], $validKeys, true)) {
                continue;
            }
            NotificationPreference::updateOrCreate(
                ['user_id' => $userId, 'event_key' => $row['event_key']],
                [
                    'via_inapp' => (bool) ($row['via_inapp'] ?? false),
                    'via_email' => (bool) ($row['via_email'] ?? false),
                    'via_wa' => (bool) ($row['via_wa'] ?? false),
                ]
            );
        }

        return back()->with('success', 'Pengaturan notifikasi disimpan.');
    }

    public function twoFactor(Request $request): Response
    {
        return Inertia::render('Account/TwoFactor', [
            'globallyEnabled' => (bool) config('service_hardware.two_factor_enabled'),
            'userEnrolled' => $request->user()->two_factor_confirmed_at !== null,
        ]);
    }
}
