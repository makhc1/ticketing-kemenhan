import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { PriorityBadge, SlaBadge, StatusBadge } from '../../Components/StatusBadge';

export default function MonitoringStatus({ statuses, filters, rows }) {
    const [search, setSearch] = useState(filters.search || '');

    const apply = (overrides = {}) => {
        router.get('/monitoring/status', { status_id: filters.status_id, search, ...overrides }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title="Status Servis">
            <div className="space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-slate-900">Status Servis</h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Progres real-time seluruh tiket servis dalam lingkup akses Anda.
                    </p>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
                        <div className="flex items-center gap-2">
                            <label htmlFor="status-filter" className="text-xs font-semibold text-slate-600">
                                Status
                            </label>
                            <select
                                id="status-filter"
                                value={filters.status_id}
                                onChange={(e) => apply({ status_id: e.target.value })}
                                className="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900"
                            >
                                <option value="">Semua Status</option>
                                {statuses.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                apply();
                            }}
                            className="flex items-center gap-2"
                        >
                            <input
                                type="search"
                                aria-label="Cari status servis"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari kode, perangkat, pelapor, atau ruangan..."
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
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Perangkat</th>
                                    <th className="px-4 py-3">Pelapor & Ruangan</th>
                                    <th className="px-4 py-3">Prioritas</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">SLA</th>
                                    <th className="px-4 py-3">Diajukan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-12 text-center text-sm text-slate-500">
                                            Tidak ada tiket yang cocok dengan filter status.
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
                                                <p className="text-slate-500">{r.room_name} · {r.unit_name}</p>
                                            </td>
                                            <td className="px-4 py-3"><PriorityBadge priority={r.priority} /></td>
                                            <td className="px-4 py-3"><StatusBadge label={r.status_name} tone={r.status_color} /></td>
                                            <td className="px-4 py-3"><SlaBadge state={r.sla_state} /></td>
                                            <td className="px-4 py-3 text-xs tabular-nums text-slate-600">{r.created_wib}</td>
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
