<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\Ticket;
use App\Models\WarehouseDisbursement;
use App\Services\SlaMetricsService;
use App\Support\RoleAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, SlaMetricsService $slaService): Response
    {
        $user = $request->user();
        $permissions = RoleAccess::permissionsFor($user->role);

        $tickets = Ticket::query()
            ->with(['status', 'unit', 'damageType', 'requester'])
            ->when($user->isSatker(), fn ($q) => $q->where('unit_id', $user->unit_id))
            ->get();

        $totalTickets = $tickets->count();
        $completedTickets = $tickets->filter(fn (Ticket $t) => $t->status?->slug === 'selesai')->count();
        $inProgressTickets = $tickets->filter(fn (Ticket $t) => in_array($t->status?->slug, [
            'ditugaskan',
            'dalam_perbaikan',
            'menunggu_sparepart',
            'serah_terima',
        ], true))->count();

        $slaSummary = $slaService->summarize($tickets);

        // Trend 6 bulan terakhir dari data real database
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();
            $monthTickets = $tickets->filter(fn (Ticket $t) => $t->created_at && $t->created_at->between($monthStart, $monthEnd));

            $trend[] = [
                'month' => $monthStart->locale('id')->translatedFormat('M Y'),
                'dibuat' => $monthTickets->count(),
                'selesai' => $monthTickets->filter(fn (Ticket $t) => $t->status?->slug === 'selesai')->count(),
                'terlambat' => $monthTickets->filter(fn (Ticket $t) => $slaService->evaluateTicket($t) === 'Terlambat')->count(),
            ];
        }

        // Distribusi berdasarkan status
        $statusDistribution = $tickets
            ->groupBy(fn (Ticket $t) => $t->status?->name ?? 'Tidak diketahui')
            ->map(function ($group, $name) use ($totalTickets) {
                $count = $group->count();

                return [
                    'name' => $name,
                    'value' => $count,
                    'percentage' => $totalTickets > 0 ? round(($count / $totalTickets) * 100) : 0,
                    'color' => match ($group->first()?->status?->color_token) {
                        'emerald' => '#16A34A',
                        'blue' => '#2563EB',
                        'amber' => '#D97706',
                        'red' => '#DC2626',
                        default => '#475569',
                    },
                ];
            })
            ->values();

        // Kategori kerusakan terbanyak
        $damageBreakdown = $tickets
            ->groupBy(fn (Ticket $t) => $t->damageType?->name ?? $t->damage_text ?? 'Lain-lain')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->take(6)
            ->values();

        // Tiket terbaru
        $latestTickets = $tickets
            ->sortByDesc('created_at')
            ->take(5)
            ->map(fn (Ticket $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'title' => $t->title,
                'reporter_name' => $t->display_reporter,
                'requester_position' => $t->requester_position ?? '-',
                'room_name' => $t->display_room,
                'priority' => $t->priority,
                'description' => str($t->description)->limit(70)->toString(),
                'unit_name' => $t->unit?->name ?? '-',
                'status_name' => $t->status?->name ?? '-',
                'status_color' => $t->status?->color_token ?? 'slate',
                'created_human' => $t->created_at?->locale('id')->diffForHumans() ?? '-',
            ])
            ->values();

        // Teknisi Top Performer (khusus Admin)
        $topTechnicians = [];
        if ($permissions['view_top_technicians_widget']) {
            $topTechnicians = Technician::query()
                ->where('is_active', true)
                ->withCount(['assignments as completed_count' => fn ($q) => $q->where('status', 'selesai')])
                ->orderByDesc('completed_count')
                ->orderByDesc('rating')
                ->limit(5)
                ->get()
                ->map(fn (Technician $tech) => [
                    'id' => $tech->id,
                    'name' => $tech->name,
                    'skills' => $tech->skills ?? '-',
                    'rating' => number_format((float) $tech->rating, 2),
                    'completed_count' => $tech->completed_count,
                ]);
        }

        $warehouseSummary = null;
        if ($permissions['access_warehouse']) {
            $disbursements = WarehouseDisbursement::query()
                ->when($user->isTechnician(), fn ($q) => $q->where('requested_by', $user->id))
                ->get();

            $warehouseSummary = [
                'pending' => $disbursements->where('verification_status', 'menunggu')->count(),
                'approved_units' => (int) $disbursements->where('verification_status', 'disetujui')->sum('quantity'),
                'unreturned_old' => $disbursements
                    ->where('verification_status', 'disetujui')
                    ->where('old_part_status', 'belum_dikembalikan')
                    ->count(),
            ];
        }

        return Inertia::render('Dashboard', [
            'kpis' => [
                'total' => $totalTickets,
                'completed' => $completedTickets,
                'in_progress' => $inProgressTickets,
                'overdue' => $slaSummary['breached'],
            ],
            'warehouseSummary' => $warehouseSummary,
            'trend' => $trend,
            'statusDistribution' => $statusDistribution,
            'damageBreakdown' => $damageBreakdown,
            'latestTickets' => $latestTickets,
            'slaSummary' => $slaSummary,
            'topTechnicians' => $topTechnicians,
            'topTechLink' => $permissions['view_master_teknisi'] ? '/master/teknisi' : null,
        ]);
    }
}
