import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

/**
 * Quiet status badges — very light tint + status-coloured text, no loud
 * borders (Design §3.2). Variants map to the product-wide status palette.
 */
const badgeVariants = cva(
    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium tabular-nums',
    {
        variants: {
            variant: {
                neutral: 'bg-muted text-muted-foreground',
                primary: 'bg-primary/12 text-primary',
                info: 'bg-info/12 text-info',
                success: 'bg-success/12 text-success',
                warning: 'bg-warning/12 text-warning-foreground',
                destructive: 'bg-destructive/12 text-destructive',
                violet: 'bg-chart-4/12 text-chart-4',
                outline: 'border border-border text-foreground',
            },
        },
        defaultVariants: {
            variant: 'neutral',
        },
    },
);

type BadgeProps = ComponentProps<'span'> & VariantProps<typeof badgeVariants>;

export function Badge({ className, variant, ...props }: BadgeProps) {
    return <span className={cn(badgeVariants({ variant }), className)} {...props} />;
}

export { badgeVariants, type BadgeProps };
