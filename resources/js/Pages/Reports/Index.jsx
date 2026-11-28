import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function ReportIndex({ type, title, periodLabel, columns, rows, units, filters }) {
    const [dari, setDari] = useState(filters.dari || '');
    const [sampai, setSampai] = useState(filters.sampai || '');
    const [unitId, setUnitId] = useState(filters.unit_id || '');
    const [search, setSearch] = useState(filters.search || '');

    const queryString = new URLSearchParams(
        Object.fromEntries(
            Object.entries({ dari, sampai, unit_id: unitId, search }).filter(([, v]) => v !== '')
        )
    ).toString();

    const exportHref = (format) =>
        `/laporan/${type}/export/${format}${queryString ? `?${queryString}` : ''}`;

    const applyFilter = (e) => {
        e.preventDefault();
        router.get(`/laporan/${type}`, { dari, sampai, unit_id: unitId, search }, { preserveState: true, replace: true });
    };

    const resetFilter = () => {
        setDari('');
        setSampai('');
        setUnitId('');
        setSearch('');
        router.get(`/laporan/${type}`, {}, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title={title}>
            <div className="space-y-5">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">{title}</h1>
                        <p className="mt-0.5 text-sm text-slate-600">{periodLabel}</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {['csv', 'excel', 'pdf'].map((fmt) => (
                            <a
                                key={fmt}
                                href={exportHref(fmt)}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold uppercase text-slate-800 hover:border-[#991B1B] hover:text-[#991B1B]"
                            >
                                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{fmt}</span>
                            </a>
                        ))}
                    </div>
                </div>

                <form
                    onSubmit={applyFilter}
                    className="rounded-xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end"
                >
                    <div className="lg:col-span-2">
                        <label htmlFor="rep-dari" className="block text-xs font-semibold text-slate-600 mb-1">
                            Dari
                        </label>
                        <input
                            id="rep-dari"
                            type="date"
                            value={dari}
                            onChange={(e) => setDari(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="lg:col-span-2">
                        <label htmlFor="rep-sampai" className="block text-xs font-semibold text-slate-600 mb-1">
                            Sampai
                        </label>
                        <input
                            id="rep-sampai"
                            type="date"
                            value={sampai}
                            onChange={(e) => setSampai(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="lg:col-span-3">
                        <label htmlFor="rep-unit" className="block text-xs font-semibold text-slate-600 mb-1">
                            Unit
                        </label>
                        <select
                            id="rep-unit"
                            value={unitId}
                            onChange={(e) => setUnitId(e.target.value)}
                            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                        >
                            <option value="">Semua unit dalam lingkup</option>
                            {units.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="lg:col-span-3">
                        <label htmlFor="rep-search" className="block text-xs font-semibold text-slate-600 mb-1">
                            Cari
                        </label>
                        <input
                            id="rep-search"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Kode tiket atau perangkat..."
                            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="lg:col-span-2 flex gap-2">
                        <button
                            type="submit"
                            className="flex-1 rounded-lg bg-[#991B1B] px-3 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D]"
                        >
                            Terapkan
                        </button>
                        <button
                            type="button"
                            onClick={resetFilter}
                            className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Reset
                        </button>
                    </div>
                </form>

                <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    {columns.map((c) => (
                                        <th key={c.key} className="px-4 py-3 whitespace-nowrap">
                                            {c.label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.length} className="px-4 py-12 text-center text-sm text-slate-500">
                                            Tidak ada data. Coba ubah filter periode atau unit.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map((row, idx) => (
                                        <tr key={idx} className="hover:bg-slate-50">
                                            {columns.map((c) => (
                                                <td key={c.key} className="px-4 py-3 text-slate-800 tabular-nums">
                                                    {row[c.key] ?? '-'}
                                                </td>
                                            ))}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="border-t border-slate-200 px-4 py-3 text-xs text-slate-600 tabular-nums">
                        Total {rows.length} baris data
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
