import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { PriorityBadge, SlaBadge, StatusBadge } from '../../Components/StatusBadge';

export default function TicketIndex({ kpis, tabCounts, filters, damageTypes, tickets, canCreate }) {
    const [search, setSearch] = useState(filters.search || '');
    const [prioritas, setPrioritas] = useState(filters.prioritas || 'semua');
    const [kategori, setKategori] = useState(filters.kategori || 'semua');
    const [selectedId, setSelectedId] = useState(tickets.data[0]?.id ?? null);

    const selected = tickets.data.find((t) => t.id === selectedId) || tickets.data[0] || null;

    const applyFilters = (overrides = {}) => {
        router.get(
            '/tiket',
            {
                search,
                prioritas,
                kategori,
                status: filters.status,
                page: 1,
                ...overrides,
            },
            { preserveState: true, replace: true }
        );
    };

    const tabs = [
        { key: 'semua', label: 'Semua Tiket', count: tabCounts.semua },
        { key: 'dibuat', label: 'Diajukan', count: tabCounts.dibuat },
        { key: 'proses', label: 'Proses', count: tabCounts.proses },
        { key: 'menunggu', label: 'Menunggu Sparepart', count: tabCounts.menunggu },
        { key: 'selesai', label: 'Selesai', count: tabCounts.selesai },
        { key: 'terlambat', label: 'Terlambat', count: tabCounts.terlambat },
    ];

    return (
        <AppLayout title="Tiket Servis">
            <div className="space-y-5">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Manajemen Tiket Servis</h1>
                        <p className="mt-0.5 text-sm text-slate-600">
                            Kelola permintaan perbaikan perangkat keras dari pengajuan hingga serah terima.
                        </p>
                    </div>
                    {canCreate && (
                        <Link
                            href="/tiket/buat"
                            className="inline-flex items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#7F1D1D] transition-colors shrink-0"
                        >
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            <span>Buat Tiket Baru</span>
                        </Link>
                    )}
                </div>

                {/* 6 KPI Summary Row */}
                <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
                    {[
                        { label: 'Total Tiket', value: kpis.total, note: 'Total masuk' },
                        { label: 'Tiket Selesai', value: kpis.completed, note: 'Terselesaikan' },
                        { label: 'Tiket Proses', value: kpis.in_progress, note: 'Sedang berjalan' },
                        { label: 'Terlambat', value: kpis.overdue, note: 'Lewat SLA' },
                        { label: 'Rerata Resolusi', value: kpis.avg_resolution_hours !== null ? `${kpis.avg_resolution_hours} jam` : '-', note: 'Tiket selesai' },
                        { label: 'Kepuasan', value: kpis.avg_rating !== null ? `${kpis.avg_rating} / 5` : '-', note: 'Rata-rata rating' },
                    ].map((card) => (
                        <div key={card.label} className="rounded-xl border border-slate-200 bg-white p-3.5">
                            <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-600">{card.label}</p>
                            <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{card.value}</p>
                            <p className="text-xs text-slate-500 mt-0.5">{card.note}</p>
                        </div>
                    ))}
                </div>

                {/* Filter Bar */}
                <div className="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilters();
                        }}
                        className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
                    >
                        <div className="md:col-span-5">
                            <label htmlFor="ticket-search" className="block text-xs font-semibold text-slate-600 mb-1">
                                Cari Tiket (Kode, Judul, Perangkat, Pelapor, Ruangan)
                            </label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                <input
                                    id="ticket-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Ketik kode tiket, nama pelapor, ruangan, atau perangkat..."
                                    className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900"
                                />
                            </div>
                        </div>

                        <div className="md:col-span-2">
                            <label htmlFor="filter-prioritas" className="block text-xs font-semibold text-slate-600 mb-1">
                                Prioritas
                            </label>
                            <select
                                id="filter-prioritas"
                                value={prioritas}
                                onChange={(e) => setPrioritas(e.target.value)}
                                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="semua">Semua Prioritas</option>
                                <option value="Kritis">Kritis</option>
                                <option value="Tinggi">Tinggi</option>
                                <option value="Sedang">Sedang</option>
                                <option value="Rendah">Rendah</option>
                            </select>
                        </div>

                        <div className="md:col-span-3">
                            <label htmlFor="filter-kategori" className="block text-xs font-semibold text-slate-600 mb-1">
                                Kategori Kerusakan
                            </label>
                            <select
                                id="filter-kategori"
                                value={kategori}
                                onChange={(e) => setKategori(e.target.value)}
                                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="semua">Semua Kategori</option>
                                {damageTypes.map((dt) => (
                                    <option key={dt.id} value={dt.id}>
                                        {dt.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="md:col-span-2 flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 rounded-lg bg-[#991B1B] px-3.5 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D]"
                            >
                                Terapkan
                            </button>
                        </div>
                    </form>

                    {/* Status Tabs */}
                    <div className="flex flex-wrap gap-1.5 border-t border-slate-100 pt-3">
                        {tabs.map((tab) => {
                            const active = filters.status === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => applyFilters({ status: tab.key })}
                                    className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors ${
                                        active
                                            ? 'bg-[#991B1B] text-white'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    }`}
                                >
                                    <span>{tab.label}</span>
                                    <span className={`rounded px-1.5 py-0.5 text-[11px] tabular-nums ${active ? 'bg-white/20 text-white' : 'bg-white text-slate-700'}`}>
                                        {tab.count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                {/* Split View: Table + Quick Detail Preview */}
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                    <div className="xl:col-span-8 rounded-xl border border-slate-200 bg-white overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                    <tr>
                                        <th className="px-4 py-3">Tiket</th>
                                        <th className="px-4 py-3">Judul & Perangkat</th>
                                        <th className="px-4 py-3">Pelapor & Ruangan</th>
                                        <th className="px-4 py-3">Prioritas</th>
                                        <th className="px-4 py-3">Status</th>
                                        <th className="px-4 py-3">Teknisi</th>
                                        <th className="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {tickets.data.length === 0 ? (
                                        <tr>
                                            <td colSpan={7} className="px-4 py-12 text-center text-sm text-slate-500">
                                                Belum ada tiket yang cocok dengan filter yang dipilih.
                                            </td>
                                        </tr>
                                    ) : (
                                        tickets.data.map((t) => {
                                            const isSelected = selected?.id === t.id;
                                            return (
                                                <tr
                                                    key={t.id}
                                                    onClick={() => setSelectedId(t.id)}
                                                    className={`cursor-pointer transition-colors ${
                                                        isSelected ? 'bg-red-50/40' : 'hover:bg-slate-50'
                                                    }`}
                                                >
                                                    <td className="px-4 py-3 font-mono text-xs font-semibold text-[#991B1B] whitespace-nowrap">
                                                        {t.code}
                                                    </td>
                                                    <td className="px-4 py-3 min-w-[200px]">
                                                        <p className="font-medium text-slate-900">{t.title}</p>
                                                        <p className="text-xs text-slate-500">{t.device_name}</p>
                                                    </td>
                                                    <td className="px-4 py-3 text-xs text-slate-700">
                                                        <p className="font-medium text-slate-900">
                                                            {t.reporter_name} ({t.requester_position})
                                                        </p>
                                                        <p className="text-slate-500">
                                                            {t.room_name} · {t.unit_name}
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <PriorityBadge priority={t.priority} />
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <StatusBadge label={t.status_name} tone={t.status_color} />
                                                    </td>
                                                    <td className="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                                                        {t.technician_name}
                                                    </td>
                                                    <td className="px-4 py-3 text-right whitespace-nowrap">
                                                        <Link
                                                            href={`/tiket/${t.id}`}
                                                            onClick={(e) => e.stopPropagation()}
                                                            className="text-xs font-semibold text-[#991B1B] hover:underline"
                                                        >
                                                            Detail
                                                        </Link>
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Preview Panel */}
                    <aside className="xl:col-span-4 rounded-xl border border-slate-200 bg-white p-5">
                        {!selected ? (
                            <p className="py-10 text-center text-sm text-slate-500">
                                Pilih tiket pada tabel untuk melihat ringkasan detail.
                            </p>
                        ) : (
                            <div className="space-y-4">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-xs font-mono font-semibold text-[#991B1B]">{selected.code}</p>
                                        <h2 className="mt-1 text-base font-bold text-slate-900">{selected.title}</h2>
                                        <p className="text-xs text-slate-500 mt-0.5">Dibuat: {selected.created_at_wib}</p>
                                    </div>
                                    <StatusBadge label={selected.status_name} tone={selected.status_color} />
                                </div>

                                <dl className="grid grid-cols-2 gap-y-2.5 gap-x-3 border-y border-slate-100 py-3.5 text-xs">
                                    <div>
                                        <dt className="text-slate-500">Pelapor (Jabatan)</dt>
                                        <dd className="font-medium text-slate-900 mt-0.5">
                                            {selected.reporter_name} ({selected.requester_position})
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Satker / Ruangan</dt>
                                        <dd className="font-medium text-slate-900 mt-0.5">
                                            {selected.room_name} · {selected.unit_name}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Perangkat</dt>
                                        <dd className="font-medium text-slate-900 mt-0.5">{selected.device_name}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Teknisi</dt>
                                        <dd className="font-medium text-slate-900 mt-0.5">{selected.technician_name}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">SLA Target</dt>
                                        <dd className="font-medium text-slate-900 mt-0.5 tabular-nums">{selected.sla_due_wib}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-slate-500">Status SLA</dt>
                                        <dd className="mt-0.5"><SlaBadge state={selected.sla_state} /></dd>
                                    </div>
                                </dl>

                                <div>
                                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Deskripsi</p>
                                    <p className="mt-1 text-sm text-slate-700 leading-relaxed">{selected.description}</p>
                                </div>

                                <div>
                                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Aktivitas Terbaru</p>
                                    <ul className="mt-2 space-y-2">
                                        {selected.recent_logs.map((log) => (
                                            <li key={log.id} className="text-xs border-l-2 border-slate-200 pl-3">
                                                <p className="text-slate-800">{log.note}</p>
                                                <p className="text-slate-500 mt-0.5">{log.created_wib}</p>
                                            </li>
                                        ))}
                                    </ul>
                                </div>

                                <Link
                                    href={`/tiket/${selected.id}`}
                                    className="block w-full rounded-lg bg-[#991B1B] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#7F1D1D]"
                                >
                                    Buka Detail Tiket
                                </Link>
                            </div>
                        )}
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
