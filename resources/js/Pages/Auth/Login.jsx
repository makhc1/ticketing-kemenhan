import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    Clock,
    Eye,
    EyeOff,
    FileBarChart2,
    Loader2,
    Lock,
    Monitor,
    Package,
    ShieldCheck,
    User,
    Wrench,
} from 'lucide-react';
import BrandMark from '../../Components/BrandMark';
import Modal from '../../Components/Modal';

const HIGHLIGHTS = [
    {
        icon: Monitor,
        title: 'Alur Servis 5 Tahap Ringkas',
        desc: 'Dari pengajuan Satker hingga serah terima dan konfirmasi selesai secara cepat dan terukur.',
    },
    {
        icon: Package,
        title: 'Log Pengeluaran Gudang',
        desc: 'Catat setiap RAM, SSD, dan komponen keluar gudang lengkap dengan verifikasi Admin dan status barang bekas.',
    },
    {
        icon: Wrench,
        title: 'Prioritas Berbasis Jabatan',
        desc: 'Target SLA otomatis menyesuaikan jabatan pemilik perangkat dengan opsi override darurat oleh Admin.',
    },
    {
        icon: FileBarChart2,
        title: '1 Satker = 1 Akun & Pelaporan',
        desc: 'Akses bersama per Satker yang ringkas dengan ekspor laporan servis dan gudang (CSV, Excel, PDF).',
    },
];

export default function Login({ demoAccounts = [] }) {
    const { props } = usePage();
    const demoEnabled = props.features?.demo_mode && demoAccounts.length > 0;
    const [showPassword, setShowPassword] = useState(false);
    const [demoModalOpen, setDemoModalOpen] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        identity: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/login');
    };

    const handleDemoLogin = (role) => {
        router.post('/login/demo', { role });
    };

    return (
        <div className="min-h-screen grid grid-cols-1 lg:grid-cols-12 bg-[#080E1D] text-slate-100 overflow-x-clip [color-scheme:dark]">
            <Head title="Masuk" />

            {/* Left Brand Panel */}
            <section className="order-2 lg:order-1 relative lg:col-span-7 flex flex-col justify-between overflow-hidden p-6 sm:p-10 lg:p-14 border-t lg:border-t-0 lg:border-r border-slate-800/80 bg-[#080E1D]">
                <img
                    src="/images/login-bg.jpg"
                    alt=""
                    aria-hidden="true"
                    width={1376}
                    height={768}
                    fetchPriority="high"
                    decoding="async"
                    className="pointer-events-none absolute inset-0 h-full w-full object-cover object-[68%_center] animate-login-bg select-none"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#070C18]/95 via-[#0A1222]/75 to-[#080E1D]/45"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#070C18]/95 via-[#080E1D]/20 to-[#070C18]/65"
                />

                <div className="relative z-10">
                    <div
                        className="flex items-center gap-3.5 animate-fade-slide-up"
                        style={{ animationDelay: '40ms' }}
                    >
                        <BrandMark size="lg" />
                        <div>
                            <p className="text-xs font-bold tracking-wider text-white">
                                KEMENTERIAN PERTAHANAN REPUBLIK INDONESIA
                            </p>
                            <p className="text-xs font-medium text-amber-400 mt-0.5">
                                DIREKTORAT JENDERAL KEKUATAN PERTAHANAN
                            </p>
                        </div>
                    </div>

                    <div className="mt-10 max-w-xl">
                        <p
                            className="text-xs font-semibold uppercase tracking-[0.2em] text-slate-300 animate-fade-slide-up"
                            style={{ animationDelay: '100ms' }}
                        >
                            Sistem Informasi Operasional TIK
                        </p>
                        <h1
                            className="mt-2.5 text-4xl sm:text-5xl font-bold tracking-tight text-white leading-[1.08] animate-fade-slide-up"
                            style={{ animationDelay: '150ms' }}
                        >
                            SERVICE
                            <span className="block text-[#F87171]">HARDWARE</span>
                        </h1>
                        <p
                            className="mt-2.5 text-xs sm:text-sm font-bold tracking-[0.18em] text-amber-400 animate-fade-slide-up"
                            style={{ animationDelay: '200ms' }}
                        >
                            KUATHAN - KEMHAN
                        </p>
                        <div
                            className="mt-3 h-0.5 w-20 bg-amber-500 animate-rule-expand"
                            style={{ animationDelay: '250ms' }}
                        />
                        <p
                            className="mt-4 text-sm sm:text-base text-slate-200 leading-relaxed animate-fade-slide-up"
                            style={{ animationDelay: '260ms' }}
                        >
                            Pengelolaan terintegrasi layanan perbaikan perangkat keras TIK dan pencatatan pengeluaran sparepart gudang di lingkungan Ditjen Kuathan Kemhan.
                        </p>
                    </div>

                    <div className="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-3.5 max-w-2xl">
                        {HIGHLIGHTS.map((item, idx) => {
                            const IconComp = item.icon;
                            return (
                                <div
                                    key={item.title}
                                    className="group rounded-xl border border-slate-700/60 bg-[#0B1324]/82 backdrop-blur-sm p-4 transition-all duration-200 ease-out hover:-translate-y-0.5 hover:border-red-800/70 hover:bg-[#111C33]/90 animate-fade-slide-up"
                                    style={{ animationDelay: `${300 + idx * 65}ms` }}
                                >
                                    <div className="flex items-start gap-3">
                                        <span className="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-red-900/50 bg-red-950/55 text-red-400 transition-colors duration-200 group-hover:border-red-700/70 group-hover:text-red-300">
                                            <IconComp className="h-4 w-4" aria-hidden="true" />
                                        </span>
                                        <div className="min-w-0">
                                            <h2 className="text-sm font-semibold text-white">{item.title}</h2>
                                            <p className="mt-1 text-xs text-slate-300 leading-relaxed">{item.desc}</p>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>

                <div
                    className="relative z-10 mt-8 pt-6 border-t border-slate-700/60 flex flex-wrap items-center gap-x-6 gap-y-2.5 text-xs text-slate-300 animate-fade-slide-up"
                    style={{ animationDelay: '560ms' }}
                >
                    <span className="inline-flex items-center gap-1.5">
                        <ShieldCheck className="h-4 w-4 text-amber-400" aria-hidden="true" />
                        3 Peran Ringkas: Admin Bag Infarsip / Lahta, Teknisi TIK, Akun Satker
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <Lock className="h-4 w-4 text-amber-400" aria-hidden="true" />
                        Aktivitas tercatat dalam Audit Log
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <Clock className="h-4 w-4 text-amber-400" aria-hidden="true" />
                        Pemantauan target SLA (WIB)
                    </span>
                </div>
            </section>

            {/* Right Login Panel */}
            <main className="order-1 lg:order-2 relative lg:col-span-5 flex flex-col justify-between overflow-hidden p-6 sm:p-10 bg-[#0A1020]">
                <img
                    src="/images/login-bg.jpg"
                    alt=""
                    aria-hidden="true"
                    width={1376}
                    height={768}
                    decoding="async"
                    className="lg:hidden pointer-events-none absolute inset-0 h-full w-full object-cover object-[70%_center] opacity-30 select-none"
                />
                <div
                    aria-hidden="true"
                    className="lg:hidden pointer-events-none absolute inset-0 bg-gradient-to-b from-[#070C18]/85 via-[#0A1020]/80 to-[#080E1D]/95"
                />

                <div
                    className="relative z-10 flex justify-end min-h-[44px] animate-fade-slide-up"
                    style={{ animationDelay: '80ms' }}
                >
                    {demoEnabled && (
                        <button
                            type="button"
                            onClick={() => setDemoModalOpen(true)}
                            className="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-red-900/60 bg-[#141422] px-3.5 py-2 text-xs font-semibold text-slate-100 transition-all duration-200 hover:border-red-700/80 hover:bg-[#1E1728] active:scale-[0.98]"
                        >
                            <span className="h-2 w-2 rounded-full bg-emerald-400" aria-hidden="true" />
                            <span>Dev Mode (Lokal)</span>
                            <ChevronRight className="h-3.5 w-3.5 text-slate-400" aria-hidden="true" />
                        </button>
                    )}
                </div>

                <div className="relative z-10 mx-auto w-full max-w-md py-6">
                    <div
                        className="rounded-xl border border-red-900/45 bg-[#0F172A]/95 p-6 sm:p-8 shadow-2xl shadow-black/45 animate-card-reveal"
                        style={{ animationDelay: '140ms' }}
                    >
                        <div className="flex flex-col items-center text-center">
                            <BrandMark size="lg" />
                            <h2 className="mt-4 text-xl font-semibold text-white">Selamat Datang Kembali</h2>
                            <p className="mt-1 text-sm text-slate-300">
                                Masuk menggunakan akun Satker, Teknisi TIK, atau Admin Bag Infarsip / Lahta
                            </p>
                        </div>

                        <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                            <div>
                                <label htmlFor="identity" className="block text-sm font-medium text-slate-200">
                                    Username, Email, atau NRP/NIP
                                </label>
                                <div className="relative mt-1.5 group">
                                    <span className="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400 transition-colors duration-200 group-focus-within:text-red-400">
                                        <User className="h-4 w-4" aria-hidden="true" />
                                    </span>
                                    <input
                                        id="identity"
                                        name="identity"
                                        type="text"
                                        autoComplete="username"
                                        required
                                        value={data.identity}
                                        onChange={(e) => setData('identity', e.target.value)}
                                        placeholder="Contoh: dit_fasjas, teknisi, atau email"
                                        className="w-full min-h-[44px] rounded-lg border border-slate-700 bg-[#090F1E] pl-10 pr-3.5 py-2.5 text-sm text-white placeholder:text-slate-400 transition-colors duration-200 focus:border-amber-400 focus:bg-[#070C18] focus-visible:outline-amber-400"
                                    />
                                </div>
                                {errors.identity && (
                                    <p role="alert" className="mt-1.5 text-xs font-medium text-red-400 animate-alert-in">
                                        {errors.identity}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label htmlFor="password" className="block text-sm font-medium text-slate-200">
                                    Kata Sandi
                                </label>
                                <div className="relative mt-1.5 group">
                                    <span className="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400 transition-colors duration-200 group-focus-within:text-red-400">
                                        <Lock className="h-4 w-4" aria-hidden="true" />
                                    </span>
                                    <input
                                        id="password"
                                        name="password"
                                        type={showPassword ? 'text' : 'password'}
                                        autoComplete="current-password"
                                        required
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        placeholder="Masukkan kata sandi"
                                        className="w-full min-h-[44px] rounded-lg border border-slate-700 bg-[#090F1E] pl-10 pr-11 py-2.5 text-sm text-white placeholder:text-slate-400 transition-colors duration-200 focus:border-amber-400 focus:bg-[#070C18] focus-visible:outline-amber-400"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((v) => !v)}
                                        aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'}
                                        className="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-400 transition-colors duration-150 hover:text-white active:scale-95 focus-visible:outline-amber-400"
                                    >
                                        {showPassword ? (
                                            <EyeOff className="h-4 w-4" aria-hidden="true" />
                                        ) : (
                                            <Eye className="h-4 w-4" aria-hidden="true" />
                                        )}
                                    </button>
                                </div>
                                {errors.password && (
                                    <p role="alert" className="mt-1.5 text-xs font-medium text-red-400 animate-alert-in">
                                        {errors.password}
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <label htmlFor="remember" className="inline-flex min-h-[44px] items-center gap-2 text-slate-300">
                                    <input
                                        id="remember"
                                        type="checkbox"
                                        checked={data.remember}
                                        onChange={(e) => setData('remember', e.target.checked)}
                                        className="h-4 w-4 rounded border-slate-600 bg-[#090F1E] accent-[#991B1B]"
                                    />
                                    <span>Ingat saya</span>
                                </label>
                                <span className="text-slate-400">Lupa sandi? Hubungi Admin Subbag Lahta.</span>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="inline-flex w-full min-h-[48px] items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#B91C1C] active:scale-[0.985] focus-visible:outline-amber-400 disabled:opacity-60"
                            >
                                {processing ? (
                                    <>
                                        <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                        <span>Memproses...</span>
                                    </>
                                ) : (
                                    <>
                                        <Lock className="h-4 w-4" aria-hidden="true" />
                                        <span>Masuk ke Sistem</span>
                                    </>
                                )}
                            </button>
                        </form>
                    </div>
                </div>

                <footer className="relative z-10 text-center text-xs text-slate-400">
                    Kementerian Pertahanan Republik Indonesia (2026)
                </footer>
            </main>

            {/* Local-Only Dev Mode Modal */}
            <Modal
                open={demoModalOpen}
                onClose={() => setDemoModalOpen(false)}
                title="Pilih Akun Demo (Khusus Lokal)"
                subtitle="Klik salah satu dari 3 peran untuk masuk otomatis saat pengembangan lokal (kata sandi manual: password123)."
            >
                <div className="space-y-2">
                    {demoAccounts.map((acc) => (
                        <button
                            key={acc.id}
                            type="button"
                            onClick={() => handleDemoLogin(acc.role)}
                            className="flex w-full min-h-[48px] items-center justify-between rounded-lg border border-slate-200 px-4 py-3 text-left transition-all duration-150 hover:border-[#991B1B] hover:bg-red-50/40 active:scale-[0.99]"
                        >
                            <div>
                                <p className="text-sm font-semibold text-slate-900">{acc.name}</p>
                                <p className="text-xs text-slate-600">
                                    {acc.role_label}
                                    {acc.username ? ` · @${acc.username}` : ''}
                                </p>
                            </div>
                            <span className="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-mono font-medium text-slate-800">
                                {acc.role}
                            </span>
                        </button>
                    ))}
                </div>
            </Modal>
        </div>
    );
}
