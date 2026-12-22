import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { Toaster } from 'sonner';

import { ConfirmProvider } from '@/Components/ui/confirm';

const appName = import.meta.env.VITE_APP_NAME || 'QMS';

/**
 * Read the primary token so the Inertia progress bar stays token-driven (R-7). The design
 * tokens are literal colours, so the resolved value is used as-is.
 */
function primaryColor(): string {
    const fallback = '#1b294b';
    if (typeof window === 'undefined') return fallback;
    const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim();
    return primary === '' ? fallback : primary;
}

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) =>
        // Exclude colocated *.test.tsx files — they never resolve as a page, and bundling them would
        // drag @testing-library into production (a large dead-weight chunk).
        resolvePageComponent(
            `./Pages/${name}.tsx`,
            import.meta.glob(['./Pages/**/*.tsx', '!./Pages/**/*.test.tsx']),
        ),
    setup({ el, App, props }) {
        createRoot(el).render(
            <StrictMode>
                <ConfirmProvider>
                    <App {...props} />
                </ConfirmProvider>
                <Toaster position="top-right" richColors closeButton />
            </StrictMode>,
        );
    },
    progress: { color: primaryColor() },
});
