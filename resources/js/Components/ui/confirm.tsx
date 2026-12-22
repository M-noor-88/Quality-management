import { AlertTriangle, HelpCircle } from 'lucide-react';
import { createContext, useCallback, useContext, useRef, useState, type ReactNode } from 'react';

import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { cn } from '@/lib/utils';

/** What a confirmation asks. All fields are optional — sensible defaults fill the gaps. */
export interface ConfirmOptions {
    title?: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    /** Use the destructive (red) treatment + warning icon — for deletes and the like. */
    destructive?: boolean;
}

type ConfirmFn = (options?: ConfirmOptions) => Promise<boolean>;

const ConfirmContext = createContext<ConfirmFn | null>(null);

/**
 * Last-resort fallback for when a component is rendered outside the provider (e.g. an isolated
 * unit test): degrade to the native dialog so behaviour is preserved and nothing throws. The real
 * app always mounts ConfirmProvider at the root, so users only ever see the styled dialog.
 */
const fallbackConfirm: ConfirmFn = (options = {}) => {
    if (typeof window === 'undefined') {
        return Promise.resolve(false);
    }
    const message =
        [options.title, options.description].filter(Boolean).join('\n\n') || 'Are you sure?';

    return Promise.resolve(window.confirm(message));
};

interface DialogState extends ConfirmOptions {
    open: boolean;
}

/**
 * A modern, QMS-styled replacement for `window.confirm`, provided once at the app root. Exposes a
 * promise-based `useConfirm()` so call sites stay terse: `if (await confirm({...})) { … }`. Built on
 * the design-system Dialog (Radix) so it inherits focus-trapping, Escape/overlay-dismiss, and the
 * brand tokens. Dismissing (Cancel / Escape / overlay / ✕) resolves `false`.
 */
export function ConfirmProvider({ children }: { children: ReactNode }) {
    const [state, setState] = useState<DialogState>({ open: false });
    const resolver = useRef<((value: boolean) => void) | null>(null);

    const confirm = useCallback<ConfirmFn>(
        (options = {}) =>
            new Promise<boolean>((resolve) => {
                resolver.current = resolve;
                setState({ ...options, open: true });
            }),
        [],
    );

    function settle(result: boolean) {
        resolver.current?.(result);
        resolver.current = null;
        // Keep the text during the close animation — only flip `open`.
        setState((prev) => ({ ...prev, open: false }));
    }

    const destructive = state.destructive ?? false;
    const Icon = destructive ? AlertTriangle : HelpCircle;

    return (
        <ConfirmContext.Provider value={confirm}>
            {children}

            <Dialog open={state.open} onOpenChange={(open) => !open && settle(false)}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <div className="flex items-start gap-3">
                            <span
                                className={cn(
                                    'flex size-10 shrink-0 items-center justify-center rounded-full',
                                    destructive
                                        ? 'bg-destructive/12 text-destructive'
                                        : 'bg-primary/12 text-primary',
                                )}
                            >
                                <Icon className="size-5" aria-hidden />
                            </span>
                            <div className="space-y-1.5 pt-1">
                                <DialogTitle>{state.title ?? 'Are you sure?'}</DialogTitle>
                                {state.description && (
                                    <DialogDescription>{state.description}</DialogDescription>
                                )}
                            </div>
                        </div>
                    </DialogHeader>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => settle(false)}>
                            {state.cancelLabel ?? 'Cancel'}
                        </Button>
                        <Button
                            variant={destructive ? 'destructive' : 'primary'}
                            onClick={() => settle(true)}
                        >
                            {state.confirmLabel ?? 'Confirm'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </ConfirmContext.Provider>
    );
}

/** Returns a promise-based confirm function. Falls back to the native dialog outside the provider. */
export function useConfirm(): ConfirmFn {
    return useContext(ConfirmContext) ?? fallbackConfirm;
}
