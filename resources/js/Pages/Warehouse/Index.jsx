import React, { useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Package, Plus, RotateCcw, Search, ShieldCheck, XCircle } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Modal from '../../Components/Modal';
import { StatusBadge } from '../../Components/StatusBadge';

const PART_PLACEHOLDERS = {
    RAM: 'Contoh: DDR4 8GB 3200MHz Kingston',
    SSD: 'Contoh: SSD NVMe M.2 512GB Samsung',
    HDD: 'Contoh: HDD SATA 1TB 7200RPM WD Blue',
    Prosesor: 'Contoh: Intel Core i5-12400',
    Motherboard: 'Contoh: ASUS Prime H610M-K DDR4',
    'Power Supply (PSU)': 'Contoh: PSU 500W 80+ Bronze',
    Baterai: 'Contoh: Baterai Li-Ion 3-Cell ThinkPad',
    'Layar / LCD': 'Contoh: Panel LCD 14 inci FHD IPS',
    Keyboard: 'Contoh: Keyboard Internal US Layout',
    'Kipas / Thermal': 'Contoh: Kipas Heatsink + Thermal Paste',
    'Kartu Jaringan / WiFi': 'Contoh: Intel Wi-Fi 6 AX200 M.2',
    'Kabel / Aksesoris': 'Contoh: Kabel LAN Cat6 5m / Adaptor 65W',
    Lainnya: 'Contoh: Komponen atau suku cadang lainnya',
};

const verificationTone = (status) => {
    if (status === 'disetujui') return 'emerald';
    if (status === 'ditolak') return 'red';
    return 'amber';
};

const oldPartTone = (status) => {
    if (status === 'dikembalikan') return 'emerald';
    if (status === 'belum_dikembalikan') return 'amber';
    return 'slate';
};

export default function WarehouseIndex({
    counts,
    filters,
    rows,
    units,
    availableTickets,
    partCategories,
    oldPartStatuses,
    canVerify,
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [kategori, setKategori] = useState(filters.kategori || 'semua');
    const [unitId, setUnitId] = useState(filters.unit_id || '');
    const [sumber, setSumber] = useState(filters.sumber || 'semua');
    const [createModalOpen, setCreateModalOpen] = useState(false);
    const [verifyTarget, setVerifyTarget] = useState(null);

    const createForm = useForm({
        source_type: availableTickets.length > 0 ? 'tiket' : 'non_tiket',
        ticket_id: availableTickets[0]?.id ?? '',
        unit_id: units[0]?.id ?? '',
        room_name: '',
        category: partCategories[0] || 'RAM',
        part_name: '',
        quantity: 1,
        old_part_status: 'dikembalikan',
        note: '',
    });

    const verifyForm = useForm({
        decision: 'disetujui',
        old_part_status: 'dikembalikan',
        verification_note: '',
    });

    const applyFilters = (overrides = {}) => {
        router.get(
            '/gudang/pengeluaran',
            {
                status: filters.status,
                kategori,
                unit_id: unitId,
                sumber,
                search,
                page: 1,
                ...overrides,
            },
            { preserveState: true, replace: true }
        );
    };

    const openCreateModal = () => {
        createForm.clearErrors();
        createForm.setData({
            source_type: availableTickets.length > 0 ? 'tiket' : 'non_tiket',
            ticket_id: availableTickets[0]?.id ?? '',
            unit_id: units[0]?.id ?? '',
            room_name: '',
            category: partCategories[0] || 'RAM',
            part_name: '',
            quantity: 1,
            old_part_status: 'dikembalikan',
            note: '',
        });
        setCreateModalOpen(true);
    };

    const submitCreate = (e) => {
        e.preventDefault();
        createForm.post('/gudang/pengeluaran', {
            preserveScroll: true,
            onSuccess: () => setCreateModalOpen(false),
        });
    };

    const openVerifyModal = (row, decision = 'disetujui') => {
        verifyForm.clearErrors();
        verifyForm.setData({
            decision,
            old_part_status: row.old_part_status || 'dikembalikan',
            verification_note: '',
        });
        setVerifyTarget(row);
    };

    const submitVerify = (e) => {
        e.preventDefault();
        if (!verifyTarget) return;
        verifyForm.post(`/gudang/pengeluaran/${verifyTarget.id}/verifikasi`, {
            preserveScroll: true,
            onSuccess: () => setVerifyTarget(null),
        });
    };

    const markOldPartReturned = (row) => {
        router.patch(
            `/gudang/pengeluaran/${row.id}/barang-bekas`,
            { old_part_status: 'dikembalikan' },
            { preserveScroll: true }
        );
    };

    const selectedTicket = availableTickets.find((t) => String(t.id) === String(createForm.data.ticket_id));

    const tabs = [
        { key: 'semua', label: 'Semua', count: counts.semua },
        { key: 'menunggu', label: 'Menunggu Verifikasi', count: counts.menunggu },
        { key: 'disetujui', label: 'Disetujui (Sah)', count: counts.disetujui },
        { key: 'ditolak', label: 'Ditolak', count: counts.ditolak },
        { key: 'bekas_belum_kembali', label: 'Bekas Belum Kembali', count: counts.bekas_belum_kembali },
    ];

    return (
        <AppLayout title="Pengeluaran Gudang">
            <div className="space-y-5">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Log Pengeluaran Barang Gudang</h1>
                        <p className="mt-0.5 text-sm text-slate-600">
                            {canVerify
                                ? 'Verifikasi pengajuan barang keluar (RAM, SSD, dll.) dari Teknisi dan pantau status pengembalian barang bekas. Hanya yang disetujui masuk laporan resmi.'
                                : 'Ajukan pencatatan barang keluar dari gudang untuk tiket servis maupun non-tiket. Pengajuan akan diverifikasi Admin sebelum masuk laporan.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        {canVerify && (
                            <Link
                                href="/laporan/gudang"
                                className="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Laporan Gudang
                            </Link>
                        )}
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] transition-colors"
                        >
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            <span>{canVerify ? 'Catat Barang Keluar' : 'Ajukan Barang Keluar'}</span>
                        </button>
                    </div>
                </div>

                {/* KPI Summary Row */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <button
                        type="button"
                        onClick={() => applyFilters({ status: 'menunggu' })}
                        className={`rounded-xl border p-4 text-left transition-colors ${
                            filters.status === 'menunggu'
                                ? 'border-amber-400 bg-amber-50/70'
                                : 'border-slate-200 bg-white hover:border-slate-300'
                        }`}
                    >
                        <p className="text-xs font-semibold uppercase tracking-wide text-amber-800">Menunggu Verifikasi</p>
                        <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{counts.menunggu}</p>
                        <p className="text-xs text-slate-500 mt-0.5">Perlu keputusan Admin</p>
                    </button>

                    <button
                        type="button"
                        onClick={() => applyFilters({ status: 'disetujui' })}
                        className={`rounded-xl border p-4 text-left transition-colors ${
                            filters.status === 'disetujui'
                                ? 'border-emerald-400 bg-emerald-50/60'
                                : 'border-slate-200 bg-white hover:border-slate-300'
                        }`}
                    >
                        <p className="text-xs font-semibold uppercase tracking-wide text-emerald-800">Disetujui (Sah Laporan)</p>
                        <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{counts.disetujui}</p>
                        <p className="text-xs text-slate-500 mt-0.5">Total {counts.total_approved_qty} unit keluar</p>
                    </button>

                    <button
                        type="button"
                        onClick={() => applyFilters({ status: 'bekas_belum_kembali' })}
                        className={`rounded-xl border p-4 text-left transition-colors ${
                            filters.status === 'bekas_belum_kembali'
                                ? 'border-amber-400 bg-amber-50/70'
                                : 'border-slate-200 bg-white hover:border-slate-300'
                        }`}
                    >
                        <p className="text-xs font-semibold uppercase tracking-wide text-slate-600">Bekas Belum Kembali</p>
                        <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{counts.bekas_belum_kembali}</p>
                        <p className="text-xs text-slate-500 mt-0.5">Komponen lama di Satker</p>
                    </button>

                    <button
                        type="button"
                        onClick={() => applyFilters({ status: 'ditolak' })}
                        className={`rounded-xl border p-4 text-left transition-colors ${
                            filters.status === 'ditolak'
                                ? 'border-red-300 bg-red-50/50'
                                : 'border-slate-200 bg-white hover:border-slate-300'
                        }`}
                    >
                        <p className="text-xs font-semibold uppercase tracking-wide text-slate-600">Ditolak</p>
                        <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{counts.ditolak}</p>
                        <p className="text-xs text-slate-500 mt-0.5">Tidak masuk laporan</p>
                    </button>
                </div>

                {/* Filter & Tabs */}
                <div className="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilters();
                        }}
                        className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
                    >
                        <div className="md:col-span-4">
                            <label htmlFor="wh-search" className="block text-xs font-semibold text-slate-600 mb-1">
                                Cari Kode, Barang, Ruangan, atau Tiket
                            </label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                <input
                                    id="wh-search"
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Contoh: DDR4, SSD, GDG/2026, Ruang Kabag..."
                                    className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900"
                                />
                            </div>
                        </div>

                        <div className="md:col-span-2">
                            <label htmlFor="wh-cat" className="block text-xs font-semibold text-slate-600 mb-1">
                                Kategori
                            </label>
                            <select
                                id="wh-cat"
                                value={kategori}
                                onChange={(e) => setKategori(e.target.value)}
                                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="semua">Semua Kategori</option>
                                {partCategories.map((cat) => (
                                    <option key={cat} value={cat}>
                                        {cat}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="md:col-span-2">
                            <label htmlFor="wh-source" className="block text-xs font-semibold text-slate-600 mb-1">
                                Sumber
                            </label>
                            <select
                                id="wh-source"
                                value={sumber}
                                onChange={(e) => setSumber(e.target.value)}
                                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="semua">Semua Sumber</option>
                                <option value="tiket">Terkait Tiket</option>
                                <option value="non_tiket">Non-Tiket</option>
                            </select>
                        </div>

                        <div className="md:col-span-2">
                            <label htmlFor="wh-unit" className="block text-xs font-semibold text-slate-600 mb-1">
                                Satker / Unit
                            </label>
                            <select
                                id="wh-unit"
                                value={unitId}
                                onChange={(e) => setUnitId(e.target.value)}
                                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="">Semua Satker</option>
                                {units.map((u) => (
                                    <option key={u.id} value={u.id}>
                                        {u.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="md:col-span-2">
                            <button
                                type="submit"
                                className="w-full rounded-lg bg-[#991B1B] px-3.5 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D]"
                            >
                                Terapkan
                            </button>
                        </div>
                    </form>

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

                {/* Disbursements Table */}
                <div className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Kode & Waktu</th>
                                    <th className="px-4 py-3">Barang Keluar</th>
                                    <th className="px-4 py-3 text-right">Qty</th>
                                    <th className="px-4 py-3">Satker & Ruangan</th>
                                    <th className="px-4 py-3">Sumber</th>
                                    <th className="px-4 py-3">Barang Bekas</th>
                                    <th className="px-4 py-3">Verifikasi</th>
                                    {canVerify && <th className="px-4 py-3 text-right">Aksi Admin</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={canVerify ? 8 : 7} className="px-4 py-12 text-center text-sm text-slate-500">
                                            <div className="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                                <Package className="h-5 w-5" aria-hidden="true" />
                                            </div>
                                            Belum ada catatan pengeluaran barang gudang pada filter ini.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70 align-top">
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                <p className="font-mono text-xs font-bold text-[#991B1B]">{row.code}</p>
                                                <p className="mt-0.5 text-[11px] text-slate-500 tabular-nums">{row.created_wib}</p>
                                                <p className="mt-0.5 text-[11px] text-slate-600">Oleh: {row.requester_name}</p>
                                            </td>
                                            <td className="px-4 py-3 min-w-[200px]">
                                                <span className="inline-flex rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-800">
                                                    {row.category}
                                                </span>
                                                <p className="mt-1 font-medium text-slate-900">{row.part_name}</p>
                                                {row.note && (
                                                    <p className="mt-0.5 text-xs text-slate-600 line-clamp-2">{row.note}</p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right font-bold text-[#991B1B] tabular-nums whitespace-nowrap">
                                                x{row.quantity}
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <p className="font-semibold text-slate-900">{row.unit_name}</p>
                                                <p className="mt-0.5 text-slate-600">{row.room_name}</p>
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-xs">
                                                {row.ticket_id ? (
                                                    <Link
                                                        href={`/tiket/${row.ticket_id}`}
                                                        className="font-mono font-semibold text-[#991B1B] hover:underline"
                                                    >
                                                        {row.ticket_code}
                                                    </Link>
                                                ) : (
                                                    <span className="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 font-medium text-slate-700">
                                                        Non-Tiket
                                                    </span>
                                                )}
                                                {row.ticket_device && (
                                                    <p className="mt-0.5 text-[11px] text-slate-500 max-w-[140px] truncate">
                                                        {row.ticket_device}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                <StatusBadge
                                                    label={row.old_part_status_label}
                                                    tone={oldPartTone(row.old_part_status)}
                                                />
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <StatusBadge
                                                    label={row.verification_status_label}
                                                    tone={verificationTone(row.verification_status)}
                                                />
                                                {row.verified_wib && (
                                                    <p className="mt-1 text-[11px] text-slate-500">
                                                        {row.verifier_name}
                                                    </p>
                                                )}
                                                {row.verification_note && (
                                                    <p className="mt-0.5 text-[11px] text-slate-600 max-w-[180px]">
                                                        {row.verification_note}
                                                    </p>
                                                )}
                                            </td>
                                            {canVerify && (
                                                <td className="px-4 py-3 text-right whitespace-nowrap">
                                                    {row.verification_status === 'menunggu' ? (
                                                        <div className="inline-flex items-center gap-1.5">
                                                            <button
                                                                type="button"
                                                                onClick={() => openVerifyModal(row, 'disetujui')}
                                                                className="inline-flex h-9 items-center gap-1 rounded-lg bg-emerald-700 px-2.5 text-xs font-semibold text-white hover:bg-emerald-800"
                                                            >
                                                                <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Setujui</span>
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => openVerifyModal(row, 'ditolak')}
                                                                className="inline-flex h-9 items-center gap-1 rounded-lg border border-red-300 bg-white px-2.5 text-xs font-semibold text-[#991B1B] hover:bg-red-50"
                                                            >
                                                                <XCircle className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>Tolak</span>
                                                            </button>
                                                        </div>
                                                    ) : row.verification_status === 'disetujui' && row.old_part_status === 'belum_dikembalikan' ? (
                                                        <button
                                                            type="button"
                                                            onClick={() => markOldPartReturned(row)}
                                                            className="inline-flex h-9 items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-2.5 text-xs font-semibold text-amber-900 hover:bg-amber-100"
                                                        >
                                                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                                                            <span>Tandai Bekas Kembali</span>
                                                        </button>
                                                    ) : (
                                                        <span className="text-xs text-slate-400">Selesai</span>
                                                    )}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {rows.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                            <p className="tabular-nums">
                                Menampilkan {rows.from || 0} sampai {rows.to || 0} dari {rows.total} catatan
                            </p>
                            <nav aria-label="Navigasi halaman pengeluaran gudang" className="flex items-center gap-1">
                                {rows.links.map((link, idx) =>
                                    link.url ? (
                                        <Link
                                            key={idx}
                                            href={link.url}
                                            preserveScroll
                                            className={`rounded-md border px-2.5 py-1.5 text-xs font-medium ${
                                                link.active
                                                    ? 'border-[#991B1B] bg-[#991B1B] text-white'
                                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ) : (
                                        <span
                                            key={idx}
                                            className="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-400"
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    )
                                )}
                            </nav>
                        </div>
                    )}
                </div>
            </div>

            {/* Create / Request Disbursement Modal */}
            <Modal
                open={createModalOpen}
                onClose={() => setCreateModalOpen(false)}
                title={canVerify ? 'Catat Pengeluaran Barang Gudang' : 'Ajukan Pengeluaran Barang Gudang'}
                subtitle={
                    canVerify
                        ? 'Input langsung oleh Admin otomatis berstatus Disetujui dan sah masuk laporan.'
                        : 'Pengajuan Anda akan diteruskan ke Admin untuk diverifikasi agar sah masuk laporan gudang.'
                }
                maxWidth="max-w-xl"
            >
                <form onSubmit={submitCreate} className="space-y-4">
                    {/* Source Toggle */}
                    <fieldset>
                        <legend className="text-xs font-semibold uppercase tracking-wide text-slate-600 mb-2">
                            Sumber Pengeluaran
                        </legend>
                        <div className="grid grid-cols-2 gap-2.5">
                            <label
                                className={`flex min-h-[44px] items-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium cursor-pointer ${
                                    createForm.data.source_type === 'tiket'
                                        ? 'border-[#991B1B] bg-red-50/50 text-[#991B1B]'
                                        : 'border-slate-300 bg-white text-slate-700'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="source_type"
                                    value="tiket"
                                    checked={createForm.data.source_type === 'tiket'}
                                    onChange={() => createForm.setData('source_type', 'tiket')}
                                    className="accent-[#991B1B]"
                                />
                                <span>Terkait Tiket Servis</span>
                            </label>
                            <label
                                className={`flex min-h-[44px] items-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium cursor-pointer ${
                                    createForm.data.source_type === 'non_tiket'
                                        ? 'border-[#991B1B] bg-red-50/50 text-[#991B1B]'
                                        : 'border-slate-300 bg-white text-slate-700'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="source_type"
                                    value="non_tiket"
                                    checked={createForm.data.source_type === 'non_tiket'}
                                    onChange={() => createForm.setData('source_type', 'non_tiket')}
                                    className="accent-[#991B1B]"
                                />
                                <span>Non-Tiket / Tanpa Tiket</span>
                            </label>
                        </div>
                    </fieldset>

                    {createForm.data.source_type === 'tiket' ? (
                        <div>
                            <label htmlFor="wh-ticket" className="block text-sm font-medium text-slate-700">
                                Pilih Tiket Servis <span className="text-[#991B1B]">*</span>
                            </label>
                            <select
                                id="wh-ticket"
                                required
                                value={createForm.data.ticket_id}
                                onChange={(e) => createForm.setData('ticket_id', e.target.value)}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                <option value="">Pilih tiket aktif</option>
                                {availableTickets.map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                            {selectedTicket && (
                                <p className="mt-1 text-xs text-slate-600">
                                    Satker & Ruangan otomatis: <strong>{selectedTicket.unit_name}</strong> · {selectedTicket.room_name}
                                </p>
                            )}
                            {createForm.errors.ticket_id && (
                                <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.ticket_id}</p>
                            )}
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label htmlFor="wh-unit-select" className="block text-sm font-medium text-slate-700">
                                    Satker / Unit Penerima <span className="text-[#991B1B]">*</span>
                                </label>
                                <select
                                    id="wh-unit-select"
                                    required
                                    value={createForm.data.unit_id}
                                    onChange={(e) => createForm.setData('unit_id', e.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                >
                                    <option value="">Pilih Satker</option>
                                    {units.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.name}
                                        </option>
                                    ))}
                                </select>
                                {createForm.errors.unit_id && (
                                    <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.unit_id}</p>
                                )}
                            </div>
                            <div>
                                <label htmlFor="wh-room-input" className="block text-sm font-medium text-slate-700">
                                    Ruangan <span className="text-[#991B1B]">*</span>
                                </label>
                                <input
                                    id="wh-room-input"
                                    type="text"
                                    required
                                    value={createForm.data.room_name}
                                    onChange={(e) => createForm.setData('room_name', e.target.value)}
                                    placeholder="Contoh: Ruang Rapat Lantai 2"
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                />
                                {createForm.errors.room_name && (
                                    <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.room_name}</p>
                                )}
                            </div>
                        </div>
                    )}

                    <div className="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div className="sm:col-span-5">
                            <label htmlFor="wh-category" className="block text-sm font-medium text-slate-700">
                                Kategori Barang <span className="text-[#991B1B]">*</span>
                            </label>
                            <select
                                id="wh-category"
                                required
                                value={createForm.data.category}
                                onChange={(e) => createForm.setData('category', e.target.value)}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            >
                                {partCategories.map((cat) => (
                                    <option key={cat} value={cat}>
                                        {cat}
                                    </option>
                                ))}
                            </select>
                            {createForm.errors.category && (
                                <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.category}</p>
                            )}
                        </div>

                        <div className="sm:col-span-5">
                            <label htmlFor="wh-part-name" className="block text-sm font-medium text-slate-700">
                                Nama / Spesifikasi Barang <span className="text-[#991B1B]">*</span>
                            </label>
                            <input
                                id="wh-part-name"
                                type="text"
                                required
                                value={createForm.data.part_name}
                                onChange={(e) => createForm.setData('part_name', e.target.value)}
                                placeholder={PART_PLACEHOLDERS[createForm.data.category] || 'Tulis spesifikasi barang'}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            />
                            {createForm.errors.part_name && (
                                <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.part_name}</p>
                            )}
                        </div>

                        <div className="sm:col-span-2">
                            <label htmlFor="wh-qty" className="block text-sm font-medium text-slate-700">
                                Jumlah <span className="text-[#991B1B]">*</span>
                            </label>
                            <input
                                id="wh-qty"
                                type="number"
                                min={1}
                                max={99}
                                required
                                value={createForm.data.quantity}
                                onChange={(e) => createForm.setData('quantity', Number(e.target.value) || 1)}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-center text-sm font-semibold tabular-nums"
                            />
                            {createForm.errors.quantity && (
                                <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.quantity}</p>
                            )}
                        </div>
                    </div>

                    <div>
                        <label htmlFor="wh-old-part" className="block text-sm font-medium text-slate-700">
                            Status Komponen Bekas / Rusak <span className="text-[#991B1B]">*</span>
                        </label>
                        <select
                            id="wh-old-part"
                            required
                            value={createForm.data.old_part_status}
                            onChange={(e) => createForm.setData('old_part_status', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        >
                            {oldPartStatuses.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                        {createForm.errors.old_part_status && (
                            <p className="mt-1 text-xs text-[#991B1B]">{createForm.errors.old_part_status}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="wh-note" className="block text-sm font-medium text-slate-700">
                            Catatan (opsional)
                        </label>
                        <textarea
                            id="wh-note"
                            rows={2}
                            value={createForm.data.note}
                            onChange={(e) => createForm.setData('note', e.target.value)}
                            placeholder="Contoh: Penggantian RAM error pada PC meja staf."
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        />
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            onClick={() => setCreateModalOpen(false)}
                            className="min-h-[44px] rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={createForm.processing}
                            className="min-h-[44px] rounded-lg bg-[#991B1B] px-5 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {createForm.processing
                                ? 'Menyimpan...'
                                : canVerify
                                    ? 'Simpan & Sahkan'
                                    : 'Kirim Pengajuan'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Admin Verify Modal */}
            <Modal
                open={verifyTarget !== null}
                onClose={() => setVerifyTarget(null)}
                title={verifyForm.data.decision === 'disetujui' ? 'Setujui Pengeluaran Gudang' : 'Tolak Pengajuan Gudang'}
                subtitle={verifyTarget ? `${verifyTarget.code} — ${verifyTarget.category}: ${verifyTarget.part_name} (x${verifyTarget.quantity})` : null}
            >
                {verifyTarget && (
                    <form onSubmit={submitVerify} className="space-y-4">
                        <div className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs space-y-1">
                            <p><span className="text-slate-500">Satker / Ruangan:</span> <strong className="text-slate-900">{verifyTarget.unit_name} — {verifyTarget.room_name}</strong></p>
                            <p><span className="text-slate-500">Pengaju:</span> <strong className="text-slate-900">{verifyTarget.requester_name}</strong></p>
                            {verifyTarget.note && <p><span className="text-slate-500">Catatan Pengaju:</span> {verifyTarget.note}</p>}
                        </div>

                        {verifyForm.data.decision === 'disetujui' && (
                            <div>
                                <label htmlFor="verify-old-part" className="block text-sm font-medium text-slate-700">
                                    Konfirmasi Status Barang Bekas / Rusak
                                </label>
                                <select
                                    id="verify-old-part"
                                    value={verifyForm.data.old_part_status}
                                    onChange={(e) => verifyForm.setData('old_part_status', e.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                >
                                    {oldPartStatuses.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        <div>
                            <label htmlFor="verify-note" className="block text-sm font-medium text-slate-700">
                                Catatan Verifikasi {verifyForm.data.decision === 'ditolak' && <span className="text-[#991B1B]">*</span>}
                            </label>
                            <textarea
                                id="verify-note"
                                rows={3}
                                required={verifyForm.data.decision === 'ditolak'}
                                value={verifyForm.data.verification_note}
                                onChange={(e) => verifyForm.setData('verification_note', e.target.value)}
                                placeholder={
                                    verifyForm.data.decision === 'ditolak'
                                        ? 'Wajib jelaskan alasan penolakan...'
                                        : 'Opsional: catatan pemeriksaan fisik/gudang'
                                }
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            />
                            {verifyForm.errors.verification_note && (
                                <p className="mt-1 text-xs text-[#991B1B]">{verifyForm.errors.verification_note}</p>
                            )}
                        </div>

                        <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                            <button
                                type="button"
                                onClick={() => setVerifyTarget(null)}
                                className="min-h-[44px] rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={verifyForm.processing}
                                className={`inline-flex min-h-[44px] items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60 ${
                                    verifyForm.data.decision === 'disetujui'
                                        ? 'bg-emerald-700 hover:bg-emerald-800'
                                        : 'bg-[#991B1B] hover:bg-[#7F1D1D]'
                                }`}
                            >
                                <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                                <span>
                                    {verifyForm.processing
                                        ? 'Memproses...'
                                        : verifyForm.data.decision === 'disetujui'
                                            ? 'Setujui & Sahkan'
                                            : 'Tolak Pengajuan'}
                                </span>
                            </button>
                        </div>
                    </form>
                )}
            </Modal>
        </AppLayout>
    );
}
