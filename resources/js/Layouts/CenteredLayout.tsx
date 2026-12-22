import type { ReactNode } from 'react';

import { QmsWordmark } from '@/Components/brand/Logo';

/** Full-screen centered container for standalone auth pages — branded with the QMS lockup. */
export function CenteredLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center gap-6 bg-background p-6">
            <QmsWordmark markClassName="size-10" />
            <div className="w-full max-w-md">{children}</div>
        </div>
    );
}
