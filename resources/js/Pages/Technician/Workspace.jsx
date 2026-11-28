import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    Camera,
    CheckCircle2,
    Clock,
    ExternalLink,
    Loader2,
    MapPin,
    Package,
    Play,
    Search,
    Wrench,
} from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Modal from '../../Components/Modal';
import { PriorityBadge, SlaBadge, StatusBadge } from '../../Components/StatusBadge';

export default function TechnicianWorkspace({
    technician,
    isTechnicianRole,
    counts,
    filters,
    tickets,
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [isLoading, setIsLoading] = useState(false);
    const [startingTicketId, setStartingTicketId] = useState(null);
    const [previewPhoto, setPreviewPhoto] = useState(null);

    const applyFilter = (overrides = {}) => {
        router.get(
            '/teknisi',
            {
                status: filters.status,
                search,
                page: 1,
                ...overrides,
            },
            {
                preserveState: true,
                replace: true,
                onStart: () => setIsLoading(true),
                onFinish: () => setIsLoading(false),
            }
        );
    };

    const handleStartWork = (ticketId) => {
        setStartingTicketId(ticketId);
        router.post(
            `/teknisi/tiket/${ticketId}/mulai`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setStartingTicketId(null),
            }
        );
    };

    const tabs = [
        { key: 'aktif', label: 'Aktif', count: counts.siap_dikerjakan + counts.dikerjakan },
        { key: 'siap_dikerjakan', label: 'Siap Dikerjakan', count: counts.siap_dikerjakan },
        { key: 'dikerjakan', label: 'Dikerjakan', count: counts.dikerjakan },
        { key: 'selesai', label: 'Riwayat Selesai', count: counts.selesai },
    ];

    const summaryCards = [
        {
            key: 'siap_dikerjakan',
            label: 'Siap Dikerjakan',
            value: counts.siap_dikerjakan,
            note: 'Menunggu dimulai',
            accent: 'text-slate-900',
        },
        {
            key: 'dikerjakan',
            label: 'Dalam Pengerjaan',
            value: counts.dikerjakan,
            note: 'Siap setor foto bukti',
            accent: 'text-[#991B1B]',
        },
        {
            key: 'selesai',
            label: 'Selesai Disetor',
            value: counts.selesai,
            note: 'Serah terima / selesai',
            accent: 'text-emerald-800',
        },
    ];

    return (
        <AppLayout title="Workspace Teknisi">
            <div className="space-y-5">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <h1 className="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                            Workspace Teknisi
                        </h1>
                        <p className="mt-0.5 text-sm text-slate-600">
                            {isTechnicianRole && technician
                                ? `${technician.name} (${technician.skills || 'Teknisi Perangkat Keras'}). Tugas diurutkan dari prioritas jabatan tertinggi (Kritis → Rendah).`
                                : 'Pantau antrean pengerjaan teknisi, setor foto bukti selesai, dan ajukan pencatatan barang keluar gudang.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        <Link
                            href="/gudang/pengeluaran"
                            className="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-900 transition-colors hover:bg-amber-100"
                        >
                            <Package className="h-4 w-4" aria-hidden="true" />
                            <span>Pengeluaran Gudang</span>
                        </Link>
                        <Link
                            href="/tiket"
                            className="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            <span>Lihat Semua Tiket</span>
                        </Link>
                    </div>
                </div>

                {/* 3 KPI Summary Buttons */}
                <div className="grid grid-cols-3 gap-2.5 sm:gap-4">
                    {summaryCards.map((card) => {
                        const active = filters.status === card.key;
                        return (
                            <button
                                key={card.key}
                                type="button"
                                onClick={() => applyFilter({ status: card.key })}
                                className={`min-h-[84px] rounded-xl border p-3 sm:p-4 text-left transition-all duration-150 active:scale-[0.99] ${
                                    active
                                        ? 'border-[#991B1B] bg-red-50/40'
                                        : 'border-slate-200 bg-white hover:border-slate-300'
                                }`}
                            >
                                <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-600 leading-tight">
                                    {card.label}
                                </p>
                                <p className={`mt-1.5 text-2xl sm:text-3xl font-bold tabular-nums ${card.accent}`}>
                                    {card.value}
                                </p>
                                <p className="mt-0.5 hidden sm:block text-xs text-slate-500">{card.note}</p>
                            </button>
                        );
                    })}
                </div>

                {/* Filter Tabs + Search Bar */}
                <section
                    aria-label="Filter daftar tugas teknisi"
                    className="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 space-y-3"
                >
                    <div className="flex flex-wrap gap-1.5">
                        {tabs.map((tab) => {
                            const active = filters.status === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => applyFilter({ status: tab.key })}
                                    className={`inline-flex min-h-[44px] items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition-all duration-150 active:scale-[0.98] ${
                                        active
                                            ? 'bg-[#991B1B] text-white shadow-xs'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    }`}
                                >
                                    <span>{tab.label}</span>
                                    <span
                                        className={`rounded-md px-1.5 py-0.5 text-[11px] tabular-nums ${
                                            active ? 'bg-white/20 text-white' : 'bg-white text-slate-700'
                                        }`}
                                    >
                                        {tab.count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter();
                        }}
                        className="flex items-center gap-2"
                    >
                        <div className="relative flex-1">
                            <label htmlFor="tech-search" className="sr-only">
                                Cari kode tiket, perangkat, pelapor, atau ruangan
                            </label>
                            <Search
                                className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                aria-hidden="true"
                            />
                            <input
                                id="tech-search"
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari kode tiket, nama perangkat, pelapor, satker, atau ruangan..."
                                className="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={isLoading}
                            className="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#7F1D1D] disabled:opacity-60 shrink-0"
                        >
                            {isLoading ? (
                                <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <span>Cari</span>
                            )}
                        </button>
                    </form>
                </section>

                {/* Task Cards Grid */}
                <section aria-label="Daftar pekerjaan teknisi" aria-busy={isLoading}>
                    {isLoading ? (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4" role="status" aria-label="Memuat daftar tugas">
                            {[1, 2, 3, 4].map((n) => (
                                <div key={n} className="rounded-xl border border-slate-200 bg-white p-5 space-y-3 animate-pulse">
                                    <div className="h-4 w-1/3 rounded bg-slate-200" />
                                    <div className="h-5 w-3/4 rounded bg-slate-200" />
                                    <div className="h-4 w-1/2 rounded bg-slate-100" />
                                    <div className="h-11 w-full rounded-lg bg-slate-100" />
                                </div>
                            ))}
                        </div>
                    ) : tickets.data.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                <Wrench className="h-5 w-5" aria-hidden="true" />
                            </div>
                            <h2 className="mt-3 text-base font-semibold text-slate-900">
                                Belum ada tugas pada kategori ini
                            </h2>
                            <p className="mt-1 text-sm text-slate-600 max-w-md mx-auto">
                                {filters.search
                                    ? `Tidak ditemukan tiket yang cocok dengan pencarian "${filters.search}".`
                                    : 'Tugas baru akan muncul di sini setelah Admin menugaskan tiket kepada teknisi.'}
                            </p>
                            {(filters.search || filters.status !== 'aktif') && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('');
                                        applyFilter({ status: 'aktif', search: '' });
                                    }}
                                    className="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    Tampilkan Tugas Aktif
                                </button>
                            )}
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {tickets.data.map((ticket) => {
                                const isStarting = startingTicketId === ticket.id;
                                return (
                                    <article
                                        key={ticket.id}
                                        className="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5 transition-colors hover:border-slate-300"
                                    >
                                        <div className="space-y-3">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <span className="font-mono text-xs font-bold text-[#991B1B] tabular-nums">
                                                    {ticket.code}
                                                </span>
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <PriorityBadge priority={ticket.priority} />
                                                    <StatusBadge label={ticket.status_name} tone={ticket.status_color} />
                                                    <SlaBadge state={ticket.sla_state} />
                                                </div>
                                            </div>

                                            <div>
                                                <h2 className="text-base font-bold text-slate-900 leading-snug">
                                                    {ticket.device_name}
                                                </h2>
                                                <p className="mt-0.5 text-sm text-slate-700 leading-relaxed">
                                                    {ticket.title}
                                                </p>
                                            </div>

                                            <dl className="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2 border-y border-slate-100 py-3 text-xs">
                                                <div className="flex items-start gap-1.5">
                                                    <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                                                    <div className="min-w-0">
                                                        <dt className="text-slate-500">Ruangan / Satker</dt>
                                                        <dd className="font-medium text-slate-800 truncate">
                                                            {ticket.room_name} ({ticket.unit_name})
                                                        </dd>
                                                    </div>
                                                </div>
                                                <div className="flex items-start gap-1.5">
                                                    <Clock className="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                                                    <div className="min-w-0">
                                                        <dt className="text-slate-500">Target SLA</dt>
                                                        <dd className="font-medium text-slate-800 tabular-nums">
                                                            {ticket.sla_due_wib}
                                                        </dd>
                                                    </div>
                                                </div>
                                                <div>
                                                    <dt className="text-slate-500">Pelapor (Jabatan)</dt>
                                                    <dd className="font-medium text-slate-800">
                                                        {ticket.reporter_name} ({ticket.requester_position})
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-slate-500">
                                                        {isTechnicianRole ? 'Kategori Kerusakan' : 'Teknisi'}
                                                    </dt>
                                                    <dd className="font-medium text-slate-800 truncate">
                                                        {isTechnicianRole ? ticket.category_display : ticket.technician_name}
                                                    </dd>
                                                </div>
                                            </dl>

                                            {(ticket.proof_photos.length > 0 || ticket.disbursements.length > 0) && (
                                                <div className="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                                                    {ticket.proof_photos.length > 0 && (
                                                        <div>
                                                            <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-600 flex items-center gap-1.5">
                                                                <CheckCircle2 className="h-3.5 w-3.5 text-emerald-700" aria-hidden="true" />
                                                                <span>Foto Bukti ({ticket.proof_count})</span>
                                                            </p>
                                                            <div className="mt-2 flex flex-wrap gap-2">
                                                                {ticket.proof_photos.map((photo) => (
                                                                    <button
                                                                        key={photo.id}
                                                                        type="button"
                                                                        onClick={() => setPreviewPhoto(photo)}
                                                                        aria-label={`Lihat foto bukti ${photo.original_name}`}
                                                                        className="overflow-hidden rounded-lg border border-slate-200 bg-white transition-transform duration-150 hover:scale-[1.02]"
                                                                    >
                                                                        <img
                                                                            src={photo.url}
                                                                            alt={`Bukti servis ${ticket.code}: ${photo.original_name}`}
                                                                            width={80}
                                                                            height={60}
                                                                            loading="lazy"
                                                                            className="h-[60px] w-20 object-cover"
                                                                        />
                                                                    </button>
                                                                ))}
                                                            </div>
                                                        </div>
                                                    )}

                                                    {ticket.disbursements.length > 0 && (
                                                        <div>
                                                            <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-600 flex items-center gap-1.5">
                                                                <Package className="h-3.5 w-3.5 text-amber-700" aria-hidden="true" />
                                                                <span>Barang Keluar Gudang ({ticket.disbursements.length})</span>
                                                            </p>
                                                            <ul className="mt-1.5 flex flex-wrap gap-1.5">
                                                                {ticket.disbursements.map((part) => (
                                                                    <li
                                                                        key={part.id}
                                                                        className="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-slate-800"
                                                                    >
                                                                        <span className="font-semibold text-slate-900">{part.category}:</span>
                                                                        <span className="truncate max-w-[140px]">{part.part_name}</span>
                                                                        <span className="font-semibold text-[#991B1B] tabular-nums">
                                                                            x{part.quantity}
                                                                        </span>
                                                                        <span
                                                                            className={`rounded px-1 text-[10px] font-semibold ${
                                                                                part.verification_status === 'disetujui'
                                                                                    ? 'bg-emerald-100 text-emerald-800'
                                                                                    : part.verification_status === 'ditolak'
                                                                                        ? 'bg-red-100 text-red-800'
                                                                                        : 'bg-amber-100 text-amber-900'
                                                                            }`}
                                                                        >
                                                                            {part.verification_status === 'disetujui'
                                                                                ? 'Sah'
                                                                                : part.verification_status === 'ditolak'
                                                                                    ? 'Ditolak'
                                                                                    : 'Menunggu'}
                                                                        </span>
                                                                    </li>
                                                                ))}
                                                            </ul>
                                                        </div>
                                                    )}
                                                </div>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2 pt-1">
                                            {ticket.can_start && (
                                                <button
                                                    type="button"
                                                    disabled={isStarting}
                                                    onClick={() => handleStartWork(ticket.id)}
                                                    className="inline-flex flex-1 min-h-[44px] items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-[#7F1D1D] active:scale-[0.98] disabled:opacity-60"
                                                >
                                                    {isStarting ? (
                                                        <>
                                                            <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                                            <span>Memproses...</span>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <Play className="h-4 w-4" aria-hidden="true" />
                                                            <span>
                                                                {ticket.status_slug === 'menunggu_sparepart'
                                                                    ? 'Lanjut Perbaikan'
                                                                    : 'Mulai Kerjakan'}
                                                            </span>
                                                        </>
                                                    )}
                                                </button>
                                            )}

                                            {ticket.can_complete && (
                                                <Link
                                                    href={`/teknisi/tiket/${ticket.id}/selesai`}
                                                    className="inline-flex flex-1 min-h-[44px] items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-[#7F1D1D] active:scale-[0.98]"
                                                >
                                                    <Camera className="h-4 w-4" aria-hidden="true" />
                                                    <span>Setor Foto & Selesai</span>
                                                </Link>
                                            )}

                                            <Link
                                                href={`/tiket/${ticket.id}`}
                                                className={`inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 ${
                                                    !ticket.can_start && !ticket.can_complete ? 'flex-1' : ''
                                                }`}
                                            >
                                                <span>Detail</span>
                                            </Link>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    )}

                    {/* Pagination */}
                    {tickets.last_page > 1 && (
                        <nav
                            aria-label="Navigasi halaman tugas teknisi"
                            className="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600"
                        >
                            <p className="tabular-nums">
                                Menampilkan {tickets.from || 0} sampai {tickets.to || 0} dari {tickets.total} tugas
                            </p>
                            <div className="flex flex-wrap items-center gap-1.5">
                                {tickets.links.map((link, idx) =>
                                    link.url ? (
                                        <Link
                                            key={idx}
                                            href={link.url}
                                            preserveScroll
                                            className={`inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold ${
                                                link.active
                                                    ? 'border-[#991B1B] bg-[#991B1B] text-white'
                                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ) : (
                                        <span
                                            key={idx}
                                            className="inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-400"
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    )
                                )}
                            </div>
                        </nav>
                    )}
                </section>
            </div>

            {/* Photo Preview Lightbox Modal */}
            <Modal
                open={previewPhoto !== null}
                onClose={() => setPreviewPhoto(null)}
                title="Foto Bukti Hasil Servis"
                subtitle={previewPhoto?.original_name || null}
                maxWidth="max-w-2xl"
            >
                {previewPhoto && (
                    <div className="space-y-4">
                        <div className="overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                            <img
                                src={previewPhoto.url}
                                alt={previewPhoto.original_name}
                                width={800}
                                height={600}
                                className="max-h-[65vh] w-full object-contain"
                            />
                        </div>
                        <div className="flex justify-end">
                            <a
                                href={previewPhoto.url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                <ExternalLink className="h-4 w-4" aria-hidden="true" />
                                <span>Buka Ukuran Penuh</span>
                            </a>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
