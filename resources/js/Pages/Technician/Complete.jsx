import React, { useEffect, useRef, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    Camera,
    CheckCircle2,
    Cpu,
    ExternalLink,
    ImagePlus,
    Loader2,
    Minus,
    Plus,
    Trash2,
    X,
} from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Modal from '../../Components/Modal';
import { PriorityBadge, SlaBadge, StatusBadge } from '../../Components/StatusBadge';

const MAX_PHOTOS = 5;
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;
const ALLOWED_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp']);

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
    'Kabel / Aksesoris': 'Contoh: Kabel LAN / Adaptor daya',
    Lainnya: 'Contoh: Komponen / suku cadang lainnya',
};

let rowUidCounter = 1;

export default function TechnicianComplete({
    ticket,
    partCategories,
    oldPartStatuses,
    isAdmin,
    existingProofs,
    existingParts,
}) {
    const [photoItems, setPhotoItems] = useState([]);
    const [clientPhotoError, setClientPhotoError] = useState('');
    const [previewPhoto, setPreviewPhoto] = useState(null);
    const [partRows, setPartRows] = useState([]);
    const latestPartInputRef = useRef(null);
    const photoUrlsRef = useRef([]);

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm({
        photos: [],
        parts: [],
        note: '',
    });

    useEffect(() => {
        photoUrlsRef.current = photoItems.map((item) => item.previewUrl);
    }, [photoItems]);

    useEffect(() => {
        return () => {
            photoUrlsRef.current.forEach((url) => URL.revokeObjectURL(url));
        };
    }, []);

    const syncPhotos = (nextItems) => {
        setPhotoItems(nextItems);
        setData(
            'photos',
            nextItems.map((item) => item.file)
        );
    };

    const syncParts = (nextRows) => {
        setPartRows(nextRows);
        setData(
            'parts',
            nextRows.map(({ category, part_name, quantity, old_part_status, note }) => ({
                category,
                part_name,
                quantity,
                old_part_status,
                note,
            }))
        );
    };

    const handleAddPhotos = (e) => {
        const picked = Array.from(e.target.files || []);
        e.target.value = '';
        if (picked.length === 0) return;

        clearErrors('photos');
        setClientPhotoError('');

        const nextItems = [...photoItems];
        const warnings = [];

        for (const file of picked) {
            if (nextItems.length >= MAX_PHOTOS) {
                warnings.push(`Maksimal ${MAX_PHOTOS} foto bukti dalam sekali setor.`);
                break;
            }
            if (file.type && !ALLOWED_TYPES.has(file.type)) {
                warnings.push(`Berkas "${file.name}" bukan format JPG, PNG, atau WebP.`);
                continue;
            }
            if (file.size > MAX_PHOTO_BYTES) {
                warnings.push(`Berkas "${file.name}" melebihi batas ukuran 5 MB.`);
                continue;
            }

            nextItems.push({
                id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
                file,
                previewUrl: URL.createObjectURL(file),
                sizeLabel:
                    file.size >= 1024 * 1024
                        ? `${(file.size / (1024 * 1024)).toFixed(1)} MB`
                        : `${Math.max(1, Math.round(file.size / 1024))} KB`,
            });
        }

        if (warnings.length > 0) {
            setClientPhotoError(warnings[0]);
        }

        syncPhotos(nextItems);
    };

    const removePhoto = (id) => {
        const target = photoItems.find((item) => item.id === id);
        if (target) URL.revokeObjectURL(target.previewUrl);
        const nextItems = photoItems.filter((item) => item.id !== id);
        setClientPhotoError('');
        syncPhotos(nextItems);
    };

    const addPartRow = (category) => {
        if (partRows.length >= 20) return;
        const nextRow = {
            uid: rowUidCounter++,
            category: category || partCategories[0] || 'RAM',
            part_name: '',
            quantity: 1,
            old_part_status: 'dikembalikan',
            note: '',
        };
        const nextRows = [...partRows, nextRow];
        syncParts(nextRows);

        window.requestAnimationFrame(() => {
            latestPartInputRef.current?.focus();
        });
    };

    const updatePartRow = (uid, field, value) => {
        const nextRows = partRows.map((row) =>
            row.uid === uid
                ? {
                      ...row,
                      [field]: field === 'quantity' ? Math.min(99, Math.max(1, Number(value) || 1)) : value,
                  }
                : row
        );
        syncParts(nextRows);
    };

    const removePartRow = (uid) => {
        syncParts(partRows.filter((row) => row.uid !== uid));
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        setClientPhotoError('');

        if (existingProofs.length === 0 && photoItems.length === 0) {
            setClientPhotoError('Minimal 1 foto bukti hasil servis wajib diunggah sebelum menandai selesai.');
            return;
        }

        post(`/teknisi/tiket/${ticket.id}/selesai`, {
            forceFormData: true,
        });
    };

    const photoServerError = Object.entries(errors)
        .filter(([key]) => key === 'photos' || key.startsWith('photos.'))
        .map(([, val]) => val)[0];

    const hasAnyErrors = Boolean(clientPhotoError || Object.keys(errors).length > 0);
    const totalReplacedQty = partRows.reduce((sum, row) => sum + (Number(row.quantity) || 0), 0);

    return (
        <AppLayout title={`Setor Selesai ${ticket.code}`}>
            <div className="mx-auto max-w-3xl space-y-5 pb-4">
                <div>
                    <Link
                        href="/teknisi"
                        className="inline-flex min-h-[44px] items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#991B1B]"
                    >
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        <span>Kembali ke Workspace Teknisi</span>
                    </Link>
                    <h1 className="mt-1 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                        Setor Bukti Selesai & Pengajuan Barang Gudang
                    </h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Unggah foto hasil perbaikan untuk masuk ke tahap Serah Terima, lalu catat barang yang dikeluarkan dari gudang jika ada.
                    </p>
                </div>

                {/* Compact Ticket Context Banner */}
                <section
                    aria-label="Ringkasan tiket"
                    className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-3"
                >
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
                        <h2 className="text-base font-bold text-slate-900">{ticket.device_name}</h2>
                        <p className="mt-0.5 text-sm text-slate-700">{ticket.title}</p>
                    </div>
                    <dl className="grid grid-cols-1 sm:grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-xs">
                        <div>
                            <dt className="text-slate-500">Ruangan / Satker</dt>
                            <dd className="font-medium text-slate-900">
                                {ticket.room_name} ({ticket.unit_name})
                            </dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">Pelapor (Jabatan)</dt>
                            <dd className="font-medium text-slate-900">
                                {ticket.reporter_name} ({ticket.requester_position})
                            </dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">Batas SLA</dt>
                            <dd className="font-medium text-slate-900 tabular-nums">{ticket.sla_due_wib}</dd>
                        </div>
                    </dl>
                </section>

                {/* Validation Summary Alert */}
                {hasAnyErrors && (
                    <div
                        role="alert"
                        className="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 animate-alert-in"
                    >
                        <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-[#991B1B]" aria-hidden="true" />
                        <div className="space-y-0.5">
                            <p className="font-semibold">Periksa kembali data sebelum mengirim:</p>
                            <p className="text-xs text-red-800">
                                {clientPhotoError || photoServerError || Object.values(errors)[0]}
                            </p>
                        </div>
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-5">
                    {/* SECTION 1: Proof Photos */}
                    <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-6 space-y-4">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">
                                    1. Foto Bukti Hasil Servis{' '}
                                    {existingProofs.length === 0 && <span className="text-[#991B1B]">*</span>}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    Foto perangkat setelah selesai diperbaiki atau komponen terpasang (maks {MAX_PHOTOS} foto, JPG/PNG/WebP, maks 5 MB per foto).
                                </p>
                            </div>
                            <span className="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-semibold text-slate-700 tabular-nums shrink-0">
                                {photoItems.length} / {MAX_PHOTOS}
                            </span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                htmlFor="camera-photo-input"
                                className="flex min-h-[52px] items-center justify-center gap-2.5 rounded-lg border-2 border-[#991B1B] bg-red-50/40 px-4 py-3 text-sm font-semibold text-[#991B1B] transition-all duration-150 hover:bg-red-50 active:scale-[0.98]"
                            >
                                <Camera className="h-5 w-5 shrink-0" aria-hidden="true" />
                                <span>Ambil Foto (Kamera)</span>
                                <input
                                    id="camera-photo-input"
                                    type="file"
                                    accept="image/*"
                                    capture="environment"
                                    onChange={handleAddPhotos}
                                    className="sr-only"
                                />
                            </label>

                            <label
                                htmlFor="gallery-photo-input"
                                className="flex min-h-[52px] items-center justify-center gap-2.5 rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-800 transition-all duration-150 hover:border-slate-400 hover:bg-slate-50 active:scale-[0.98]"
                            >
                                <ImagePlus className="h-5 w-5 shrink-0 text-slate-600" aria-hidden="true" />
                                <span>Pilih dari Galeri / Berkas</span>
                                <input
                                    id="gallery-photo-input"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    onChange={handleAddPhotos}
                                    className="sr-only"
                                />
                            </label>
                        </div>

                        {(clientPhotoError || photoServerError) && (
                            <p role="alert" className="text-xs font-medium text-[#991B1B]">
                                {clientPhotoError || photoServerError}
                            </p>
                        )}

                        {photoItems.length > 0 ? (
                            <ul className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                {photoItems.map((item) => (
                                    <li
                                        key={item.id}
                                        className="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50"
                                    >
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setPreviewPhoto({
                                                    url: item.previewUrl,
                                                    original_name: item.file.name,
                                                })
                                            }
                                            aria-label={`Pratinjau foto ${item.file.name}`}
                                            className="block w-full"
                                        >
                                            <img
                                                src={item.previewUrl}
                                                alt={`Pratinjau bukti ${item.file.name}`}
                                                width={320}
                                                height={240}
                                                className="aspect-[4/3] w-full object-cover"
                                            />
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => removePhoto(item.id)}
                                            aria-label={`Hapus foto ${item.file.name}`}
                                            className="absolute right-1.5 top-1.5 inline-flex h-11 w-11 items-center justify-center rounded-lg bg-slate-950/75 text-white transition-colors hover:bg-[#991B1B]"
                                        >
                                            <X className="h-4 w-4" aria-hidden="true" />
                                        </button>
                                        <div className="flex items-center justify-between gap-2 border-t border-slate-200 bg-white px-2.5 py-2 text-xs">
                                            <span className="truncate font-medium text-slate-800">{item.file.name}</span>
                                            <span className="shrink-0 text-slate-500 tabular-nums">{item.sizeLabel}</span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        ) : existingProofs.length === 0 ? (
                            <div className="rounded-lg border border-dashed border-slate-300 bg-slate-50/70 px-4 py-5 text-center text-xs text-slate-600">
                                Belum ada foto bukti dipilih. Gunakan tombol Kamera atau Galeri di atas untuk menambahkan minimal 1 foto.
                            </div>
                        ) : null}

                        {existingProofs.length > 0 && (
                            <div className="border-t border-slate-100 pt-4">
                                <p className="text-xs font-semibold text-emerald-800 flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Foto Bukti Sudah Tersimpan ({existingProofs.length})</span>
                                </p>
                                <div className="mt-2.5 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    {existingProofs.map((proof) => (
                                        <button
                                            key={proof.id}
                                            type="button"
                                            onClick={() => setPreviewPhoto(proof)}
                                            aria-label={`Lihat foto tersimpan ${proof.original_name}`}
                                            className="overflow-hidden rounded-lg border border-slate-200 bg-white text-left"
                                        >
                                            <img
                                                src={proof.url}
                                                alt={proof.original_name}
                                                width={240}
                                                height={180}
                                                loading="lazy"
                                                className="aspect-[4/3] w-full object-cover"
                                            />
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}
                    </section>

                    {/* SECTION 2: Warehouse Outgoing Parts */}
                    <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-6 space-y-4">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">
                                    2. Barang Keluar Gudang (Opsional)
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-600">
                                    {isAdmin
                                        ? 'Catat RAM, SSD, atau komponen yang diambil dari gudang. Input Admin langsung sah masuk laporan.'
                                        : 'Catat RAM, SSD, atau komponen yang diambil dari gudang. Pengajuan akan berstatus Menunggu Verifikasi Admin sebelum masuk laporan gudang.'}
                                </p>
                            </div>
                            {partRows.length > 0 && (
                                <span className="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 tabular-nums shrink-0">
                                    {partRows.length} jenis ({totalReplacedQty} unit)
                                </span>
                            )}
                        </div>

                        <div>
                            <p className="text-xs font-semibold text-slate-700 mb-2">Tambah Cepat Kategori:</p>
                            <div className="flex flex-wrap gap-2">
                                {partCategories.map((cat) => (
                                    <button
                                        key={cat}
                                        type="button"
                                        onClick={() => addPartRow(cat)}
                                        className="inline-flex min-h-[44px] items-center gap-1.5 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800 transition-all duration-150 hover:border-[#991B1B] hover:bg-red-50/40 hover:text-[#991B1B] active:scale-[0.97]"
                                    >
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>{cat}</span>
                                    </button>
                                ))}
                            </div>
                        </div>

                        {partRows.length === 0 ? (
                            <div className="rounded-lg border border-dashed border-slate-300 bg-slate-50/70 px-4 py-5 text-center text-xs text-slate-600">
                                Tidak ada barang keluar gudang baru ditambahkan. Kosongkan jika perbaikan tidak mengganti komponen atau sudah dicatat di menu Pengeluaran Gudang.
                            </div>
                        ) : (
                            <div className="space-y-3">
                                {partRows.map((row, idx) => {
                                    const isLast = idx === partRows.length - 1;
                                    const catErr = errors[`parts.${idx}.category`];
                                    const nameErr = errors[`parts.${idx}.part_name`];
                                    const qtyErr = errors[`parts.${idx}.quantity`];
                                    const oldErr = errors[`parts.${idx}.old_part_status`];

                                    return (
                                        <div
                                            key={row.uid}
                                            className="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 space-y-3"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                                    <Cpu className="h-3.5 w-3.5 text-[#991B1B]" aria-hidden="true" />
                                                    <span>Barang Gudang #{idx + 1}</span>
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() => removePartRow(row.uid)}
                                                    aria-label={`Hapus barang nomor ${idx + 1}`}
                                                    className="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-[#991B1B]"
                                                >
                                                    <Trash2 className="h-4 w-4" aria-hidden="true" />
                                                </button>
                                            </div>

                                            <div className="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                                <div className="sm:col-span-4">
                                                    <label
                                                        htmlFor={`part-cat-${row.uid}`}
                                                        className="block text-xs font-semibold text-slate-700 mb-1"
                                                    >
                                                        Kategori <span className="text-[#991B1B]">*</span>
                                                    </label>
                                                    <select
                                                        id={`part-cat-${row.uid}`}
                                                        required
                                                        value={row.category}
                                                        onChange={(e) => updatePartRow(row.uid, 'category', e.target.value)}
                                                        className="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                                    >
                                                        {partCategories.map((cat) => (
                                                            <option key={cat} value={cat}>
                                                                {cat}
                                                            </option>
                                                        ))}
                                                    </select>
                                                    {catErr && <p className="mt-1 text-xs text-[#991B1B]">{catErr}</p>}
                                                </div>

                                                <div className="sm:col-span-5">
                                                    <label
                                                        htmlFor={`part-name-${row.uid}`}
                                                        className="block text-xs font-semibold text-slate-700 mb-1"
                                                    >
                                                        Nama / Spesifikasi <span className="text-[#991B1B]">*</span>
                                                    </label>
                                                    <input
                                                        ref={isLast ? latestPartInputRef : null}
                                                        id={`part-name-${row.uid}`}
                                                        type="text"
                                                        required
                                                        maxLength={180}
                                                        value={row.part_name}
                                                        onChange={(e) => updatePartRow(row.uid, 'part_name', e.target.value)}
                                                        placeholder={PART_PLACEHOLDERS[row.category] || 'Tulis tipe / spesifikasi komponen'}
                                                        className="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                                                    />
                                                    {nameErr && <p className="mt-1 text-xs text-[#991B1B]">{nameErr}</p>}
                                                </div>

                                                <div className="sm:col-span-3">
                                                    <label
                                                        htmlFor={`part-qty-${row.uid}`}
                                                        className="block text-xs font-semibold text-slate-700 mb-1"
                                                    >
                                                        Jumlah <span className="text-[#991B1B]">*</span>
                                                    </label>
                                                    <div className="flex items-center">
                                                        <button
                                                            type="button"
                                                            onClick={() => updatePartRow(row.uid, 'quantity', row.quantity - 1)}
                                                            disabled={row.quantity <= 1}
                                                            aria-label={`Kurangi jumlah barang ${idx + 1}`}
                                                            className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-l-lg border border-r-0 border-slate-300 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-40"
                                                        >
                                                            <Minus className="h-4 w-4" aria-hidden="true" />
                                                        </button>
                                                        <input
                                                            id={`part-qty-${row.uid}`}
                                                            type="number"
                                                            min={1}
                                                            max={99}
                                                            required
                                                            value={row.quantity}
                                                            onChange={(e) => updatePartRow(row.uid, 'quantity', e.target.value)}
                                                            className="h-11 w-full min-w-0 border border-slate-300 bg-white px-2 text-center text-sm font-semibold text-slate-900 tabular-nums"
                                                        />
                                                        <button
                                                            type="button"
                                                            onClick={() => updatePartRow(row.uid, 'quantity', row.quantity + 1)}
                                                            disabled={row.quantity >= 99}
                                                            aria-label={`Tambah jumlah barang ${idx + 1}`}
                                                            className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-r-lg border border-l-0 border-slate-300 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-40"
                                                        >
                                                            <Plus className="h-4 w-4" aria-hidden="true" />
                                                        </button>
                                                    </div>
                                                    {qtyErr && <p className="mt-1 text-xs text-[#991B1B]">{qtyErr}</p>}
                                                </div>
                                            </div>

                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label
                                                        htmlFor={`part-old-${row.uid}`}
                                                        className="block text-xs font-semibold text-slate-700 mb-1"
                                                    >
                                                        Status Barang Bekas / Rusak <span className="text-[#991B1B]">*</span>
                                                    </label>
                                                    <select
                                                        id={`part-old-${row.uid}`}
                                                        required
                                                        value={row.old_part_status}
                                                        onChange={(e) => updatePartRow(row.uid, 'old_part_status', e.target.value)}
                                                        className="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                                    >
                                                        {oldPartStatuses.map((opt) => (
                                                            <option key={opt.value} value={opt.value}>
                                                                {opt.label}
                                                            </option>
                                                        ))}
                                                    </select>
                                                    {oldErr && <p className="mt-1 text-xs text-[#991B1B]">{oldErr}</p>}
                                                </div>
                                                <div>
                                                    <label
                                                        htmlFor={`part-note-${row.uid}`}
                                                        className="block text-xs font-semibold text-slate-700 mb-1"
                                                    >
                                                        Catatan Barang (opsional)
                                                    </label>
                                                    <input
                                                        id={`part-note-${row.uid}`}
                                                        type="text"
                                                        maxLength={500}
                                                        value={row.note}
                                                        onChange={(e) => updatePartRow(row.uid, 'note', e.target.value)}
                                                        placeholder="Contoh: RAM lama rusak total"
                                                        className="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        {existingParts.length > 0 && (
                            <div className="border-t border-slate-100 pt-4">
                                <p className="text-xs font-semibold text-slate-700">
                                    Barang Gudang Sudah Diajukan / Tercatat Sebelumnya ({existingParts.length}):
                                </p>
                                <ul className="mt-2 space-y-1.5 text-xs">
                                    {existingParts.map((item) => (
                                        <li
                                            key={item.id}
                                            className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"
                                        >
                                            <span className="text-slate-900">
                                                <strong className="font-mono text-[#991B1B]">{item.code}</strong> ·{' '}
                                                <strong>{item.category}:</strong> {item.part_name}{' '}
                                                <span className="font-semibold text-[#991B1B] tabular-nums">
                                                    (x{item.quantity})
                                                </span>
                                            </span>
                                            <div className="flex items-center gap-1.5">
                                                <StatusBadge
                                                    label={item.old_part_status_label}
                                                    tone={item.old_part_status === 'dikembalikan' ? 'emerald' : item.old_part_status === 'belum_dikembalikan' ? 'amber' : 'slate'}
                                                />
                                                <StatusBadge
                                                    label={item.verification_status_label}
                                                    tone={item.verification_status === 'disetujui' ? 'emerald' : item.verification_status === 'ditolak' ? 'red' : 'amber'}
                                                />
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </section>

                    {/* SECTION 3: Completion Note */}
                    <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-6 space-y-4">
                        <h2 className="text-base font-semibold text-slate-900">3. Catatan Hasil Pengerjaan</h2>
                        <p className="text-xs text-slate-600">
                            Setelah disimpan, status tiket otomatis berpindah ke <strong>Serah Terima</strong> untuk dikonfirmasi selesai oleh Satker atau Admin.
                        </p>
                        <div>
                            <label htmlFor="completion-note" className="block text-sm font-medium text-slate-700">
                                Catatan Hasil Pengerjaan (opsional)
                            </label>
                            <textarea
                                id="completion-note"
                                rows={3}
                                maxLength={2000}
                                value={data.note}
                                onChange={(e) => setData('note', e.target.value)}
                                placeholder="Contoh: Penggantian SSD NVMe dan instalasi ulang sistem operasi, perangkat menyala normal."
                                className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400"
                            />
                            {errors.note && <p className="mt-1 text-xs text-[#991B1B]">{errors.note}</p>}
                        </div>
                    </section>

                    {processing && progress && (
                        <div className="rounded-xl border border-slate-200 bg-white p-4 space-y-2" role="status">
                            <div className="flex items-center justify-between text-xs font-semibold text-slate-700">
                                <span>Mengunggah foto bukti...</span>
                                <span className="tabular-nums">{progress.percentage}%</span>
                            </div>
                            <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    className="h-full rounded-full bg-[#991B1B] transition-[width] duration-150"
                                    style={{ width: `${progress.percentage}%` }}
                                />
                            </div>
                        </div>
                    )}

                    <div className="sticky bottom-0 z-10 -mx-4 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-sm sm:static sm:mx-0 sm:rounded-xl sm:border sm:p-4 sm:shadow-none flex items-center justify-end gap-3">
                        <Link
                            href="/teknisi"
                            className="inline-flex min-h-[48px] items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex flex-1 sm:flex-none min-h-[48px] items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-6 py-2.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-[#7F1D1D] active:scale-[0.985] disabled:opacity-60"
                        >
                            {processing ? (
                                <>
                                    <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                    <span>Menyimpan & Mengunggah...</span>
                                </>
                            ) : (
                                <>
                                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                                    <span>Simpan & Masuk Serah Terima</span>
                                </>
                            )}
                        </button>
                    </div>
                </form>
            </div>

            <Modal
                open={previewPhoto !== null}
                onClose={() => setPreviewPhoto(null)}
                title="Pratinjau Foto Bukti"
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
                                <span>Buka Asli</span>
                            </a>
                        </div>
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}
