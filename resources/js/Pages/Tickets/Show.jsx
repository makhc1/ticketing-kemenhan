import React, { useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, Camera, ExternalLink, Package, Paperclip, ShieldAlert, Star } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Modal from '../../Components/Modal';
import { PriorityBadge, SlaBadge, StatusBadge } from '../../Components/StatusBadge';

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

export default function TicketShow({
    ticket,
    steps,
    availableActions,
    canSubmitCompletion,
    canOverridePriority,
    canVerifyWarehouse,
    canRequestWarehouse,
    priorities,
    technicians,
}) {
    const [activeAction, setActiveAction] = useState(null);
    const [overrideModalOpen, setOverrideModalOpen] = useState(false);
    const [previewProof, setPreviewProof] = useState(null);

    const completionProofs = (ticket.attachments || []).filter((att) => att.category === 'completion_proof');
    const generalAttachments = (ticket.attachments || []).filter((att) => att.category !== 'completion_proof');
    const disbursements = ticket.disbursements || [];
    const approvedQty = disbursements
        .filter((item) => item.verification_status === 'disetujui')
        .reduce((sum, item) => sum + Number(item.quantity || 0), 0);

    const filteredActions = canSubmitCompletion
        ? availableActions.filter((act) => act.action !== 'serah_terima')
        : availableActions;

    const form = useForm({
        action: '',
        note: '',
        technician_id: '',
        role_label: 'Teknisi Utama',
        customer_rating: 5,
        attachments: [],
    });

    const overrideForm = useForm({
        priority: ticket.priority || 'Tinggi',
        note: '',
    });

    const openActionModal = (act) => {
        form.clearErrors();
        form.setData({
            action: act.action,
            note: '',
            technician_id: technicians[0]?.id ?? '',
            role_label: 'Teknisi Utama',
            customer_rating: 5,
            attachments: [],
        });
        setActiveAction(act);
    };

    const submitTransition = (e) => {
        e.preventDefault();
        form.post(`/tiket/${ticket.id}/transition`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setActiveAction(null),
        });
    };

    const submitPriorityOverride = (e) => {
        e.preventDefault();
        overrideForm.post(`/tiket/${ticket.id}/prioritas`, {
            preserveScroll: true,
            onSuccess: () => {
                setOverrideModalOpen(false);
                overrideForm.reset('note');
            },
        });
    };

    const isPausedSparepart = ticket.status.slug === 'menunggu_sparepart';
    const currentStep = isPausedSparepart ? 3 : (ticket.status.step_order || 0);

    return (
        <AppLayout title={`Tiket ${ticket.code}`}>
            <div className="space-y-5">
                {/* Top Header */}
                <div className="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div>
                        <Link
                            href="/tiket"
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#991B1B]"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Kembali ke Daftar Tiket</span>
                        </Link>
                        <p className="mt-2 font-mono text-xs font-semibold text-[#991B1B]">{ticket.code}</p>
                        <h1 className="mt-0.5 text-2xl font-bold text-slate-900">{ticket.title}</h1>
                        <p className="text-sm text-slate-600 mt-0.5">{ticket.category_display}</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        <PriorityBadge priority={ticket.priority} />
                        <StatusBadge label={ticket.status.name} tone={ticket.status.color_token} />
                        <SlaBadge state={ticket.sla_state} />
                    </div>
                </div>

                {/* 5-Stage Progress Stepper */}
                <section aria-label="Tahapan progres tiket" className="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                    <ol className="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        {steps.map((step) => {
                            const done = currentStep > step.step_order;
                            const active = currentStep === step.step_order;
                            return (
                                <li
                                    key={step.id}
                                    className={`rounded-lg border p-2.5 text-center transition-colors duration-200 ${
                                        active
                                            ? isPausedSparepart
                                                ? 'border-amber-400 bg-amber-50/80'
                                                : 'border-[#991B1B] bg-red-50/70'
                                            : done
                                                ? 'border-emerald-200 bg-emerald-50/50'
                                                : 'border-slate-200 bg-slate-50/60'
                                    }`}
                                >
                                    <span
                                        className={`mx-auto flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold tabular-nums ${
                                            active
                                                ? isPausedSparepart
                                                    ? 'bg-amber-600 text-white'
                                                    : 'bg-[#991B1B] text-white'
                                                : done
                                                    ? 'bg-emerald-700 text-white'
                                                    : 'bg-slate-200 text-slate-600'
                                        }`}
                                    >
                                        {step.step_order}
                                    </span>
                                    <p
                                        className={`mt-1.5 text-xs leading-tight font-medium ${
                                            active
                                                ? isPausedSparepart
                                                    ? 'text-amber-900'
                                                    : 'text-[#991B1B]'
                                                : done
                                                    ? 'text-emerald-900'
                                                    : 'text-slate-600'
                                        }`}
                                    >
                                        {step.name}
                                    </p>
                                </li>
                            );
                        })}
                    </ol>

                    {isPausedSparepart && (
                        <div className="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-medium text-amber-900">
                            <AlertTriangle className="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Tiket dijeda sementara (Menunggu Sparepart). Hitung SLA dihentikan hingga perbaikan dilanjutkan.</span>
                        </div>
                    )}
                </section>

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {/* Left Detail Column */}
                    <div className="lg:col-span-8 space-y-5">
                        <section className="rounded-xl border border-slate-200 bg-white p-5">
                            <h2 className="text-base font-semibold text-slate-900">Detail Tiket</h2>
                            <dl className="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Perangkat</dt>
                                    <dd className="mt-1 font-medium text-slate-900">{ticket.device_name}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Ruangan</dt>
                                    <dd className="mt-1 font-medium text-slate-900">{ticket.room_name}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Pelapor / Pemilik</dt>
                                    <dd className="mt-1 font-medium text-slate-900">
                                        {ticket.reporter_name} ({ticket.requester_position})
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Satker / Unit</dt>
                                    <dd className="mt-1 font-medium text-slate-900">{ticket.unit_name}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Prioritas</dt>
                                    <dd className="mt-1 flex flex-wrap items-center gap-2">
                                        <PriorityBadge priority={ticket.priority} />
                                        {ticket.priority_overridden && (
                                            <span className="inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-900">
                                                <ShieldAlert className="h-3 w-3" aria-hidden="true" />
                                                Override Darurat
                                            </span>
                                        )}
                                    </dd>
                                    {ticket.priority_overridden && ticket.priority_override_note && (
                                        <p className="mt-1 text-xs text-amber-800">Alasan: {ticket.priority_override_note}</p>
                                    )}
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Teknisi Utama</dt>
                                    <dd className="mt-1 font-medium text-slate-900">{ticket.technician_name}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis Service</dt>
                                    <dd className="mt-1 font-medium text-slate-900">{ticket.service_type_name}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase tracking-wide text-slate-500">Batas Waktu SLA</dt>
                                    <dd className="mt-1 font-medium text-slate-900 tabular-nums">{ticket.sla_due_wib}</dd>
                                </div>
                            </dl>

                            <div className="mt-5 border-t border-slate-100 pt-4">
                                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi Kerusakan</h3>
                                <p className="mt-1.5 text-sm text-slate-800 whitespace-pre-line leading-relaxed">
                                    {ticket.description}
                                </p>
                            </div>

                            {generalAttachments.length > 0 && (
                                <div className="mt-5 border-t border-slate-100 pt-4">
                                    <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Lampiran Dokumentasi ({generalAttachments.length})
                                    </h3>
                                    <ul className="mt-2 flex flex-wrap gap-2">
                                        {generalAttachments.map((att) => (
                                            <li key={att.id}>
                                                <a
                                                    href={att.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-800 hover:border-[#991B1B] hover:text-[#991B1B]"
                                                >
                                                    <Paperclip className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span>{att.original_name}</span>
                                                    <span className="text-slate-500">({att.file_size_kb} KB)</span>
                                                </a>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {ticket.customer_rating && (
                                <div className="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-3.5 text-sm">
                                    <p className="font-semibold text-emerald-900 flex items-center gap-1.5">
                                        <Star className="h-4 w-4 fill-amber-500 text-amber-500" aria-hidden="true" />
                                        Rating Kepuasan Layanan: {ticket.customer_rating} / 5
                                    </p>
                                    {ticket.customer_feedback && (
                                        <p className="mt-1 text-emerald-800">{ticket.customer_feedback}</p>
                                    )}
                                </div>
                            )}
                        </section>

                        {/* Completion Proof Photos */}
                        {completionProofs.length > 0 && (
                            <section className="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 className="text-base font-semibold text-slate-900 flex items-center gap-2">
                                    <Camera className="h-4 w-4 text-[#991B1B]" aria-hidden="true" />
                                    <span>Foto Bukti Hasil Servis ({completionProofs.length})</span>
                                </h2>
                                <ul className="mt-3.5 grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    {completionProofs.map((proof) => (
                                        <li
                                            key={proof.id}
                                            className="overflow-hidden rounded-xl border border-slate-200 bg-slate-50"
                                        >
                                            <button
                                                type="button"
                                                onClick={() => setPreviewProof(proof)}
                                                aria-label={`Perbesar foto bukti ${proof.original_name}`}
                                                className="block w-full text-left"
                                            >
                                                <img
                                                    src={proof.url}
                                                    alt={`Foto bukti servis ${ticket.code}: ${proof.original_name}`}
                                                    width={320}
                                                    height={240}
                                                    loading="lazy"
                                                    className="aspect-[4/3] w-full object-cover transition-transform duration-200 hover:scale-[1.02]"
                                                />
                                                <div className="border-t border-slate-200 bg-white px-3 py-2 text-xs">
                                                    <p className="font-medium text-slate-900 truncate">{proof.original_name}</p>
                                                    <p className="mt-0.5 text-[11px] text-slate-500 tabular-nums">
                                                        {proof.uploader_name} | {proof.uploaded_wib}
                                                    </p>
                                                </div>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {/* Linked Warehouse Disbursements */}
                        {(disbursements.length > 0 || canRequestWarehouse) && (
                            <section className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                                    <h2 className="text-base font-semibold text-slate-900 flex items-center gap-2">
                                        <Package className="h-4 w-4 text-amber-700" aria-hidden="true" />
                                        <span>Barang Keluar Gudang untuk Tiket Ini</span>
                                    </h2>
                                    <div className="flex items-center gap-2">
                                        {approvedQty > 0 && (
                                            <span className="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900 tabular-nums">
                                                Sah laporan: {approvedQty} unit
                                            </span>
                                        )}
                                        {(canVerifyWarehouse || canRequestWarehouse) && (
                                            <Link
                                                href="/gudang/pengeluaran"
                                                className="text-xs font-semibold text-[#991B1B] hover:underline"
                                            >
                                                Kelola di Log Gudang
                                            </Link>
                                        )}
                                    </div>
                                </div>
                                {disbursements.length === 0 ? (
                                    <p className="px-5 py-6 text-sm text-slate-500">
                                        Belum ada pencatatan barang keluar gudang (RAM, SSD, dll.) untuk tiket ini.
                                    </p>
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-sm">
                                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                                <tr>
                                                    <th className="px-4 py-3">Kode</th>
                                                    <th className="px-4 py-3">Barang</th>
                                                    <th className="px-4 py-3 text-right">Qty</th>
                                                    <th className="px-4 py-3">Barang Bekas</th>
                                                    <th className="px-4 py-3">Verifikasi Admin</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100">
                                                {disbursements.map((item) => (
                                                    <tr key={item.id} className="hover:bg-slate-50/70">
                                                        <td className="px-4 py-3 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">
                                                            {item.code}
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <p className="font-medium text-slate-900">
                                                                <span className="text-xs font-semibold text-slate-600">[{item.category}]</span>{' '}
                                                                {item.part_name}
                                                            </p>
                                                            <p className="text-xs text-slate-500">
                                                                Diajukan oleh {item.requester_name} · {item.recorded_wib}
                                                            </p>
                                                        </td>
                                                        <td className="px-4 py-3 text-right font-semibold text-[#991B1B] tabular-nums whitespace-nowrap">
                                                            x{item.quantity}
                                                        </td>
                                                        <td className="px-4 py-3 whitespace-nowrap">
                                                            <StatusBadge
                                                                label={item.old_part_status_label}
                                                                tone={oldPartTone(item.old_part_status)}
                                                            />
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <StatusBadge
                                                                label={item.verification_status_label}
                                                                tone={verificationTone(item.verification_status)}
                                                            />
                                                            {item.verification_note && (
                                                                <p className="mt-1 text-[11px] text-slate-500">
                                                                    {item.verification_note}
                                                                </p>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </section>
                        )}

                        {/* Assignments History */}
                        {ticket.assignments.length > 0 && (
                            <section className="rounded-xl border border-slate-200 bg-white p-5">
                                <h2 className="text-sm font-semibold text-slate-900">Riwayat Penugasan Teknisi</h2>
                                <ul className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    {ticket.assignments.map((as) => (
                                        <li key={as.id} className="rounded-lg border border-slate-100 bg-slate-50 p-3">
                                            <div className="flex justify-between gap-2">
                                                <span className="font-semibold text-slate-900">{as.technician_name}</span>
                                                <StatusBadge label={as.status} tone={as.status === 'selesai' ? 'emerald' : 'blue'} />
                                            </div>
                                            <p className="text-slate-600 mt-1">{as.role_label} | Target: {as.target_wib}</p>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}
                    </div>

                    {/* Right Action & Timeline Column */}
                    <div className="lg:col-span-4 space-y-5">
                        <section className="rounded-xl border border-slate-200 bg-white p-5">
                            <h2 className="text-base font-semibold text-slate-900">Aksi Tiket</h2>
                            {!canSubmitCompletion && filteredActions.length === 0 && !canOverridePriority ? (
                                <p className="mt-2 text-sm text-slate-500">
                                    Tidak ada aksi lanjutan yang tersedia untuk peran Anda pada status ini.
                                </p>
                            ) : (
                                <div className="mt-3 space-y-2.5">
                                    {canSubmitCompletion && (
                                        <Link
                                            href={`/teknisi/tiket/${ticket.id}/selesai`}
                                            className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#7F1D1D]"
                                        >
                                            <Camera className="h-4 w-4" aria-hidden="true" />
                                            <span>Setor Foto Bukti & Catat Barang</span>
                                        </Link>
                                    )}
                                    {filteredActions.map((act) => {
                                        const cls =
                                            act.variant === 'primary'
                                                ? 'bg-[#991B1B] text-white hover:bg-[#7F1D1D]'
                                                : act.variant === 'danger'
                                                    ? 'bg-red-700 text-white hover:bg-red-800'
                                                    : act.variant === 'danger_outline'
                                                        ? 'border border-red-300 bg-white text-[#991B1B] hover:bg-red-50'
                                                        : 'border border-slate-300 bg-slate-50 text-slate-800 hover:bg-slate-100';
                                        return (
                                            <button
                                                key={act.action}
                                                type="button"
                                                onClick={() => openActionModal(act)}
                                                className={`min-h-[44px] w-full rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors ${cls}`}
                                            >
                                                {act.label}
                                            </button>
                                        );
                                    })}
                                    {canOverridePriority && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                overrideForm.clearErrors();
                                                overrideForm.setData({ priority: ticket.priority, note: '' });
                                                setOverrideModalOpen(true);
                                            }}
                                            className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-100 transition-colors"
                                        >
                                            <ShieldAlert className="h-4 w-4" aria-hidden="true" />
                                            <span>Override Prioritas (Darurat)</span>
                                        </button>
                                    )}
                                </div>
                            )}
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white p-5">
                            <h2 className="text-base font-semibold text-slate-900">Riwayat Aktivitas</h2>
                            <ol className="mt-4 space-y-4">
                                {ticket.logs.map((log) => (
                                    <li key={log.id} className="border-l-2 border-slate-200 pl-3.5 text-xs">
                                        <p className="font-semibold text-slate-900">
                                            {log.status_name} <span className="font-normal text-slate-600">oleh {log.actor_name}</span>
                                        </p>
                                        <p className="text-slate-500 mt-0.5 tabular-nums">{log.created_wib}</p>
                                        {log.note && <p className="mt-1.5 text-sm text-slate-700">{log.note}</p>}
                                    </li>
                                ))}
                            </ol>
                        </section>
                    </div>
                </div>
            </div>

            {/* Transition Action Modal */}
            <Modal
                open={activeAction !== null}
                onClose={() => setActiveAction(null)}
                title={activeAction?.label || 'Proses Tiket'}
                subtitle={activeAction ? `Status berikutnya: ${activeAction.target_label}` : null}
            >
                <form onSubmit={submitTransition} className="space-y-4">
                    {activeAction?.requires_technician && (
                        <>
                            <div>
                                <label htmlFor="tech-select" className="block text-sm font-medium text-slate-700">
                                    Pilih Teknisi <span className="text-[#991B1B]">*</span>
                                </label>
                                <select
                                    id="tech-select"
                                    required
                                    value={form.data.technician_id}
                                    onChange={(e) => form.setData('technician_id', e.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                >
                                    <option value="">Pilih teknisi aktif</option>
                                    {technicians.map((tech) => (
                                        <option key={tech.id} value={tech.id}>
                                            {tech.name} ({tech.skills || 'Umum'})
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="role-label" className="block text-sm font-medium text-slate-700">
                                    Peran Penugasan
                                </label>
                                <select
                                    id="role-label"
                                    value={form.data.role_label}
                                    onChange={(e) => form.setData('role_label', e.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                >
                                    <option value="Teknisi Utama">Teknisi Utama</option>
                                    <option value="Teknisi Pendamping">Teknisi Pendamping</option>
                                </select>
                            </div>
                        </>
                    )}

                    {activeAction?.requires_rating && (
                        <div>
                            <label htmlFor="rating-select" className="block text-sm font-medium text-slate-700">
                                Rating Kepuasan Layanan (opsional, 1 sampai 5)
                            </label>
                            <select
                                id="rating-select"
                                value={form.data.customer_rating}
                                onChange={(e) => form.setData('customer_rating', Number(e.target.value))}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                            >
                                <option value={5}>5 - Sangat Memuaskan</option>
                                <option value={4}>4 - Memuaskan</option>
                                <option value={3}>3 - Cukup</option>
                                <option value={2}>2 - Kurang</option>
                                <option value={1}>1 - Sangat Kurang</option>
                            </select>
                        </div>
                    )}

                    <div>
                        <label htmlFor="transition-note" className="block text-sm font-medium text-slate-700">
                            Catatan {activeAction?.note_required && <span className="text-[#991B1B]">*</span>}
                        </label>
                        <textarea
                            id="transition-note"
                            rows={3}
                            required={!!activeAction?.note_required}
                            value={form.data.note}
                            onChange={(e) => form.setData('note', e.target.value)}
                            placeholder={activeAction?.note_required ? 'Wajib diisi' : 'Opsional: tambahkan catatan'}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        />
                        {form.errors.note && <p className="mt-1 text-xs text-[#991B1B]">{form.errors.note}</p>}
                    </div>

                    <div>
                        <label htmlFor="transition-files" className="block text-sm font-medium text-slate-700">
                            Foto / Dokumen Dokumentasi (opsional)
                        </label>
                        <input
                            id="transition-files"
                            type="file"
                            multiple
                            accept=".jpg,.jpeg,.png,.pdf"
                            onChange={(e) => form.setData('attachments', Array.from(e.target.files || []))}
                            className="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                        />
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            onClick={() => setActiveAction(null)}
                            className="min-h-[44px] rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="min-h-[44px] rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {form.processing ? 'Memproses...' : 'Simpan'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Admin Priority Override Modal */}
            <Modal
                open={overrideModalOpen}
                onClose={() => setOverrideModalOpen(false)}
                title="Override Prioritas Darurat"
                subtitle={`Prioritas saat ini: ${ticket.priority} (Jabatan: ${ticket.requester_position})`}
            >
                <form onSubmit={submitPriorityOverride} className="space-y-4">
                    <div>
                        <label htmlFor="override-priority" className="block text-sm font-medium text-slate-700">
                            Prioritas Baru <span className="text-[#991B1B]">*</span>
                        </label>
                        <select
                            id="override-priority"
                            required
                            value={overrideForm.data.priority}
                            onChange={(e) => overrideForm.setData('priority', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        >
                            {priorities.map((p) => (
                                <option key={p} value={p}>
                                    {p}
                                </option>
                            ))}
                        </select>
                        {overrideForm.errors.priority && (
                            <p className="mt-1 text-xs text-[#991B1B]">{overrideForm.errors.priority}</p>
                        )}
                    </div>

                    <div>
                        <label htmlFor="override-note" className="block text-sm font-medium text-slate-700">
                            Alasan Override Darurat <span className="text-[#991B1B]">*</span>
                        </label>
                        <textarea
                            id="override-note"
                            rows={3}
                            required
                            value={overrideForm.data.note}
                            onChange={(e) => overrideForm.setData('note', e.target.value)}
                            placeholder="Contoh: Perangkat dibutuhkan segera untuk rapat pimpinan pagi ini."
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        />
                        {overrideForm.errors.note && (
                            <p className="mt-1 text-xs text-[#991B1B]">{overrideForm.errors.note}</p>
                        )}
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            onClick={() => setOverrideModalOpen(false)}
                            className="min-h-[44px] rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={overrideForm.processing}
                            className="min-h-[44px] rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {overrideForm.processing ? 'Menyimpan...' : 'Terapkan Override'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Proof Photo Lightbox Modal */}
            <Modal
                open={previewProof !== null}
                onClose={() => setPreviewProof(null)}
                title="Foto Bukti Hasil Servis"
                subtitle={previewProof ? `${previewProof.original_name} (${previewProof.uploaded_wib})` : null}
                maxWidth="max-w-2xl"
            >
                {previewProof && (
                    <div className="space-y-4">
                        <div className="overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                            <img
                                src={previewProof.url}
                                alt={previewProof.original_name}
                                width={800}
                                height={600}
                                className="max-h-[65vh] w-full object-contain"
                            />
                        </div>
                        <div className="flex items-center justify-between gap-3 text-xs text-slate-600">
                            <span>Diunggah oleh: <strong className="text-slate-900">{previewProof.uploader_name}</strong></span>
                            <a
                                href={previewProof.url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                <ExternalLink className="h-4 w-4" aria-hidden="true" />
                                <span>Buka Asli</span>
                            </a>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
