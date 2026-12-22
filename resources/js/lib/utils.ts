import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

/**
 * Merge conditional class names while letting later Tailwind utilities win
 * over earlier conflicting ones. The single place class strings are composed.
 */
export function cn(...inputs: ClassValue[]): string {
    return twMerge(clsx(inputs));
}
