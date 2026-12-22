import type { CSSProperties, ReactNode } from 'react';

interface FilterPanelProps {
    open: boolean;
    onClear: () => void;
    /** Nothing to clear yet — the button stays visible but inert, so the panel doesn't jump. */
    clearDisabled?: boolean;
    children: ReactNode;
}

/**
 * The collapsible chip panel that sits under `FilterToolbar` (design-system.css
 * `.filter-panel`). Groups go in as children; the footer's "Clear" is always the last thing.
 */
export function FilterPanel({ open, onClear, clearDisabled = false, children }: FilterPanelProps) {
    return (
        <div className={`filter-panel${open ? ' show' : ''}`} hidden={!open}>
            {children}
            <div className="filter-foot">
                <button type="button" className="btn-secondary" onClick={onClear} disabled={clearDisabled}>
                    Clear filters
                </button>
            </div>
        </div>
    );
}

export interface FilterChipOption<T extends string> {
    value: T;
    label: string;
    /** A literal status colour for the chip's leading dot. Omit for the "All" chip. */
    color?: string;
}

interface FilterChipGroupProps<T extends string> {
    /** Uppercase mono data label — `ACCOUNT STATUS`, `SETUP`. */
    title: string;
    options: FilterChipOption<T>[];
    value: T;
    onChange: (value: T) => void;
}

/** One `.filter-group` of single-select chips. */
export function FilterChipGroup<T extends string>({ title, options, value, onChange }: FilterChipGroupProps<T>) {
    return (
        <div className="filter-group">
            <div className="filter-group-head">
                <span className="filter-group-title">{title}</span>
            </div>
            <div className="filter-chips" role="group" aria-label={title}>
                {options.map((option) => (
                    <button
                        key={option.value}
                        type="button"
                        className={`filter-chip${value === option.value ? ' on' : ''}`}
                        aria-pressed={value === option.value}
                        onClick={() => onChange(option.value)}
                    >
                        {option.color !== undefined && (
                            <span
                                className="filter-chip-dot"
                                style={{ '--chip-color': option.color } as CSSProperties}
                                aria-hidden
                            />
                        )}
                        {option.label}
                    </button>
                ))}
            </div>
        </div>
    );
}
