<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\WarehouseDisbursement;
use App\Services\SlaMetricsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, string $type, SlaMetricsService $slaService): Response
    {
        $meta = $this->reportMeta($type);
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');
        $unitId = (string) $request->query('unit_id', '');
        $search = trim((string) $request->query('search', ''));

        $data = $this->buildReportRows($type, $dari, $sampai, $unitId, $search, $slaService);

        return Inertia::render('Reports/Index', [
            'type' => $type,
            'title' => $meta['title'],
            'periodLabel' => ($dari || $sampai) ? trim(($dari ?: 'Awal').' s.d. '.($sampai ?: 'Sekarang')) : 'Semua periode',
            'columns' => $meta['columns'],
            'rows' => $data,
            'units' => Unit::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'filters' => [
                'dari' => $dari,
                'sampai' => $sampai,
                'unit_id' => $unitId,
                'search' => $search,
            ],
        ]);
    }

    public function export(Request $request, string $type, string $format, SlaMetricsService $slaService)
    {
        $meta = $this->reportMeta($type);
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');
        $unitId = (string) $request->query('unit_id', '');
        $search = trim((string) $request->query('search', ''));

        $rows = $this->buildReportRows($type, $dari, $sampai, $unitId, $search, $slaService);
        $headers = array_column($meta['columns'], 'label');
        $keys = array_column($meta['columns'], 'key');
        $timestamp = now()->format('Ymd_His');
        $baseName = "laporan_{$type}_{$timestamp}";

        if ($format === 'csv') {
            return $this->streamCsv($baseName.'.csv', $headers, $rows, $keys);
        }

        if ($format === 'excel') {
            $tmpFile = tempnam(sys_get_temp_dir(), 'kemhan_xlsx_').'.xlsx';
            $writer = new Writer;
            $writer->openToFile($tmpFile);
            $writer->addRow(Row::fromValues($headers));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map(fn ($k) => (string) ($row[$k] ?? '-'), $keys)));
            }
            $writer->close();

            return response()->download($tmpFile, $baseName.'.xlsx')->deleteFileAfterSend(true);
        }

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf', [
                'title' => $meta['title'],
                'periodLabel' => ($dari || $sampai) ? trim(($dari ?: 'Awal').' s.d. '.($sampai ?: 'Sekarang')) : 'Semua periode',
                'generatedAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i').' WIB',
                'headers' => $headers,
                'keys' => $keys,
                'rows' => $rows,
            ])->setPaper('a4', 'landscape');

            return $pdf->download($baseName.'.pdf');
        }

        abort(404);
    }

    public function auditIndex(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $rows = AuditLog::query()
            ->with('user:id,name,role')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('action', 'like', "%{$search}%")
                    ->orWhere('model_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            }))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'created_wib' => $log->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i:s').' WIB',
                'user_name' => $log->user?->name ?? 'Sistem',
                'action' => $log->action,
                'model_type' => $log->model_type,
                'model_id' => $log->model_id ?? '-',
                'ip_address' => $log->ip_address ?? '-',
            ]);

        return Inertia::render('Admin/AuditLog', [
            'filters' => ['search' => $search],
            'rows' => $rows,
        ]);
    }

    public function auditExportCsv(): StreamedResponse
    {
        $logs = AuditLog::with('user:id,name')->latest('created_at')->limit(5000)->get();
        $rows = $logs->map(fn (AuditLog $l) => [
            'waktu' => $l->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s').' WIB',
            'pengguna' => $l->user?->name ?? 'Sistem',
            'aksi' => $l->action,
            'model' => $l->model_type,
            'id' => $l->model_id ?? '-',
            'ip' => $l->ip_address ?? '-',
        ])->all();

        return $this->streamCsv(
            'audit_log_'.now()->format('Ymd_His').'.csv',
            ['Waktu', 'Pengguna', 'Aksi', 'Model', 'ID', 'IP'],
            $rows,
            ['waktu', 'pengguna', 'aksi', 'model', 'id', 'ip']
        );
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $keys
     */
    private function streamCsv(string $filename, array $headers, array $rows, array $keys): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $keys): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($k) => (string) ($row[$k] ?? '-'), $keys));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{title: string, columns: array<int, array{key: string, label: string}>}
     */
    private function reportMeta(string $type): array
    {
        return match ($type) {
            'gudang' => [
                'title' => 'Laporan Pengeluaran Gudang (Terverifikasi)',
                'columns' => [
                    ['key' => 'code', 'label' => 'Kode Gudang'],
                    ['key' => 'date', 'label' => 'Tanggal'],
                    ['key' => 'source', 'label' => 'Sumber / Tiket'],
                    ['key' => 'category', 'label' => 'Kategori'],
                    ['key' => 'part_name', 'label' => 'Nama / Spesifikasi Barang'],
                    ['key' => 'quantity', 'label' => 'Jumlah'],
                    ['key' => 'old_part_status', 'label' => 'Barang Bekas'],
                    ['key' => 'unit', 'label' => 'Satker / Unit'],
                    ['key' => 'room_name', 'label' => 'Ruangan'],
                    ['key' => 'requester', 'label' => 'Pengaju'],
                    ['key' => 'verifier', 'label' => 'Verifikator'],
                ],
            ],
            'service' => [
                'title' => 'Laporan Service',
                'columns' => [
                    ['key' => 'code', 'label' => 'Kode Tiket'],
                    ['key' => 'date', 'label' => 'Tanggal'],
                    ['key' => 'device', 'label' => 'Perangkat'],
                    ['key' => 'reporter', 'label' => 'Pelapor (Jabatan)'],
                    ['key' => 'unit', 'label' => 'Satker / Unit'],
                    ['key' => 'room_name', 'label' => 'Ruangan'],
                    ['key' => 'priority', 'label' => 'Prioritas'],
                    ['key' => 'damage', 'label' => 'Kerusakan'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'approved_parts', 'label' => 'Barang Gudang Disetujui'],
                ],
            ],
            'kinerja-teknisi' => [
                'title' => 'Laporan Kinerja Teknisi',
                'columns' => [
                    ['key' => 'technician', 'label' => 'Teknisi'],
                    ['key' => 'total_tasks', 'label' => 'Total Tugas'],
                    ['key' => 'completed', 'label' => 'Selesai'],
                    ['key' => 'in_progress', 'label' => 'Berjalan'],
                    ['key' => 'avg_hours', 'label' => 'Rerata (Jam)'],
                ],
            ],
            'kerusakan' => [
                'title' => 'Laporan Kerusakan Terbanyak',
                'columns' => [
                    ['key' => 'damage', 'label' => 'Jenis Kerusakan'],
                    ['key' => 'count', 'label' => 'Jumlah Tiket'],
                ],
            ],
            'sla' => [
                'title' => 'Rekap SLA',
                'columns' => [
                    ['key' => 'code', 'label' => 'Kode Tiket'],
                    ['key' => 'device', 'label' => 'Perangkat'],
                    ['key' => 'unit', 'label' => 'Satker / Unit'],
                    ['key' => 'room_name', 'label' => 'Ruangan'],
                    ['key' => 'priority', 'label' => 'Prioritas'],
                    ['key' => 'due_at', 'label' => 'Batas Waktu'],
                    ['key' => 'completed_at', 'label' => 'Selesai'],
                    ['key' => 'paused', 'label' => 'Jeda (Mnt)'],
                    ['key' => 'result', 'label' => 'Hasil'],
                ],
            ],
            default => abort(404),
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildReportRows(
        string $type,
        string $dari,
        string $sampai,
        string $unitId,
        string $search,
        SlaMetricsService $slaService
    ): array {
        if ($type === 'gudang') {
            $disbursements = WarehouseDisbursement::query()
                ->approved()
                ->with(['ticket:id,code', 'unit:id,name', 'requester:id,name', 'verifier:id,name'])
                ->when($dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $dari))
                ->when($sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $sampai))
                ->when($unitId !== '', fn ($q) => $q->where('unit_id', $unitId))
                ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('part_name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('room_name', 'like', "%{$search}%")
                        ->orWhereHas('ticket', fn ($t) => $t->where('code', 'like', "%{$search}%"));
                }))
                ->latest('created_at')
                ->get();

            return $disbursements->map(fn (WarehouseDisbursement $d) => [
                'code' => $d->code,
                'date' => ($d->disbursed_at ?? $d->created_at)?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '-',
                'source' => $d->ticket ? $d->ticket->code : 'Non-Tiket',
                'category' => $d->category,
                'part_name' => $d->part_name,
                'quantity' => $d->quantity,
                'old_part_status' => $d->old_part_status_label,
                'unit' => $d->unit?->name ?? '-',
                'room_name' => $d->room_name,
                'requester' => $d->requester?->name ?? '-',
                'verifier' => $d->verifier?->name ?? '-',
            ])->values()->all();
        }

        $tickets = Ticket::query()
            ->with([
                'status',
                'unit',
                'requester',
                'damageType',
                'primaryTechnician',
                'warehouseDisbursements' => fn ($q) => $q->approved(),
            ])
            ->when($dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $sampai))
            ->when($unitId !== '', fn ($q) => $q->where('unit_id', $unitId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%");
            }))
            ->latest('created_at')
            ->get();

        return match ($type) {
            'service' => $tickets->map(fn (Ticket $t) => [
                'code' => $t->code,
                'date' => $t->created_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '-',
                'device' => $t->device_name ?: '-',
                'reporter' => $t->display_reporter.($t->requester_position ? " ({$t->requester_position})" : ''),
                'unit' => $t->unit?->name ?? '-',
                'room_name' => $t->display_room,
                'priority' => $t->priority,
                'damage' => $t->category_display,
                'status' => $t->status?->name ?? '-',
                'approved_parts' => $t->warehouseDisbursements->isEmpty()
                    ? '-'
                    : $t->warehouseDisbursements->map(fn (WarehouseDisbursement $d) => "{$d->category}: {$d->part_name} (x{$d->quantity})")->implode(', '),
            ])->values()->all(),

            'kinerja-teknisi' => Technician::with(['assignments.ticket'])
                ->get()
                ->map(function (Technician $tech) {
                    $tasks = $tech->assignments;
                    $done = $tasks->where('status', 'selesai');
                    $avgHours = $done->count() > 0
                        ? round($done->avg(fn ($a) => ($a->started_at && $a->finished_at) ? $a->started_at->diffInMinutes($a->finished_at) / 60 : 0), 1)
                        : '-';

                    return [
                        'technician' => $tech->name,
                        'total_tasks' => $tasks->count(),
                        'completed' => $done->count(),
                        'in_progress' => $tasks->whereIn('status', ['ditugaskan', 'dikerjakan'])->count(),
                        'avg_hours' => $avgHours,
                    ];
                })->values()->all(),

            'kerusakan' => $tickets
                ->groupBy(fn (Ticket $t) => $t->damageType?->name ?? $t->damage_text ?? 'Lain-lain')
                ->map(fn ($group, $name) => [
                    'damage' => $name,
                    'count' => $group->count(),
                ])
                ->sortByDesc('count')
                ->values()
                ->all(),

            'sla' => $tickets->map(fn (Ticket $t) => [
                'code' => $t->code,
                'device' => $t->device_name ?: '-',
                'unit' => $t->unit?->name ?? '-',
                'room_name' => $t->display_room,
                'priority' => $t->priority,
                'due_at' => $t->sla_due_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i').' WIB',
                'completed_at' => $t->completed_at ? $t->completed_at->timezone('Asia/Jakarta')->format('Y-m-d H:i').' WIB' : '-',
                'paused' => $t->sla_paused_minutes,
                'result' => $slaService->evaluateTicket($t),
            ])->values()->all(),

            default => [],
        };
    }
}
