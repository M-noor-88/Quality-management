import { cn } from '@/lib/utils';

interface SwitchProps {
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    id?: string;
    disabled?: boolean;
    'aria-label'?: string;
    'aria-labelledby'?: string;
}

/**
 * A minimal accessible toggle (role="switch") — no extra dependency. Used for the field
 * editor's four toggles and the boolean FieldInput.
 */
export function Switch({ checked, onCheckedChange, id, disabled, ...aria }: SwitchProps) {
    return (
        <button
            type="button"
            role="switch"
            id={id}
            aria-checked={checked}
            disabled={disabled}
            onClick={() => onCheckedChange(!checked)}
            className={cn(
                'inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background',
                checked ? 'bg-primary' : 'bg-input',
                disabled && 'cursor-not-allowed opacity-50',
            )}
            {...aria}
        >
            <span
                className={cn(
                    'size-4 rounded-full bg-card shadow-sm transition-transform',
                    checked ? 'translate-x-4' : 'translate-x-0.5',
                )}
            />
        </button>
    );
}
