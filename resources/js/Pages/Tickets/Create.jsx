import React from 'react';
import { Link, useForm } from '@inertiajs/react';
import { ShieldAlert, Trash2, Upload } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { PriorityBadge } from '../../Components/StatusBadge';

export default function TicketCreate({ damageTypes, serviceTypes, positions, isAdmin, units = [] }) {
    const defaultPosition = positions[positions.length - 1]?.value || 'Jabatan Fungsional / Staf';

    const { data, setData, post, processing, errors } = useForm({
        unit_id: isAdmin ? (units[0]?.id ?? '') : '',
        title: '',
        device_name: '',
        reporter_name: '',
        requester_position: defaultPosition,
        room_name: '',
        damage_type_id: '',
        damage_text: '',
        service_type_id: '',
        description: '',
        attachments: [],
    });

    const selectedPosition = positions.find((p) => p.value === data.requester_position) || positions[0];

    const handleFiles = (e) => {
        const picked = Array.from(e.target.files || []);
        setData('attachments', [...data.attachments, ...picked]);
        e.target.value = '';
    };

    const removeFile = (idx) => {
        setData(
            'attachments',
            data.attachments.filter((_, i) => i !== idx)
        );
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/tiket', {
            forceFormData: true,
        });
    };

    const attachmentError = Object.entries(errors)
        .filter(([key]) => key === 'attachments' || key.startsWith('attachments.'))
        .map(([, val]) => val)[0];

    const formatSlaLabel = (hours) => {
        if (!hours) return '';
        if (hours >= 24 && hours % 24 === 0) {
            return `${hours / 24} hari`;
        }
        return `${hours} jam`;
    };

    return (
        <AppLayout title="Ajukan Servis">
            <div className="mx-auto max-w-3xl space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-slate-900">Buat Tiket Servis</h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Isi identitas pelapor, jabatan struktural, dan ruangan perangkat berada. Prioritas penanganan ditentukan otomatis sesuai Eselon / Jabatan.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="rounded-xl border border-slate-200 bg-white p-6 space-y-5">
                    {isAdmin && (
                        <div>
                            <label htmlFor="unit_id" className="block text-sm font-medium text-slate-700">
                                Satker / Unit Pelapor <span className="text-[#991B1B]">*</span>
                            </label>
                            <select
                                id="unit_id"
                                required
                                value={data.unit_id}
                                onChange={(e) => setData('unit_id', e.target.value)}
                                className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            >
                                <option value="">Pilih Satker / Unit</option>
                                {units.map((u) => (
                                    <option key={u.id} value={u.id}>
                                        {u.name}
                                    </option>
                                ))}
                            </select>
                            {errors.unit_id && <p className="mt-1 text-xs text-[#991B1B]">{errors.unit_id}</p>}
                        </div>
                    )}

                    {/* Identitas Pelapor, Jabatan -> Prioritas Otomatis, & Ruangan */}
                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label htmlFor="reporter_name" className="block text-sm font-medium text-slate-700">
                                    Nama Pelapor / Pemilik Perangkat <span className="text-[#991B1B]">*</span>
                                </label>
                                <input
                                    id="reporter_name"
                                    type="text"
                                    required
                                    value={data.reporter_name}
                                    onChange={(e) => setData('reporter_name', e.target.value)}
                                    placeholder="Contoh: Mayor Budi Santoso"
                                    className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                />
                                {errors.reporter_name && <p className="mt-1 text-xs text-[#991B1B]">{errors.reporter_name}</p>}
                            </div>

                            <div>
                                <label htmlFor="room_name" className="block text-sm font-medium text-slate-700">
                                    Ruangan <span className="text-[#991B1B]">*</span>
                                </label>
                                <input
                                    id="room_name"
                                    type="text"
                                    required
                                    value={data.room_name}
                                    onChange={(e) => setData('room_name', e.target.value)}
                                    placeholder="Contoh: Ruang Kabag Infarsip Lantai 2"
                                    className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                />
                                {errors.room_name && <p className="mt-1 text-xs text-[#991B1B]">{errors.room_name}</p>}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                            <div>
                                <label htmlFor="requester_position" className="block text-sm font-medium text-slate-700">
                                    Jabatan Pemilik Perangkat <span className="text-[#991B1B]">*</span>
                                </label>
                                <select
                                    id="requester_position"
                                    required
                                    value={data.requester_position}
                                    onChange={(e) => setData('requester_position', e.target.value)}
                                    className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                                >
                                    {positions.map((pos) => (
                                        <option key={pos.value} value={pos.value}>
                                            {pos.label}
                                        </option>
                                    ))}
                                </select>
                                {errors.requester_position && (
                                    <p className="mt-1 text-xs text-[#991B1B]">{errors.requester_position}</p>
                                )}
                            </div>

                            <div className="rounded-lg border border-slate-200 bg-white p-3">
                                <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                    Prioritas & Target SLA (Otomatis)
                                </p>
                                <div className="mt-1.5 flex items-center gap-2">
                                    <PriorityBadge priority={selectedPosition?.priority} />
                                    <span className="text-xs font-medium text-slate-700 tabular-nums">
                                        Target {formatSlaLabel(selectedPosition?.sla_hours)}
                                    </span>
                                </div>
                                <p className="mt-1.5 flex items-start gap-1 text-[11px] text-slate-500">
                                    <ShieldAlert className="h-3.5 w-3.5 shrink-0 mt-0.5 text-slate-400" aria-hidden="true" />
                                    <span>Terkunci otomatis sesuai jabatan. Perubahan darurat hanya oleh Admin.</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label htmlFor="title" className="block text-sm font-medium text-slate-700">
                            Judul Laporan <span className="text-[#991B1B]">*</span>
                        </label>
                        <input
                            id="title"
                            type="text"
                            required
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Contoh: Laptop ruang rapat tidak dapat mengisi daya"
                            className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                        />
                        {errors.title && <p className="mt-1 text-xs text-[#991B1B]">{errors.title}</p>}
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label htmlFor="device_name" className="block text-sm font-medium text-slate-700">
                                Barang / Perangkat yang Rusak <span className="text-[#991B1B]">*</span>
                            </label>
                            <input
                                id="device_name"
                                type="text"
                                required
                                value={data.device_name}
                                onChange={(e) => setData('device_name', e.target.value)}
                                placeholder="Contoh: Laptop Lenovo ThinkPad X1 Carbon"
                                className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            />
                            {errors.device_name && <p className="mt-1 text-xs text-[#991B1B]">{errors.device_name}</p>}
                        </div>

                        <div>
                            <label htmlFor="service_type_id" className="block text-sm font-medium text-slate-700">
                                Jenis Service <span className="text-[#991B1B]">*</span>
                            </label>
                            <select
                                id="service_type_id"
                                required
                                value={data.service_type_id}
                                onChange={(e) => setData('service_type_id', e.target.value)}
                                className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            >
                                <option value="">Pilih jenis service</option>
                                {serviceTypes.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.name}
                                    </option>
                                ))}
                            </select>
                            {errors.service_type_id && <p className="mt-1 text-xs text-[#991B1B]">{errors.service_type_id}</p>}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label htmlFor="damage_type_id" className="block text-sm font-medium text-slate-700">
                                Kategori Kerusakan <span className="text-[#991B1B]">*</span>
                            </label>
                            <select
                                id="damage_type_id"
                                required
                                value={data.damage_type_id}
                                onChange={(e) => setData('damage_type_id', e.target.value)}
                                className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            >
                                <option value="">Pilih kategori kerusakan</option>
                                {damageTypes.map((dt) => (
                                    <option key={dt.id} value={dt.id}>
                                        {dt.name} ({dt.category})
                                    </option>
                                ))}
                            </select>
                            {errors.damage_type_id && <p className="mt-1 text-xs text-[#991B1B]">{errors.damage_type_id}</p>}
                        </div>

                        <div>
                            <label htmlFor="damage_text" className="block text-sm font-medium text-slate-700">
                                Ringkasan Kendala Tambahan
                            </label>
                            <input
                                id="damage_text"
                                type="text"
                                value={data.damage_text}
                                onChange={(e) => setData('damage_text', e.target.value)}
                                placeholder="Opsional: gejala spesifik"
                                className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                            />
                        </div>
                    </div>

                    <div>
                        <label htmlFor="description" className="block text-sm font-medium text-slate-700">
                            Deskripsi Kerusakan <span className="text-[#991B1B]">*</span>
                        </label>
                        <textarea
                            id="description"
                            rows={4}
                            required
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="Jelaskan kronologi, pesan galat, atau kondisi perangkat secara rinci..."
                            className="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                        />
                        {errors.description && <p className="mt-1 text-xs text-[#991B1B]">{errors.description}</p>}
                    </div>

                    <div>
                        <label htmlFor="attachments" className="block text-sm font-medium text-slate-700">
                            Foto / Dokumen Pendukung
                        </label>
                        <label
                            htmlFor="attachments"
                            className="mt-1.5 flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center hover:border-[#991B1B] hover:bg-red-50/20 transition-colors"
                        >
                            <Upload className="h-5 w-5 text-slate-500" aria-hidden="true" />
                            <span className="mt-2 text-sm font-medium text-slate-700">
                                Pilih foto atau dokumen (maks 2 MB per berkas: jpg, jpeg, png, pdf)
                            </span>
                            <input
                                id="attachments"
                                type="file"
                                multiple
                                accept=".jpg,.jpeg,.png,.pdf"
                                onChange={handleFiles}
                                className="sr-only"
                            />
                        </label>
                        {attachmentError && (
                            <p role="alert" className="mt-1.5 text-xs font-medium text-[#991B1B]">
                                {attachmentError}
                            </p>
                        )}
                        {data.attachments.length > 0 && (
                            <ul className="mt-3 space-y-2">
                                {data.attachments.map((file, idx) => (
                                    <li
                                        key={`${file.name}-${idx}`}
                                        className="flex items-center justify-between rounded-lg border border-slate-200 px-3.5 py-2 text-sm"
                                    >
                                        <span className="truncate text-slate-800">
                                            {file.name}{' '}
                                            <span className="text-xs text-slate-500 tabular-nums">
                                                ({(file.size / 1024).toFixed(1)} KB)
                                            </span>
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => removeFile(idx)}
                                            aria-label={`Hapus ${file.name}`}
                                            className="inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-500 hover:bg-red-50 hover:text-[#991B1B]"
                                        >
                                            <Trash2 className="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <div className="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <Link
                            href="/tiket"
                            className="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-[#991B1B] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {processing ? 'Mengajukan...' : 'Ajukan Tiket'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
