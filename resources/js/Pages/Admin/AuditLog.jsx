import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { StatusBadge } from '../../Components/StatusBadge';

export default function AuditLog({ filters, rows }) {
    const [search, setSearch] = useState(filters.search || '');

    const apply = (e) => {
        e.preventDefault();
        router.get('/admin/audit', { search }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title="Audit Log">
            <div className="space-y-5">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">Audit Log</h1>
                        <p className="mt-0.5 text-sm text-slate-600">
                            Catatan perubahan aplikasi bersifat append-only untuk akuntabilitas sistem.
                        </p>
                    </div>
                    <a
                        href="/admin/audit/export/csv"
                        className="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:border-[#991B1B] hover:text-[#991B1B]"
                    >
                        <Download className="h-4 w-4" aria-hidden="true" />
                        <span>Ekspor CSV</span>
                    </a>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white">
                    <div className="border-b border-slate-200 p-4">
                        <form onSubmit={apply} className="flex max-w-md items-center gap-2">
                            <input
                                type="search"
                                aria-label="Cari audit log"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari pengguna, aksi, model, atau IP..."
                                className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                            <button
                                type="submit"
                                className="rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100"
                            >
                                Cari
                            </button>
                        </form>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th className="px-4 py-3">Waktu (WIB)</th>
                                    <th className="px-4 py-3">Pengguna</th>
                                    <th className="px-4 py-3">Aksi</th>
                                    <th className="px-4 py-3">Model</th>
                                    <th className="px-4 py-3">ID</th>
                                    <th className="px-4 py-3">Alamat IP</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-12 text-center text-sm text-slate-500">
                                            Belum ada catatan audit log.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.data.map((log) => (
                                        <tr key={log.id} className="hover:bg-slate-50">
                                            <td className="px-4 py-3 text-xs tabular-nums text-slate-600 whitespace-nowrap">
                                                {log.created_wib}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-slate-900">{log.user_name}</td>
                                            <td className="px-4 py-3">
                                                <StatusBadge
                                                    label={log.action}
                                                    tone={log.action === 'deleted' ? 'red' : log.action === 'created' ? 'emerald' : 'blue'}
                                                />
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs text-slate-800">{log.model_type}</td>
                                            <td className="px-4 py-3 font-mono text-xs tabular-nums text-slate-600">{log.model_id}</td>
                                            <td className="px-4 py-3 font-mono text-xs tabular-nums text-slate-600">{log.ip_address}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                        <p className="tabular-nums">
                            Menampilkan {rows.from || 0} sampai {rows.to || 0} dari {rows.total} catatan
                        </p>
                        <div className="flex items-center gap-1">
                            {rows.links.map((l, idx) =>
                                l.url ? (
                                    <Link
                                        key={idx}
                                        href={l.url}
                                        className={`rounded-md border px-2.5 py-1 text-xs ${
                                            l.active ? 'border-[#991B1B] bg-[#991B1B] text-white' : 'border-slate-200 bg-white text-slate-700'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: l.label }}
                                    />
                                ) : null
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
