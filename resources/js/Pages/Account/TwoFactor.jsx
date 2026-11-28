import React from 'react';
import { Shield } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

export default function TwoFactor({ globallyEnabled, userEnrolled }) {
    return (
        <AppLayout title="Profil & Keamanan">
            <div className="mx-auto max-w-2xl space-y-5">
                <div>
                    <h1 className="text-xl font-bold text-slate-900">Keamanan Akun</h1>
                    <p className="mt-0.5 text-sm text-slate-600">
                        Kelola autentikasi dua faktor (2FA) menggunakan aplikasi autentikator untuk akun Anda.
                    </p>
                </div>

                {!globallyEnabled && (
                    <div
                        role="status"
                        className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
                    >
                        Autentikasi dua faktor sedang dinonaktifkan secara global melalui konfigurasi server. Enrollment yang sudah ada tetap tersimpan dan tidak diminta saat masuk.
                    </div>
                )}

                <section className="rounded-xl border border-slate-200 bg-white p-6">
                    <div className="flex items-start gap-4">
                        <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                            <Shield className="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div className="flex-1">
                            <h2 className="text-base font-semibold text-slate-900">
                                {userEnrolled ? 'Autentikasi dua faktor aktif' : 'Autentikasi dua faktor belum aktif'}
                            </h2>
                            <p className="mt-1 text-sm text-slate-600 leading-relaxed">
                                Gunakan aplikasi autentikator (TOTP) untuk menghasilkan kode verifikasi tambahan saat masuk ke aplikasi.
                            </p>
                            <button
                                type="button"
                                disabled={!globallyEnabled}
                                className="mt-4 rounded-lg bg-[#991B1B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:bg-slate-200 disabled:text-slate-500"
                            >
                                Atur Aplikasi Autentikator
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
