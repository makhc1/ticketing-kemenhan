import React, { useEffect, useRef, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    Award,
    BarChart2,
    Bell,
    Building2,
    CheckCircle2,
    ChevronDown,
    ClipboardList,
    Clock,
    FileText,
    History,
    LayoutDashboard,
    LogOut,
    Maximize2,
    Menu,
    Minimize2,
    Package,
    PlusCircle,
    Shield,
    Sliders,
    Ticket,
    Users,
    Wrench,
    X,
} from 'lucide-react';
import BrandMark from '../Components/BrandMark';
import { lockBodyScroll, unlockBodyScroll } from '../lib/smoothScroll';

const ICONS = {
    building: Building2,
    users: Users,
    wrench: Wrench,
    package: Package,
    'alert-triangle': AlertTriangle,
    sliders: Sliders,
    ticket: Ticket,
    'plus-circle': PlusCircle,
    'clipboard-list': ClipboardList,
    activity: Activity,
    clock: Clock,
    'file-text': FileText,
    award: Award,
    'bar-chart': BarChart2,
    'check-circle': CheckCircle2,
    history: History,
};

export default function AppLayout({ title, children }) {
    const { url, props } = usePage();
    const user = props.auth?.user;
    const navGroups = props.auth?.navigation || [];
    const notifications = props.notifications || { unread_count: 0, recent: [] };
    const flash = props.flash || {};

    const [sidebarOpen, setSidebarOpen] = useState(true);
    const [mobileDrawerOpen, setMobileDrawerOpen] = useState(false);
    const [collapsedGroups, setCollapsedGroups] = useState({});
    const [notifOpen, setNotifOpen] = useState(false);
    const [profileOpen, setProfileOpen] = useState(false);
    const [isFullscreen, setIsFullscreen] = useState(false);

    const notifRef = useRef(null);
    const profileRef = useRef(null);

    useEffect(() => {
        const handleOutside = (e) => {
            if (notifRef.current && !notifRef.current.contains(e.target)) setNotifOpen(false);
            if (profileRef.current && !profileRef.current.contains(e.target)) setProfileOpen(false);
        };
        const handleKey = (e) => {
            if (e.key === 'Escape') {
                setNotifOpen(false);
                setProfileOpen(false);
                setMobileDrawerOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleKey);
        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleKey);
        };
    }, []);

    useEffect(() => {
        if (!mobileDrawerOpen) return undefined;
        lockBodyScroll();
        const desktopMedia = window.matchMedia('(min-width: 1024px)');
        const handleDesktopSwitch = (e) => {
            if (e.matches) setMobileDrawerOpen(false);
        };
        desktopMedia.addEventListener?.('change', handleDesktopSwitch);
        return () => {
            desktopMedia.removeEventListener?.('change', handleDesktopSwitch);
            unlockBodyScroll();
        };
    }, [mobileDrawerOpen]);

    const currentPath = url.split('?')[0];

    const isActive = (href) => {
        if (href === '/tiket') {
            return currentPath === '/tiket' || /^\/tiket\/\d+$/.test(currentPath);
        }
        return currentPath === href || currentPath.startsWith(`${href}/`);
    };

    const toggleFullscreen = () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.().then(() => setIsFullscreen(true)).catch(() => {});
        } else {
            document.exitFullscreen?.().then(() => setIsFullscreen(false)).catch(() => {});
        }
    };

    const handleLogout = () => {
        router.post('/logout');
    };

    const toggleGroup = (groupTitle) => {
        setCollapsedGroups((prev) => ({ ...prev, [groupTitle]: !prev[groupTitle] }));
    };

    const SidebarContent = ({ isMobile = false }) => (
        <div className="flex h-full flex-col bg-white border-r border-slate-200">
            <div className="px-4 py-4 border-b-2 border-amber-500/80">
                <div className="flex items-start justify-between gap-2">
                    <div className="flex items-center gap-3 min-w-0">
                        <BrandMark size="md" />
                        <div className="min-w-0">
                            <p className="text-[11px] font-bold tracking-wide text-slate-900 leading-tight">
                                MANAJEMEN SERVIS
                            </p>
                            <p className="text-xs font-bold text-amber-700 leading-tight mt-0.5">
                                Servis & Gudang TIK
                            </p>
                            <p className="text-[10px] font-medium text-slate-600 leading-tight mt-0.5">
                                Ditjen Kuathan Kemhan RI
                            </p>
                        </div>
                    </div>
                    {isMobile && (
                        <button
                            type="button"
                            onClick={() => setMobileDrawerOpen(false)}
                            aria-label="Tutup menu navigasi"
                            className="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"
                        >
                            <X className="h-5 w-5" aria-hidden="true" />
                        </button>
                    )}
                </div>
            </div>

            <nav aria-label="Menu utama" scroll-region="" className="flex-1 overflow-y-auto overscroll-contain px-3 py-4 space-y-4">
                <div>
                    <Link
                        href="/dashboard"
                        prefetch
                        onClick={() => isMobile && setMobileDrawerOpen(false)}
                        className={`flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition-all duration-150 active:scale-[0.98] ${
                            isActive('/dashboard')
                                ? 'bg-[#991B1B] text-white shadow-xs'
                                : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                        }`}
                    >
                        <LayoutDashboard className="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>Dashboard</span>
                    </Link>
                </div>

                {navGroups.map((group) => {
                    const isCollapsed = !!collapsedGroups[group.title];
                    return (
                        <div key={group.title}>
                            <button
                                type="button"
                                onClick={() => toggleGroup(group.title)}
                                aria-expanded={!isCollapsed}
                                className="flex w-full items-center justify-between px-3 py-1.5 text-[11px] font-semibold tracking-wider text-slate-500 transition-colors duration-150 hover:text-slate-800"
                            >
                                <span>{group.title}</span>
                                <ChevronDown
                                    className={`h-3.5 w-3.5 transition-transform duration-200 ease-out ${isCollapsed ? '-rotate-90' : ''}`}
                                    aria-hidden="true"
                                />
                            </button>
                            <div className="nav-accordion" data-collapsed={isCollapsed ? 'true' : 'false'}>
                                <ul className="overflow-hidden mt-1 space-y-0.5" aria-hidden={isCollapsed}>
                                    {group.items.map((item) => {
                                        const IconComp = ICONS[item.icon] || FileText;
                                        const active = isActive(item.href);
                                        return (
                                            <li key={item.href}>
                                                <Link
                                                    href={item.href}
                                                    prefetch
                                                    tabIndex={isCollapsed ? -1 : 0}
                                                    onClick={() => isMobile && setMobileDrawerOpen(false)}
                                                    className={`flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-all duration-150 active:scale-[0.98] ${
                                                        active
                                                            ? 'bg-[#991B1B] text-white shadow-xs'
                                                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                                                    }`}
                                                >
                                                    <span className="flex items-center gap-2.5 min-w-0">
                                                        <IconComp className="h-4 w-4 shrink-0" aria-hidden="true" />
                                                        <span className="truncate">{item.label}</span>
                                                    </span>
                                                    {item.badge > 0 && (
                                                        <span
                                                            className={`inline-flex min-w-[20px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums shrink-0 ${
                                                                active
                                                                    ? 'bg-white/20 text-white'
                                                                    : 'bg-amber-100 text-amber-900'
                                                            }`}
                                                        >
                                                            {item.badge > 99 ? '99+' : item.badge}
                                                        </span>
                                                    )}
                                                </Link>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </div>
                        </div>
                    );
                })}
            </nav>
        </div>
    );

    const initials = (user?.name || 'U')
        .split(' ')
        .map((s) => s[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();

    return (
        <div className="min-h-screen flex bg-[#F4F6F9] text-slate-900 overflow-x-clip">
            <Head title={title} />

            {/* Desktop Sidebar */}
            <aside
                className={`hidden lg:block shrink-0 transition-[width] duration-250 ease-out ${
                    sidebarOpen ? 'w-[260px]' : 'w-0 overflow-hidden'
                }`}
            >
                <div
                    className={`fixed inset-y-0 left-0 w-[260px] z-30 transition-transform duration-250 ease-out ${
                        sidebarOpen ? 'translate-x-0' : '-translate-x-full pointer-events-none'
                    }`}
                    aria-hidden={!sidebarOpen}
                >
                    <SidebarContent />
                </div>
            </aside>

            {/* Mobile Drawer */}
            {mobileDrawerOpen && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Menu navigasi"
                    className="fixed inset-0 z-50 flex lg:hidden bg-slate-950/55 overscroll-contain animate-modal-backdrop"
                    onClick={(e) => {
                        if (e.target === e.currentTarget) setMobileDrawerOpen(false);
                    }}
                >
                    <div className="w-[280px] max-w-[85vw] h-full animate-drawer-in">
                        <SidebarContent isMobile />
                    </div>
                </div>
            )}

            {/* Right Column */}
            <div className="flex flex-1 min-w-0 flex-col">
                <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 lg:px-6">
                    <div className="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            onClick={() => {
                                if (window.innerWidth < 1024) {
                                    setMobileDrawerOpen(true);
                                } else {
                                    setSidebarOpen((v) => !v);
                                }
                            }}
                            aria-label="Toggle menu navigasi"
                            className="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-700 transition-colors duration-150 hover:bg-slate-100 active:scale-95"
                        >
                            <Menu className="h-5 w-5" aria-hidden="true" />
                        </button>
                        <p className="text-base font-semibold text-slate-900 truncate">{title}</p>
                    </div>

                    <div className="flex items-center gap-2">
                        {/* Notification Dropdown */}
                        <div className="relative" ref={notifRef}>
                            <button
                                type="button"
                                onClick={() => {
                                    setNotifOpen((v) => !v);
                                    setProfileOpen(false);
                                }}
                                aria-label="Notifikasi"
                                aria-expanded={notifOpen}
                                className="relative inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-700 transition-colors duration-150 hover:bg-slate-100 active:scale-95"
                            >
                                <Bell className="h-5 w-5" aria-hidden="true" />
                                {notifications.unread_count > 0 && (
                                    <span className="absolute right-1.5 top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#991B1B] px-1 text-[10px] font-bold text-white tabular-nums">
                                        {notifications.unread_count > 9 ? '9+' : notifications.unread_count}
                                    </span>
                                )}
                            </button>

                            {notifOpen && (
                                <div className="absolute right-0 mt-2 w-80 max-w-[90vw] origin-top-right rounded-xl border border-slate-200 bg-white shadow-lg animate-dropdown-in">
                                    <div className="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                                        <span className="text-sm font-semibold text-slate-900">Notifikasi</span>
                                        <Link
                                            href="/notifikasi"
                                            onClick={() => setNotifOpen(false)}
                                            className="text-xs font-semibold text-[#991B1B] hover:underline"
                                        >
                                            Lihat semua
                                        </Link>
                                    </div>
                                    <ul className="max-h-72 divide-y divide-slate-100 overflow-y-auto overscroll-contain">
                                        {notifications.recent.length === 0 ? (
                                            <li className="px-4 py-6 text-center text-sm text-slate-500">
                                                Belum ada notifikasi.
                                            </li>
                                        ) : (
                                            notifications.recent.map((item) => (
                                                <li key={item.id} className="px-4 py-3 transition-colors duration-150 hover:bg-slate-50">
                                                    <Link
                                                        href={item.action_url || '/notifikasi'}
                                                        onClick={() => setNotifOpen(false)}
                                                        className="block"
                                                    >
                                                        <p className="text-sm font-medium text-slate-900">{item.title}</p>
                                                        <p className="mt-0.5 text-xs text-slate-600 line-clamp-2">{item.body}</p>
                                                        <p className="mt-1 text-[11px] text-slate-500">{item.created_at_human}</p>
                                                    </Link>
                                                </li>
                                            ))
                                        )}
                                    </ul>
                                </div>
                            )}
                        </div>

                        {/* Fullscreen Button */}
                        <button
                            type="button"
                            onClick={toggleFullscreen}
                            aria-label={isFullscreen ? 'Keluar layar penuh' : 'Layar penuh'}
                            className="hidden sm:inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-700 transition-colors duration-150 hover:bg-slate-100 active:scale-95"
                        >
                            {isFullscreen ? (
                                <Minimize2 className="h-4 w-4" aria-hidden="true" />
                            ) : (
                                <Maximize2 className="h-4 w-4" aria-hidden="true" />
                            )}
                        </button>

                        {/* Profile Dropdown */}
                        <div className="relative" ref={profileRef}>
                            <button
                                type="button"
                                onClick={() => {
                                    setProfileOpen((v) => !v);
                                    setNotifOpen(false);
                                }}
                                aria-expanded={profileOpen}
                                className="flex min-h-[44px] items-center gap-2.5 rounded-lg px-2 py-1.5 text-left transition-colors duration-150 hover:bg-slate-100 active:scale-[0.98]"
                            >
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-red-200 bg-red-50 text-xs font-bold text-[#991B1B]">
                                    {initials}
                                </span>
                                <div className="hidden md:block leading-tight">
                                    <p className="text-sm font-semibold text-slate-900">{user?.name}</p>
                                    <p className="text-xs text-slate-600">
                                        {user?.role_label}
                                        {user?.username ? ` · @${user.username}` : ''}
                                    </p>
                                </div>
                                <ChevronDown
                                    className={`h-4 w-4 text-slate-500 transition-transform duration-200 ${profileOpen ? 'rotate-180' : ''}`}
                                    aria-hidden="true"
                                />
                            </button>

                            {profileOpen && (
                                <div className="absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg animate-dropdown-in">
                                    <div className="border-b border-slate-100 px-4 py-2.5 md:hidden">
                                        <p className="text-sm font-semibold text-slate-900">{user?.name}</p>
                                        <p className="text-xs text-slate-600">{user?.role_label}</p>
                                    </div>
                                    <Link
                                        href="/two-factor"
                                        onClick={() => setProfileOpen(false)}
                                        className="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                                    >
                                        <Shield className="h-4 w-4 text-slate-500" aria-hidden="true" />
                                        <span>Profil & Keamanan</span>
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={handleLogout}
                                        className="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm font-medium text-[#991B1B] transition-colors duration-150 hover:bg-red-50"
                                    >
                                        <LogOut className="h-4 w-4" aria-hidden="true" />
                                        <span>Keluar</span>
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </header>

                <main className="flex-1 p-4 lg:p-6">
                    {flash.success && (
                        <div
                            role="status"
                            className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 animate-alert-in"
                        >
                            {flash.success}
                        </div>
                    )}
                    {flash.error && (
                        <div
                            role="alert"
                            className="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 animate-alert-in"
                        >
                            {flash.error}
                        </div>
                    )}

                    <div key={currentPath} className="animate-page-enter">
                        {children}
                    </div>
                </main>

                <footer className="border-t border-slate-200 bg-white px-4 py-3 text-center text-xs text-slate-600">
                    Aplikasi Manajemen Servis Hardware & Log Gudang - Direktorat Jenderal Kekuatan Pertahanan, Kementerian Pertahanan Republik Indonesia (2026)
                </footer>
            </div>
        </div>
    );
}
