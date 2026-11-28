<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Collection;

class SlaMetricsService
{
    /**
     * Evaluates a single ticket's SLA status consistently across all views.
     */
    public function evaluateTicket(Ticket $ticket): string
    {
        if (! $ticket->sla_due_at) {
            return 'Aman';
        }

        $referenceTime = $ticket->completed_at ?? now();

        if ($referenceTime->greaterThan($ticket->sla_due_at)) {
            return 'Terlambat';
        }

        if ($ticket->completed_at) {
            return 'Aman';
        }

        $totalMinutes = max(1, $ticket->created_at?->diffInMinutes($ticket->sla_due_at) ?? 1);
        $remainingMinutes = max(0, now()->diffInMinutes($ticket->sla_due_at, false));

        if (($remainingMinutes / $totalMinutes) <= 0.25) {
            return 'Mendekati';
        }

        return 'Aman';
    }

    /**
     * Computes unified SLA compliance metrics used by Dashboard, Monitoring SLA, and Rekap SLA.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @return array<string, mixed>
     */
    public function summarize(Collection $tickets): array
    {
        $activeCount = 0;
        $safe = 0;
        $approaching = 0;
        $breached = 0;
        $completed = 0;
        $completedOnTime = 0;

        foreach ($tickets as $ticket) {
            $slug = $ticket->status?->slug;

            if (in_array($slug, ['ditolak', 'dibatalkan'], true)) {
                continue;
            }

            $state = $this->evaluateTicket($ticket);

            if ($slug === 'selesai') {
                $completed++;
                if ($state === 'Aman') {
                    $completedOnTime++;
                } else {
                    $breached++;
                }

                continue;
            }

            $activeCount++;

            if ($state === 'Terlambat') {
                $breached++;
            } elseif ($state === 'Mendekati') {
                $approaching++;
            } else {
                $safe++;
            }
        }

        $trackedTotal = $safe + $approaching + $completedOnTime + $breached;
        $achieved = $safe + $approaching + $completedOnTime;
        $complianceRate = $trackedTotal > 0 ? round(($achieved / $trackedTotal) * 100) : null;

        return [
            'safe' => $safe,
            'approaching' => $approaching,
            'breached' => $breached,
            'completed' => $completed,
            'completed_on_time' => $completedOnTime,
            'active_total' => $activeCount,
            'tracked_total' => $trackedTotal,
            'achieved' => $achieved,
            'compliance_rate' => $complianceRate,
            'target_rate' => 90,
        ];
    }
}
