import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

export function Card({ className, ...props }: ComponentProps<'div'>) {
    // Flat by default — borders order the layers, not shadows (Design §6.2).
    return (
        <div
            className={cn('rounded-lg border bg-card text-card-foreground', className)}
            {...props}
        />
    );
}

export function CardHeader({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('flex flex-col gap-1.5 p-6', className)} {...props} />;
}

export function CardTitle({ className, ...props }: ComponentProps<'h3'>) {
    return (
        // Heading content is always supplied by the consumer via children.
        // eslint-disable-next-line jsx-a11y/heading-has-content
        <h3
            className={cn('text-base font-semibold leading-none tracking-tight', className)}
            {...props}
        />
    );
}

export function CardDescription({ className, ...props }: ComponentProps<'p'>) {
    return <p className={cn('text-sm text-muted-foreground', className)} {...props} />;
}

export function CardContent({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('p-6 pt-0', className)} {...props} />;
}

export function CardFooter({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('flex items-center p-6 pt-0', className)} {...props} />;
}
