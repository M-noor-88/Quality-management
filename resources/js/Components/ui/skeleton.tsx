import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

/** Loading placeholder that mimics content shape (Design §12, the Loading state). */
export function Skeleton({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('animate-pulse rounded-md bg-muted', className)} {...props} />;
}
