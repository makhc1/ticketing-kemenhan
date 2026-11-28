import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { PriorityBadge, SlaBadge, StatusBadge } from '../../Components/StatusBadge';

export default function Assignments({ counts, filters, rows }) {
    const [search, setSearch] = useState(filters.search || '');

    const apply = (overrides = {}) => {
        router.get('/penugasan', { status: filters.status, search, ...overrides }, { preserveState: true, replace: true });
    };

    const tabs = [
        { key: 'aktif', label: 'Aktif' },
        { key: 'ditugaskan', label: 'Ditugaskan' },
        { key: 'dikerjakan', label: 'Dikerjakan' },
        { key: 'selesai', label: 'Selesai' },
        { key: 'dibatalkan', label: 'Dibatalkan' },
    ];

    return (
        <AppLayout title="Penugasan Saya">
            <div className="space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-slate-900">Penugasan Saya</h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Daftar pekerjaan perbaikan perangkat yang ditugaskan. Pembaruan progres dilakukan dari Workspace Teknisi atau Detail Tiket.
                    </p>
                </div>

                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    {[
                        { label: 'Ditugaskan', value: counts.ditugaskan },
                        { label: 'Dikerjakan', value: counts.dikerjakan },
                        { label: 'Lewat Target', value: counts.lewat_target },
                        { label: 'Selesai', value: counts.selesai },
                    ].map((c) => (
                        <div key={c.label} className="rounded-xl border border-slate-200 bg-white p-4">
                            <p className="text-xs font-semibold uppercase tracking-wide text-slate-600">{c.label}</p>
                            <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{c.value}</p>
                        </div>
                    ))}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
                        <div className="flex flex-wrap gap-1.5">
                            {tabs.map((tab) => (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => apply({ status: tab.key })}
                                    className={`min-h-[44px] sm:min-h-[38px] rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-150 active:scale-[0.97] ${
                                        filters.status === tab.key
                                            ? 'bg-[#991B1B] text-white shadow-xs'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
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
                                aria-label="Cari penugasan"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari tiket atau ruangan..."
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
                                    <th className="px-4 py-3">Tiket</th>
                                    <th className="px-4 py-3">Perangkat & Ruangan</th>
                                    <th className="px-4 py-3">Peran</th>
                                    <th className="px-4 py-3">Prioritas</th>
                                    <th className="px-4 py-3">Status Tiket</th>
                                    <th className="px-4 py-3">SLA</th>
                                    <th className="px-4 py-3">Target</th>
                                    <th className="px-4 py-3">Penugasan</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={9} className="px-4 py-12 text-center text-sm text-slate-500">
                                            Belum ada penugasan. Penugasan muncul setelah Admin menugaskan tiket kepada teknisi.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.data.map((r) => (
                                        <tr key={r.id} className="hover:bg-slate-50">
                                            <td className="px-4 py-3 font-mono text-xs font-semibold text-[#991B1B]">{r.ticket_code}</td>
                                            <td className="px-4 py-3">
                                                <p className="font-medium text-slate-900">{r.device_name}</p>
                                                <p className="text-xs text-slate-500">{r.room_name} · {r.unit_name}</p>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-slate-700">{r.role_label}</td>
                                            <td className="px-4 py-3"><PriorityBadge priority={r.priority} /></td>
                                            <td className="px-4 py-3 text-xs text-slate-800">{r.ticket_status}</td>
                                            <td className="px-4 py-3"><SlaBadge state={r.sla_state} /></td>
                                            <td className="px-4 py-3 text-xs tabular-nums text-slate-600">{r.target_wib}</td>
                                            <td className="px-4 py-3"><StatusBadge label={r.status} tone={r.status === 'selesai' ? 'emerald' : 'blue'} /></td>
                                            <td className="px-4 py-3 text-right">
                                                <Link href={`/tiket/${r.ticket_id}`} className="text-xs font-semibold text-[#991B1B] hover:underline">
                                                    Proses
                                                </Link>
                                            </td>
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
