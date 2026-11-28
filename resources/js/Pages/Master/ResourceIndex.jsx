import React, { useMemo, useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowUpDown, Columns, KeyRound, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Modal from '../../Components/Modal';
import { StatusBadge } from '../../Components/StatusBadge';

export default function ResourceIndex({
    resource,
    title,
    subtitle,
    singularLabel,
    canManage,
    supportsSatkerAccount = false,
    filters,
    rows,
    columns,
    formFields,
}) {
    const [searchText, setSearchText] = useState(filters.search || '');
    const [colMenuOpen, setColMenuOpen] = useState(false);
    const [hiddenCols, setHiddenCols] = useState({});
    const [modalMode, setModalMode] = useState(null);
    const [editingRow, setEditingRow] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [satkerModalUnit, setSatkerModalUnit] = useState(null);

    const buildDefaults = useMemo(() => {
        const obj = {};
        formFields.forEach((f) => {
            if (f.type === 'checkbox') obj[f.name] = f.default ?? true;
            else if (f.type === 'number') obj[f.name] = f.default ?? 0;
            else obj[f.name] = f.default ?? '';
        });
        return obj;
    }, [formFields]);

    const form = useForm(buildDefaults);
    const satkerForm = useForm({
        name: '',
        username: '',
        email: '',
        password: '',
        is_active: true,
    });

    const applyQuery = (overrides = {}) => {
        router.get(
            `/master/${resource}`,
            {
                search: searchText,
                sort: filters.sort,
                dir: filters.dir,
                ...overrides,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleSort = (colKey) => {
        const nextDir = filters.sort === colKey && filters.dir === 'asc' ? 'desc' : 'asc';
        applyQuery({ sort: colKey, dir: nextDir });
    };

    const openCreate = () => {
        form.clearErrors();
        form.setData(buildDefaults);
        setEditingRow(null);
        setModalMode('create');
    };

    const openEdit = (row) => {
        form.clearErrors();
        const next = { ...buildDefaults };
        formFields.forEach((f) => {
            if (f.type === 'password') {
                next[f.name] = '';
            } else if (row[f.name] !== undefined && row[f.name] !== null) {
                next[f.name] = row[f.name] === '-' ? '' : row[f.name];
            } else {
                next[f.name] = f.type === 'checkbox' ? false : '';
            }
        });
        form.setData(next);
        setEditingRow(row);
        setModalMode('edit');
    };

    const openSatkerAccountModal = (unitRow) => {
        satkerForm.clearErrors();
        const existing = unitRow.satker_account;
        const slugSuggestion = (unitRow.kode || 'satker').toLowerCase().replace(/[^a-z0-9._-]/g, '_');
        satkerForm.setData({
            name: existing?.name || `Akun Satker ${unitRow.short_name || unitRow.name}`,
            username: existing?.username || slugSuggestion,
            email: existing?.email || `${slugSuggestion.replace(/_/g, '.')}@kuathan.go.id`,
            password: '',
            is_active: existing ? Boolean(existing.is_active) : true,
        });
        setSatkerModalUnit(unitRow);
    };

    const handleSatkerAccountSubmit = (e) => {
        e.preventDefault();
        if (!satkerModalUnit) return;
        satkerForm.post(`/master/unit/${satkerModalUnit.id}/akun-satker`, {
            preserveScroll: true,
            onSuccess: () => setSatkerModalUnit(null),
        });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (modalMode === 'create') {
            form.post(`/master/${resource}`, {
                preserveScroll: true,
                onSuccess: () => setModalMode(null),
            });
        } else if (modalMode === 'edit' && editingRow) {
            form.put(`/master/${resource}/${editingRow.id}`, {
                preserveScroll: true,
                onSuccess: () => setModalMode(null),
            });
        }
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/master/${resource}/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    const visibleColumns = columns.filter((c) => !hiddenCols[c.key]);

    return (
        <AppLayout title={title}>
            <div className="space-y-5">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">{title}</h1>
                        <p className="mt-0.5 text-sm text-slate-600">{subtitle}</p>
                    </div>
                    {canManage && (
                        <button
                            type="button"
                            onClick={openCreate}
                            className="inline-flex items-center justify-center gap-2 rounded-lg bg-[#991B1B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#7F1D1D] transition-colors shrink-0"
                        >
                            <Plus className="h-4 w-4" aria-hidden="true" />
                            <span>Tambah {singularLabel} Baru</span>
                        </button>
                    )}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white">
                    {/* Toolbar */}
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyQuery({ page: 1 });
                            }}
                            className="flex flex-1 min-w-[220px] max-w-md items-center gap-2"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                <input
                                    type="search"
                                    aria-label={`Cari ${singularLabel}`}
                                    value={searchText}
                                    onChange={(e) => setSearchText(e.target.value)}
                                    placeholder={`Cari ${singularLabel.toLowerCase()}...`}
                                    className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400"
                                />
                            </div>
                            <button
                                type="submit"
                                className="rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100"
                            >
                                Cari
                            </button>
                        </form>

                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => setColMenuOpen((v) => !v)}
                                aria-expanded={colMenuOpen}
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                <Columns className="h-4 w-4" aria-hidden="true" />
                                <span>Kolom</span>
                            </button>
                            {colMenuOpen && (
                                <div className="absolute right-0 z-10 mt-2 w-48 rounded-xl border border-slate-200 bg-white p-2 shadow-lg space-y-1">
                                    {columns.map((c) => (
                                        <label
                                            key={c.key}
                                            className="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-slate-700 hover:bg-slate-50"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={!hiddenCols[c.key]}
                                                onChange={() =>
                                                    setHiddenCols((prev) => ({ ...prev, [c.key]: !prev[c.key] }))
                                                }
                                                className="h-4 w-4 accent-[#991B1B]"
                                            />
                                            <span>{c.label}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Table */}
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <tr>
                                    {visibleColumns.map((col) => (
                                        <th key={col.key} className="px-4 py-3 whitespace-nowrap">
                                            {col.sortable ? (
                                                <button
                                                    type="button"
                                                    onClick={() => handleSort(col.key)}
                                                    className="inline-flex items-center gap-1 hover:text-slate-900"
                                                >
                                                    <span>{col.label}</span>
                                                    <ArrowUpDown className="h-3 w-3" aria-hidden="true" />
                                                </button>
                                            ) : (
                                                col.label
                                            )}
                                        </th>
                                    ))}
                                    {canManage && <th className="px-4 py-3 text-right whitespace-nowrap">Aksi</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {rows.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={visibleColumns.length + (canManage ? 1 : 0)}
                                            className="px-4 py-12 text-center text-sm text-slate-500"
                                        >
                                            Belum ada data {singularLabel.toLowerCase()}.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            {visibleColumns.map((col) => (
                                                <td
                                                    key={col.key}
                                                    className={`px-4 py-3 text-slate-800 ${col.mono ? 'font-mono text-xs tabular-nums' : ''}`}
                                                >
                                                    {col.type === 'status' ? (
                                                        <StatusBadge
                                                            label={row[col.key] ? 'Aktif' : 'Nonaktif'}
                                                            tone={row[col.key] ? 'emerald' : 'slate'}
                                                        />
                                                    ) : col.type === 'boolean' ? (
                                                        row[col.key] ? 'Ya' : 'Tidak'
                                                    ) : (
                                                        row[col.key] ?? '-'
                                                    )}
                                                </td>
                                            ))}
                                            {canManage && (
                                                <td className="px-4 py-3 text-right whitespace-nowrap">
                                                    <div className="inline-flex items-center gap-1">
                                                        {supportsSatkerAccount && (
                                                            <button
                                                                type="button"
                                                                onClick={() => openSatkerAccountModal(row)}
                                                                className={`inline-flex h-9 items-center gap-1.5 rounded-lg border px-2.5 text-xs font-semibold transition-colors ${
                                                                    row.satker_account
                                                                        ? 'border-slate-300 bg-white text-slate-700 hover:border-[#991B1B] hover:text-[#991B1B]'
                                                                        : 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100'
                                                                }`}
                                                            >
                                                                <KeyRound className="h-3.5 w-3.5" aria-hidden="true" />
                                                                <span>{row.satker_account ? 'Kelola Akun' : 'Buat Akun'}</span>
                                                            </button>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => openEdit(row)}
                                                            aria-label={`Ubah ${row.name || row.kode}`}
                                                            className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                                        >
                                                            <Pencil className="h-4 w-4" aria-hidden="true" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setDeleteTarget(row)}
                                                            aria-label={`Hapus ${row.name || row.kode}`}
                                                            className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 hover:bg-red-50 hover:text-[#991B1B]"
                                                        >
                                                            <Trash2 className="h-4 w-4" aria-hidden="true" />
                                                        </button>
                                                    </div>
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                        <p className="tabular-nums">
                            Menampilkan {rows.from || 0} sampai {rows.to || 0} dari {rows.total} data
                        </p>
                        <nav aria-label="Navigasi halaman" className="flex items-center gap-1">
                            {rows.links.map((link, idx) =>
                                link.url ? (
                                    <Link
                                        key={idx}
                                        href={link.url}
                                        preserveScroll
                                        className={`rounded-md border px-2.5 py-1.5 text-xs font-medium ${
                                            link.active
                                                ? 'border-[#991B1B] bg-[#991B1B] text-white'
                                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ) : (
                                    <span
                                        key={idx}
                                        className="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-400"
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                )
                            )}
                        </nav>
                    </div>
                </div>
            </div>

            {/* Create / Edit Modal */}
            <Modal
                open={modalMode !== null}
                onClose={() => setModalMode(null)}
                title={modalMode === 'edit' ? `Ubah ${singularLabel}` : `Tambah ${singularLabel}`}
            >
                <form onSubmit={handleSubmit} className="space-y-4">
                    {formFields.map((field) => {
                        const fieldId = `field-${field.name}`;
                        const isReq = field.required || (field.requiredOnCreate && modalMode === 'create');
                        if (field.type === 'checkbox') {
                            return (
                                <label key={field.name} htmlFor={fieldId} className="flex items-center gap-2.5 text-sm text-slate-800">
                                    <input
                                        id={fieldId}
                                        type="checkbox"
                                        checked={!!form.data[field.name]}
                                        onChange={(e) => form.setData(field.name, e.target.checked)}
                                        className="h-4 w-4 rounded accent-[#991B1B]"
                                    />
                                    <span>{field.label}</span>
                                </label>
                            );
                        }
                        if (field.type === 'select') {
                            return (
                                <div key={field.name}>
                                    <label htmlFor={fieldId} className="block text-sm font-medium text-slate-700">
                                        {field.label}
                                        {isReq && <span className="text-[#991B1B]"> *</span>}
                                    </label>
                                    <select
                                        id={fieldId}
                                        required={isReq}
                                        value={form.data[field.name] ?? ''}
                                        onChange={(e) => form.setData(field.name, e.target.value)}
                                        className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                    >
                                        {!isReq && <option value="">Pilih {field.label}</option>}
                                        {field.options?.map((opt) => (
                                            <option key={opt.value} value={opt.value}>
                                                {opt.label}
                                            </option>
                                        ))}
                                    </select>
                                    {form.errors[field.name] && (
                                        <p className="mt-1 text-xs text-[#991B1B]">{form.errors[field.name]}</p>
                                    )}
                                </div>
                            );
                        }
                        return (
                            <div key={field.name}>
                                <label htmlFor={fieldId} className="block text-sm font-medium text-slate-700">
                                    {field.label}
                                    {isReq && <span className="text-[#991B1B]"> *</span>}
                                </label>
                                <input
                                    id={fieldId}
                                    type={field.type}
                                    step={field.step}
                                    required={isReq}
                                    value={form.data[field.name] ?? ''}
                                    onChange={(e) => form.setData(field.name, e.target.value)}
                                    placeholder={field.type === 'password' && modalMode === 'edit' ? 'Kosongkan jika tidak diubah' : ''}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                                />
                                {form.errors[field.name] && (
                                    <p className="mt-1 text-xs text-[#991B1B]">{form.errors[field.name]}</p>
                                )}
                            </div>
                        );
                    })}

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            onClick={() => setModalMode(null)}
                            className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Manage 1 Satker = 1 Account Modal */}
            <Modal
                open={satkerModalUnit !== null}
                onClose={() => setSatkerModalUnit(null)}
                title={satkerModalUnit?.satker_account ? 'Kelola Akun Satker' : 'Buat Akun Satker'}
                subtitle={satkerModalUnit ? `${satkerModalUnit.name} (1 Satker = 1 Akun bersama)` : null}
            >
                <form onSubmit={handleSatkerAccountSubmit} className="space-y-4">
                    <div>
                        <label htmlFor="satker-acc-name" className="block text-sm font-medium text-slate-700">
                            Nama Tampilan Akun <span className="text-[#991B1B]">*</span>
                        </label>
                        <input
                            id="satker-acc-name"
                            type="text"
                            required
                            value={satkerForm.data.name}
                            onChange={(e) => satkerForm.setData('name', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        />
                        {satkerForm.errors.name && <p className="mt-1 text-xs text-[#991B1B]">{satkerForm.errors.name}</p>}
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label htmlFor="satker-acc-username" className="block text-sm font-medium text-slate-700">
                                Username Login <span className="text-[#991B1B]">*</span>
                            </label>
                            <input
                                id="satker-acc-username"
                                type="text"
                                required
                                value={satkerForm.data.username}
                                onChange={(e) => satkerForm.setData('username', e.target.value)}
                                placeholder="Contoh: dit_fasjas"
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900"
                            />
                            {satkerForm.errors.username && <p className="mt-1 text-xs text-[#991B1B]">{satkerForm.errors.username}</p>}
                        </div>

                        <div>
                            <label htmlFor="satker-acc-email" className="block text-sm font-medium text-slate-700">
                                Email <span className="text-[#991B1B]">*</span>
                            </label>
                            <input
                                id="satker-acc-email"
                                type="email"
                                required
                                value={satkerForm.data.email}
                                onChange={(e) => satkerForm.setData('email', e.target.value)}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            />
                            {satkerForm.errors.email && <p className="mt-1 text-xs text-[#991B1B]">{satkerForm.errors.email}</p>}
                        </div>
                    </div>

                    <div>
                        <label htmlFor="satker-acc-pass" className="block text-sm font-medium text-slate-700">
                            Kata Sandi {!satkerModalUnit?.satker_account && <span className="text-[#991B1B]">*</span>}
                        </label>
                        <input
                            id="satker-acc-pass"
                            type="password"
                            required={!satkerModalUnit?.satker_account}
                            value={satkerForm.data.password}
                            onChange={(e) => satkerForm.setData('password', e.target.value)}
                            placeholder={satkerModalUnit?.satker_account ? 'Kosongkan jika tidak mereset kata sandi' : 'Minimal 8 karakter'}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                        />
                        {satkerForm.errors.password && <p className="mt-1 text-xs text-[#991B1B]">{satkerForm.errors.password}</p>}
                    </div>

                    <label htmlFor="satker-acc-active" className="flex items-center gap-2.5 text-sm text-slate-800">
                        <input
                            id="satker-acc-active"
                            type="checkbox"
                            checked={!!satkerForm.data.is_active}
                            onChange={(e) => satkerForm.setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded accent-[#991B1B]"
                        />
                        <span>Akun aktif dan dapat digunakan untuk login</span>
                    </label>

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            onClick={() => setSatkerModalUnit(null)}
                            className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={satkerForm.processing}
                            className="rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D] disabled:opacity-60"
                        >
                            {satkerForm.processing ? 'Menyimpan...' : 'Simpan Akun Satker'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Delete Confirmation Modal */}
            <Modal
                open={deleteTarget !== null}
                onClose={() => setDeleteTarget(null)}
                title={`Hapus ${singularLabel}`}
                maxWidth="max-w-md"
            >
                <p className="text-sm text-slate-700 leading-relaxed">
                    Yakin menghapus <strong>{deleteTarget?.name || deleteTarget?.kode}</strong>? Data yang masih digunakan tidak akan dihapus dan sistem menyarankan menonaktifkan statusnya.
                </p>
                <div className="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setDeleteTarget(null)}
                        className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={confirmDelete}
                        className="rounded-lg bg-[#991B1B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#7F1D1D]"
                    >
                        Hapus
                    </button>
                </div>
            </Modal>
        </AppLayout>
    );
}
