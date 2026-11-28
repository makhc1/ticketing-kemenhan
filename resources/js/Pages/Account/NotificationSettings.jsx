import React from 'react';
import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function NotificationSettings({ events }) {
    const { data, setData, put, processing } = useForm({
        events: events.map((e) => ({ ...e })),
    });

    const toggle = (idx, key) => {
        const next = data.events.map((row, i) => (i === idx ? { ...row, [key]: !row[key] } : row));
        setData('events', next);
    };

    const submit = (e) => {
        e.preventDefault();
        put('/notifikasi/pengaturan', { preserveScroll: true });
    };

    return (
        <AppLayout title="Pengaturan Notifikasi">
            <div className="mx-auto max-w-3xl space-y-5">
                <div>
                    <Link
                        href="/notifikasi"
                        className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#991B1B]"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Kembali ke Notifikasi</span>
                    </Link>
                    <h1 className="mt-2 text-xl font-bold text-slate-900">Pengaturan Notifikasi</h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Pilih kanal pemberitahuan yang aktif untuk setiap jenis kejadian.
                    </p>
                </div>

                <form onSubmit={submit} className="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Event</th>
                                    <th className="px-4 py-3 text-center">In-App</th>
                                    <th className="px-4 py-3 text-center">Email</th>
                                    <th className="px-4 py-3 text-center">WhatsApp</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {data.events.map((row, idx) => (
                                    <tr key={row.event_key}>
                                        <td className="px-4 py-3 font-medium text-slate-900">{row.label}</td>
                                        {['via_inapp', 'via_email', 'via_wa'].map((channel) => (
                                            <td key={channel} className="px-4 py-3 text-center">
                                                <input
                                                    type="checkbox"
                                                    aria-label={`${row.label} (${channel})`}
                                                    checked={!!row[channel]}
                                                    onChange={() => toggle(idx, channel)}
                                                    className="h-4 w-4 rounded accent-[#991B1B]"
                                                />
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex justify-end border-t border-slate-200 bg-slate-50 px-5 py-3.5">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-[#991B1B] px-5 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
