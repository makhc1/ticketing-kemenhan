import React from 'react';

export default function BrandMark({ size = 'md' }) {
    const dim = size === 'lg' ? 64 : 44;
    const sizeCls = size === 'lg' ? 'h-16 w-16' : 'h-11 w-11';

    return (
        <img
            src="/images/logo_kemhan.png"
            alt="Logo Kementerian Pertahanan Republik Indonesia"
            width={dim}
            height={dim}
            fetchPriority="high"
            className={`${sizeCls} shrink-0 object-contain select-none`}
        />
    );
}
