import { useState } from 'react';

import { cn } from '@/lib/utils';

/**
 * QMS brand assets. The flat `QmsMark`/`QmsWordmark` are SVG so they stay crisp at any
 * size, theme from the design tokens (`--brand` orange, `--primary` navy), and never ship a
 * heavy raster into the app chrome. `QmsLogo` shows the official artwork from
 * `public/images/qms-logo.svg` and falls back to the wordmark if the file is absent — so
 * branded surfaces look complete before the asset is dropped in.
 */

/**
 * The flat "Q" monogram — orange ring, with the tail on `currentColor`
 * so the mark stays legible on any surface: white inside the dark brand chip
 * (`.sb-logo-mark` / `.brand-mark`), ink on a light one.
 */
export function QmsMark({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 32 32" fill="none" className={className} role="img" aria-label="QMS">
            <circle cx="14.5" cy="14.5" r="10" stroke="var(--accent)" strokeWidth="5" />
            <path
                d="M17.5 17.5 L27 27"
                stroke="currentColor"
                strokeWidth="5"
                strokeLinecap="round"
            />
        </svg>
    );
}

/**
 * The official QMS mark sized for app chrome — sidebars, headers. Shows the real
 * artwork from `public/images/qms-logo.svg` and degrades to the flat SVG monogram if the file
 * is missing, so the rail never shows a broken image. The orange mark reads cleanly on the dark
 * navy sidebar without a container.
 */
export function QmsBrandMark({ className }: { className?: string }) {
    const [failed, setFailed] = useState(false);

    if (failed) {
        return <QmsMark className={className} />;
    }

    return (
        <img
            src="/images/qms-logo.svg"
            alt="QMS"
            className={cn('object-contain', className)}
            onError={() => setFailed(true)}
        />
    );
}

/** Horizontal lockup: monogram + "QMS" + a small standards caption. Used in compact chrome. */
export function QmsWordmark({
    className,
    markClassName = 'size-9',
    subtitle = true,
}: {
    className?: string;
    markClassName?: string;
    subtitle?: boolean;
}) {
    return (
        <div className={cn('flex items-center gap-2.5', className)}>
            <QmsMark className={markClassName} />
            <div className="leading-none">
                <p className="text-lg font-semibold tracking-tight text-foreground">QMS</p>
                {subtitle && (
                    <p className="mt-1 text-[10px] font-medium uppercase tracking-[0.16em] text-muted-foreground">
                        Quality Standards
                    </p>
                )}
            </div>
        </div>
    );
}

/**
 * The official logo (vertical lockup) for hero surfaces. Falls back to the SVG wordmark
 * until `public/images/qms-logo.svg` exists, so welcome/auth pages never show a broken image.
 */
export function QmsLogo({
    className,
    fallbackClassName,
}: {
    className?: string;
    fallbackClassName?: string;
}) {
    const [failed, setFailed] = useState(false);

    if (failed) {
        return <QmsWordmark className={fallbackClassName} markClassName="size-12" />;
    }

    return (
        <img
            src="/images/qms-logo.svg"
            alt="QMS — Quality Management Platform"
            className={className}
            onError={() => setFailed(true)}
        />
    );
}
