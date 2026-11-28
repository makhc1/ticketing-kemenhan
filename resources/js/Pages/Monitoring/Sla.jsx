import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { PriorityBadge, SlaBadge } from '../../Components/StatusBadge';

export default function MonitoringSla({ summary, filters, rows }) {
    const [search, setSearch] = useState(filters.search || '');

    const apply = (e) => {
        e.preventDefault();
        router.get('/monitoring/sla', { search }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title="Monitoring SLA">
            <div className="space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-slate-900">Monitoring & Kepatuhan SLA</h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Pantau kepatuhan Service Level Agreement berdasarkan prioritas Jabatan pemilik perangkat.
                    </p>
                </div>

                <div className="grid grid-cols-2 lg:grid-cols-5 gap-4">
                    {[
                        { label: 'SLA Aman', value: summary.safe, sub: 'Dalam batas waktu' },
                        { label: 'Mendekati', value: summary.approaching, sub: 'Perlu perhatian' },
                        { label: 'Terlambat', value: summary.breached, sub: 'Melampaui SLA' },
                        { label: 'Selesai', value: summary.completed, sub: 'Total ditangani' },
                        { label: 'Kepatuhan', value: summary.compliance_rate !== null ? `${summary.compliance_rate}%` : '-', sub: `Target minimal ${summary.target_rate}%` },
                    ].map((card) => (
                        <div key={card.label} className="rounded-xl border border-slate-200 bg-white p-4">
                            <p className="text-xs font-semibold uppercase tracking-wide text-slate-600">{card.label}</p>
                            <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{card.value}</p>
                            <p className="text-xs text-slate-500 mt-0.5">{card.sub}</p>
                        </div>
                    ))}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                            Daftar Tiket Aktif & Batas SLA
                        </h2>
                        <form onSubmit={apply} className="flex items-center gap-2">
                            <input
                                type="search"
                                aria-label="Cari tiket SLA"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari kode, perangkat, atau ruangan..."
                                className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                            />
                            <button
                                type="submit"
                                className="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-sm font-medium text-slate-800 hover:bg-slate-100"
                            >
                                Cari
                            </button>
                        </form>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Kode Tiket</th>
                                    <th className="px-4 py-3">Perangkat</th>
                                    <th className="px-4 py-3">Pelapor & Ruangan</th>
                                    <th className="px-4 py-3">Prioritas</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Status SLA</th>
                                    <th className="px-4 py-3">Batas Waktu</th>
                                    <th className="px-4 py-3">Jeda (Mnt)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-12 text-center text-sm text-slate-500">
                                            Tidak ada tiket aktif.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.data.map((r) => (
                                        <tr key={r.id} className="hover:bg-slate-50">
                                            <td className="px-4 py-3 font-mono text-xs font-semibold">
                                                <Link href={`/tiket/${r.id}`} className="text-[#991B1B] hover:underline">
                                                    {r.code}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 font-medium text-slate-900">{r.device_name}</td>
                                            <td className="px-4 py-3 text-xs text-slate-700">
                                                <p className="font-medium text-slate-900">
                                                    {r.requester_name} ({r.requester_position})
                                                </p>
                                                <p className="text-slate-500">{r.room_name}</p>
                                            </td>
                                            <td className="px-4 py-3"><PriorityBadge priority={r.priority} /></td>
                                            <td className="px-4 py-3 text-xs text-slate-800">{r.status_name}</td>
                                            <td className="px-4 py-3"><SlaBadge state={r.sla_state} /></td>
                                            <td className="px-4 py-3 text-xs tabular-nums text-slate-600">{r.sla_due_wib}</td>
                                            <td className="px-4 py-3 text-xs tabular-nums text-slate-700">{r.sla_paused_minutes}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
