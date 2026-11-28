import React from 'react';
import { Link, router } from '@inertiajs/react';
import { CheckCheck, Settings } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function Notifications({ rows }) {
    const markAllRead = () => {
        router.post('/notifikasi/baca-semua', {}, { preserveScroll: true });
    };

    return (
        <AppLayout title="Notifikasi">
            <div className="mx-auto max-w-3xl space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Notifikasi</h1>
                        <p className="mt-0.5 text-sm text-slate-600">
                            Pemberitahuan aktivitas tiket dan penugasan yang ditujukan ke akun Anda.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link
                            href="/notifikasi/pengaturan"
                            className="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50"
                        >
                            <Settings className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Pengaturan</span>
                        </Link>
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-[#991B1B] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#7F1D1D]"
                        >
                            <CheckCheck className="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Tandai Semua Dibaca</span>
                        </button>
                    </div>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white divide-y divide-slate-100">
                    {rows.data.length === 0 ? (
                        <p className="px-6 py-12 text-center text-sm text-slate-500">
                            Belum ada notifikasi.
                        </p>
                    ) : (
                        rows.data.map((item) => (
                            <div
                                key={item.id}
                                className={`p-4 flex items-start justify-between gap-4 ${item.read_at ? 'bg-white' : 'bg-red-50/30'}`}
                            >
                                <div>
                                    <p className="text-sm font-semibold text-slate-900">{item.title}</p>
                                    <p className="mt-0.5 text-sm text-slate-700">{item.body}</p>
                                    <p className="mt-1 text-xs text-slate-500 tabular-nums">{item.created_wib}</p>
                                </div>
                                {item.action_url && (
                                    <Link
                                        href={item.action_url}
                                        className="shrink-0 text-xs font-semibold text-[#991B1B] hover:underline"
                                    >
                                        Buka
                                    </Link>
                                )}
                            </div>
                        ))
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
