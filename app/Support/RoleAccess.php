<?php

namespace App\Support;

class RoleAccess
{
    public const ALL_ROLES = [
        'admin',
        'teknisi',
        'satker',
    ];

    public static function defaultHomeFor(string $role): string
    {
        return match ($role) {
            'teknisi' => '/teknisi',
            'satker' => '/tiket',
            default => '/dashboard',
        };
    }

    /**
     * @return array<string, bool>
     */
    public static function permissionsFor(string $role): array
    {
        $isAdmin = $role === 'admin';
        $isTeknisi = $role === 'teknisi';
        $isSatker = $role === 'satker';

        return [
            'manage_master' => $isAdmin,
            'view_master_unit' => $isAdmin,
            'view_master_pengguna' => $isAdmin,
            'view_master_teknisi' => $isAdmin,
            'view_master_jenis_kerusakan' => $isAdmin,
            'view_master_jenis_service' => $isAdmin,
            'create_ticket' => $isAdmin || $isSatker,
            'assign_technician' => $isAdmin,
            'override_priority' => $isAdmin,
            'view_assignments' => $isAdmin || $isTeknisi,
            'access_technician_workspace' => $isAdmin || $isTeknisi,
            'access_warehouse' => $isAdmin || $isTeknisi,
            'verify_warehouse' => $isAdmin,
            'view_sla_monitoring' => $isAdmin,
            'view_report_warehouse' => $isAdmin,
            'view_report_service' => $isAdmin,
            'view_report_technician' => $isAdmin,
            'view_report_damage' => $isAdmin,
            'view_report_sla' => $isAdmin,
            'view_audit_log' => $isAdmin,
            'export_audit_log' => $isAdmin,
            'view_top_technicians_widget' => $isAdmin,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function navigationFor(string $role, int $pendingWarehouseCount = 0): array
    {
        $p = self::permissionsFor($role);
        $groups = [];

        $operationalItems = array_values(array_filter([
            $p['access_technician_workspace'] ? ['label' => 'Workspace Teknisi', 'href' => '/teknisi', 'icon' => 'wrench'] : null,
            ['label' => 'Tiket Servis', 'href' => '/tiket', 'icon' => 'ticket'],
            $p['create_ticket'] ? ['label' => 'Ajukan Servis', 'href' => '/tiket/buat', 'icon' => 'plus-circle'] : null,
            $p['access_warehouse'] ? [
                'label' => 'Pengeluaran Gudang',
                'href' => '/gudang/pengeluaran',
                'icon' => 'package',
                'badge' => ($p['verify_warehouse'] && $pendingWarehouseCount > 0) ? $pendingWarehouseCount : null,
            ] : null,
            $p['view_assignments'] ? ['label' => 'Penugasan Saya', 'href' => '/penugasan', 'icon' => 'clipboard-list'] : null,
        ]));

        $groups[] = ['title' => 'OPERASIONAL', 'items' => $operationalItems];

        $masterItems = array_values(array_filter([
            $p['view_master_unit'] ? ['label' => 'Satker / Unit', 'href' => '/master/unit', 'icon' => 'building'] : null,
            $p['view_master_pengguna'] ? ['label' => 'Pengguna', 'href' => '/master/pengguna', 'icon' => 'users'] : null,
            $p['view_master_teknisi'] ? ['label' => 'Teknisi', 'href' => '/master/teknisi', 'icon' => 'wrench'] : null,
            $p['view_master_jenis_kerusakan'] ? ['label' => 'Jenis Kerusakan', 'href' => '/master/jenis-kerusakan', 'icon' => 'alert-triangle'] : null,
            $p['view_master_jenis_service'] ? ['label' => 'Jenis Service', 'href' => '/master/jenis-service', 'icon' => 'sliders'] : null,
        ]));

        if ($masterItems !== []) {
            $groups[] = ['title' => 'MASTER DATA', 'items' => $masterItems];
        }

        $monitoringItems = array_values(array_filter([
            ['label' => 'Status Servis', 'href' => '/monitoring/status', 'icon' => 'activity'],
            $p['view_sla_monitoring'] ? ['label' => 'SLA', 'href' => '/monitoring/sla', 'icon' => 'clock'] : null,
        ]));

        $groups[] = ['title' => 'MONITORING', 'items' => $monitoringItems];

        $reportItems = array_values(array_filter([
            $p['view_report_warehouse'] ? ['label' => 'Pengeluaran Gudang', 'href' => '/laporan/gudang', 'icon' => 'package'] : null,
            $p['view_report_service'] ? ['label' => 'Laporan Service', 'href' => '/laporan/service', 'icon' => 'file-text'] : null,
            $p['view_report_technician'] ? ['label' => 'Kinerja Teknisi', 'href' => '/laporan/kinerja-teknisi', 'icon' => 'award'] : null,
            $p['view_report_damage'] ? ['label' => 'Kerusakan Terbanyak', 'href' => '/laporan/kerusakan', 'icon' => 'bar-chart'] : null,
            $p['view_report_sla'] ? ['label' => 'Rekap SLA', 'href' => '/laporan/sla', 'icon' => 'check-circle'] : null,
        ]));

        if ($reportItems !== []) {
            $groups[] = ['title' => 'LAPORAN', 'items' => $reportItems];
        }

        if ($p['view_audit_log']) {
            $groups[] = [
                'title' => 'ADMINISTRASI',
                'items' => [
                    ['label' => 'Audit Log', 'href' => '/admin/audit', 'icon' => 'history'],
                ],
            ];
        }

        return $groups;
    }
}
