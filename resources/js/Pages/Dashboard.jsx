import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    CartesianGrid,
    Cell,
    Line,
    LineChart,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { AlertCircle, CheckCircle2, Clock, Package, Ticket } from 'lucide-react';
import AppLayout from '../Layouts/AppLayout';
import { PriorityBadge, StatusBadge } from '../Components/StatusBadge';

export default function Dashboard({
    kpis,
    warehouseSummary,
    trend,
    statusDistribution,
    damageBreakdown,
    latestTickets,
    slaSummary,
    topTechnicians,
    topTechLink,
}) {
    const { props } = usePage();
    const user = props.auth?.user;

    const kpiCards = [
        { label: 'Total Tiket', value: kpis.total, sub: 'Semua tiket dalam lingkup', href: '/tiket', icon: Ticket, tone: 'bg-blue-50 text-blue-700' },
        { label: 'Tiket Selesai', value: kpis.completed, sub: 'Terselesaikan', href: '/tiket?status=selesai', icon: CheckCircle2, tone: 'bg-emerald-50 text-emerald-700' },
        { label: 'Tiket Proses', value: kpis.in_progress, sub: 'Sedang ditangani', href: '/tiket?status=proses', icon: Clock, tone: 'bg-amber-50 text-amber-800' },
        { label: 'Tiket Terlambat', value: kpis.overdue, sub: 'Melewati batas SLA', href: '/tiket?status=terlambat', icon: AlertCircle, tone: 'bg-red-50 text-[#991B1B]' },
    ];

    const maxDamage = Math.max(1, ...damageBreakdown.map((d) => d.count));

    return (
        <AppLayout title="Dashboard">
            <div className="space-y-6">
                {/* Hero Greeting + KPI Row */}
                <div className="grid grid-cols-1 gap-4 xl:grid-cols-12">
                    <section className="xl:col-span-4 rounded-xl border border-slate-200 bg-white p-5 flex flex-col justify-between">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-amber-700">
                                Ringkasan Operasional
                            </p>
                            <h1 className="mt-1 text-2xl font-bold text-slate-900 tracking-tight">
                                {user?.name}
                            </h1>
                            <p className="text-xs font-medium text-slate-600 mt-0.5">
                                {user?.role_label} · {user?.unit_name || 'Ditjen Kuathan'}
                            </p>
                        </div>
                        <p className="mt-4 text-sm text-slate-600 leading-relaxed">
                            Pantau progres layanan servis perangkat keras, prioritas berbasis jabatan, dan catatan pengeluaran barang gudang.
                        </p>
                    </section>

                    <div className="xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
                        {kpiCards.map((card) => {
                            const IconComp = card.icon;
                            return (
                                <Link
                                    key={card.label}
                                    href={card.href}
                                    className="rounded-xl border border-slate-200 bg-white p-4 hover:border-[#991B1B] transition-colors flex flex-col justify-between"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className={`inline-flex h-9 w-9 items-center justify-center rounded-lg ${card.tone}`}>
                                            <IconComp className="h-4 w-4" aria-hidden="true" />
                                        </span>
                                    </div>
                                    <div className="mt-4">
                                        <p className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                            {card.label}
                                        </p>
                                        <p className="mt-1 text-3xl font-bold text-slate-900 tabular-nums">
                                            {card.value}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-500">{card.sub}</p>
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                </div>

                {/* Warehouse Quick Summary Strip (Admin & Teknisi) */}
                {warehouseSummary && (
                    <section className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-800 border border-amber-200">
                                    <Package className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <div>
                                    <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                                        Ringkasan Log Pengeluaran Gudang
                                    </h2>
                                    <p className="text-xs text-slate-600">
                                        Pencatatan RAM, SSD, dan komponen keluar gudang yang terverifikasi Admin.
                                    </p>
                                </div>
                            </div>
                            <Link
                                href="/gudang/pengeluaran"
                                className="inline-flex min-h-[40px] items-center justify-center rounded-lg bg-[#991B1B] px-4 py-2 text-xs font-semibold text-white hover:bg-[#7F1D1D] shrink-0"
                            >
                                Buka Log Gudang
                            </Link>
                        </div>

                        <div className="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <Link
                                href="/gudang/pengeluaran?status=menunggu"
                                className="rounded-lg border border-amber-200 bg-amber-50/50 p-3.5 hover:border-amber-400 transition-colors"
                            >
                                <p className="text-xs font-semibold text-amber-900">Menunggu Verifikasi Admin</p>
                                <p className="mt-1 text-2xl font-bold text-amber-900 tabular-nums">
                                    {warehouseSummary.pending}
                                </p>
                            </Link>
                            <Link
                                href="/gudang/pengeluaran?status=disetujui"
                                className="rounded-lg border border-emerald-200 bg-emerald-50/40 p-3.5 hover:border-emerald-400 transition-colors"
                            >
                                <p className="text-xs font-semibold text-emerald-900">Total Unit Keluar (Sah Laporan)</p>
                                <p className="mt-1 text-2xl font-bold text-emerald-900 tabular-nums">
                                    {warehouseSummary.approved_units}
                                </p>
                            </Link>
                            <Link
                                href="/gudang/pengeluaran?status=bekas_belum_kembali"
                                className="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 hover:border-slate-400 transition-colors"
                            >
                                <p className="text-xs font-semibold text-slate-700">Barang Bekas Belum Kembali</p>
                                <p className="mt-1 text-2xl font-bold text-slate-900 tabular-nums">
                                    {warehouseSummary.unreturned_old}
                                </p>
                            </Link>
                        </div>
                    </section>
                )}

                {/* Charts Row */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <section className="lg:col-span-5 rounded-xl border border-slate-200 bg-white p-5">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                                Trend Tiket 6 Bulan Terakhir
                            </h2>
                            <div className="flex items-center gap-3 text-xs text-slate-600">
                                <span className="inline-flex items-center gap-1">
                                    <span className="h-2.5 w-2.5 rounded-full bg-blue-600" /> Dibuat
                                </span>
                                <span className="inline-flex items-center gap-1">
                                    <span className="h-2.5 w-2.5 rounded-full bg-emerald-600" /> Selesai
                                </span>
                                <span className="inline-flex items-center gap-1">
                                    <span className="h-2.5 w-2.5 rounded-full bg-red-600" /> Terlambat
                                </span>
                            </div>
                        </div>
                        <div className="mt-4 h-60 w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart data={trend} margin={{ top: 8, right: 12, left: -16, bottom: 0 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                                    <XAxis dataKey="month" tick={{ fontSize: 12, fill: '#475569' }} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 12, fill: '#475569' }} />
                                    <Tooltip />
                                    <Line type="monotone" dataKey="dibuat" name="Dibuat" stroke="#2563EB" strokeWidth={2} dot={{ r: 3 }} isAnimationActive={false} />
                                    <Line type="monotone" dataKey="selesai" name="Selesai" stroke="#16A34A" strokeWidth={2} dot={{ r: 3 }} isAnimationActive={false} />
                                    <Line type="monotone" dataKey="terlambat" name="Terlambat" stroke="#DC2626" strokeWidth={2} dot={{ r: 3 }} isAnimationActive={false} />
                                </LineChart>
                            </ResponsiveContainer>
                        </div>
                    </section>

                    <section className="lg:col-span-4 rounded-xl border border-slate-200 bg-white p-5">
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                            Distribusi Tiket per Status
                        </h2>
                        {statusDistribution.length === 0 ? (
                            <p className="py-16 text-center text-sm text-slate-500">Belum ada tiket tercatat.</p>
                        ) : (
                            <div className="mt-4 flex flex-col items-center gap-4">
                                <div className="h-40 w-40 shrink-0">
                                    <ResponsiveContainer width="100%" height="100%">
                                        <PieChart>
                                            <Pie
                                                data={statusDistribution}
                                                dataKey="value"
                                                nameKey="name"
                                                cx="50%"
                                                cy="50%"
                                                innerRadius={44}
                                                outerRadius={68}
                                                paddingAngle={statusDistribution.length > 1 ? 2 : 0}
                                                isAnimationActive={false}
                                            >
                                                {statusDistribution.map((entry) => (
                                                    <Cell key={entry.name} fill={entry.color} />
                                                ))}
                                            </Pie>
                                            <Tooltip />
                                        </PieChart>
                                    </ResponsiveContainer>
                                </div>
                                <ul className="w-full space-y-2 text-xs">
                                    {statusDistribution.map((entry) => (
                                        <li key={entry.name} className="flex items-center justify-between gap-3">
                                            <span className="flex items-center gap-2 min-w-0 text-slate-700">
                                                <span
                                                    className="h-2.5 w-2.5 shrink-0 rounded-full"
                                                    style={{ backgroundColor: entry.color }}
                                                />
                                                <span className="truncate">{entry.name}</span>
                                            </span>
                                            <span className="font-semibold text-slate-900 tabular-nums shrink-0">
                                                {entry.value} ({entry.percentage}%)
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </section>

                    <section className="lg:col-span-3 rounded-xl border border-slate-200 bg-white p-5">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                                Kategori Kerusakan
                            </h2>
                            <Link href="/tiket" className="text-xs font-semibold text-[#991B1B] hover:underline">
                                Lihat Semua
                            </Link>
                        </div>
                        {damageBreakdown.length === 0 ? (
                            <p className="py-12 text-center text-sm text-slate-500">Belum ada data kategori.</p>
                        ) : (
                            <ul className="mt-4 space-y-3">
                                {damageBreakdown.map((item) => (
                                    <li key={item.name}>
                                        <div className="flex items-center justify-between text-xs mb-1">
                                            <span className="text-slate-700 truncate pr-2">{item.name}</span>
                                            <span className="font-semibold text-slate-900 tabular-nums">{item.count}</span>
                                        </div>
                                        <div className="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                            <div
                                                className="h-full rounded-full bg-[#991B1B]"
                                                style={{ width: `${Math.round((item.count / maxDamage) * 100)}%` }}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>

                {/* Bottom Row */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <section className="lg:col-span-5 rounded-xl border border-slate-200 bg-white p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                                Tiket Terbaru
                            </h2>
                            <Link href="/tiket" className="text-xs font-semibold text-[#991B1B] hover:underline">
                                Lihat Semua
                            </Link>
                        </div>
                        {latestTickets.length === 0 ? (
                            <p className="py-10 text-center text-sm text-slate-500">Belum ada tiket masuk.</p>
                        ) : (
                            <ul className="mt-4 divide-y divide-slate-100">
                                {latestTickets.map((t) => (
                                    <li key={t.id} className="py-3 first:pt-0 last:pb-0">
                                        <Link href={`/tiket/${t.id}`} className="block group">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-xs font-mono font-semibold text-[#991B1B] group-hover:underline">
                                                    {t.code}
                                                </span>
                                                <div className="flex items-center gap-1.5">
                                                    <PriorityBadge priority={t.priority} />
                                                    <StatusBadge label={t.status_name} tone={t.status_color} />
                                                </div>
                                            </div>
                                            <p className="mt-1 text-sm font-medium text-slate-900">{t.title}</p>
                                            <div className="mt-1 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                                <span>
                                                    {t.reporter_name} ({t.requester_position}) · {t.room_name}
                                                </span>
                                                <span>{t.created_human}</span>
                                            </div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className={`${topTechLink ? 'lg:col-span-4' : 'lg:col-span-7'} rounded-xl border border-slate-200 bg-white p-5`}>
                        <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                            Kepatuhan SLA
                        </h2>
                        <div className="mt-4 flex items-center gap-5">
                            <div className="flex h-28 w-28 shrink-0 flex-col items-center justify-center rounded-full border-8 border-emerald-600/20 bg-emerald-50/40">
                                <span className="text-2xl font-bold text-slate-900 tabular-nums">
                                    {slaSummary.compliance_rate !== null ? `${slaSummary.compliance_rate}%` : '-'}
                                </span>
                                <span className="text-[11px] font-medium text-slate-600">SLA Tercapai</span>
                            </div>
                            <div className="flex-1 space-y-2 text-xs">
                                <p className="font-semibold text-slate-700">Target minimal {slaSummary.target_rate}%</p>
                                <div className="flex justify-between">
                                    <span className="text-slate-600">Aman / Tercapai</span>
                                    <span className="font-semibold text-emerald-700 tabular-nums">{slaSummary.achieved}</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-600">Mendekati Batas</span>
                                    <span className="font-semibold text-amber-700 tabular-nums">{slaSummary.approaching}</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-600">Pelanggaran</span>
                                    <span className="font-semibold text-[#991B1B] tabular-nums">{slaSummary.breached}</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    {topTechLink && (
                        <section className="lg:col-span-3 rounded-xl border border-slate-200 bg-white p-5">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-900">
                                    Teknisi Top Performer
                                </h2>
                                <Link href={topTechLink} className="text-xs font-semibold text-[#991B1B] hover:underline">
                                    Lihat Semua
                                </Link>
                            </div>
                            {topTechnicians.length === 0 ? (
                                <p className="py-10 text-center text-sm text-slate-500">Belum ada data teknisi.</p>
                            ) : (
                                <ul className="mt-4 space-y-3">
                                    {topTechnicians.map((tech) => (
                                        <li key={tech.id} className="flex items-center justify-between gap-2 text-sm">
                                            <div className="min-w-0">
                                                <p className="font-medium text-slate-900 truncate">{tech.name}</p>
                                                <p className="text-xs text-slate-500 truncate">{tech.skills}</p>
                                            </div>
                                            <div className="text-right shrink-0">
                                                <p className="text-xs font-semibold text-slate-900 tabular-nums">
                                                    {tech.completed_count} selesai
                                                </p>
                                                <p className="text-[11px] text-amber-700 font-medium tabular-nums">
                                                    Rating {tech.rating}
                                                </p>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
