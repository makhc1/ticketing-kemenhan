import React from 'react';

const TONE_MAP = {
    slate: 'bg-slate-100 text-slate-800 border-slate-200',
    blue: 'bg-blue-50 text-blue-800 border-blue-200',
    amber: 'bg-amber-50 text-amber-900 border-amber-200',
    emerald: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    red: 'bg-red-50 text-red-900 border-red-200',
};

export function StatusBadge({ label, tone = 'slate' }) {
    const cls = TONE_MAP[tone] || TONE_MAP.slate;
    return (
        <span className={`inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap ${cls}`}>
            {label}
        </span>
    );
}

export function PriorityBadge({ priority }) {
    const tone = priority === 'Kritis'
        ? 'red'
        : priority === 'Tinggi'
            ? 'amber'
            : priority === 'Sedang'
                ? 'blue'
                : 'slate';
    return <StatusBadge label={priority || '-'} tone={tone} />;
}

export function SlaBadge({ state }) {
    const tone = state === 'Terlambat'
        ? 'red'
        : state === 'Mendekati'
            ? 'amber'
            : 'emerald';
    return <StatusBadge label={state || 'Aman'} tone={tone} />;
}
