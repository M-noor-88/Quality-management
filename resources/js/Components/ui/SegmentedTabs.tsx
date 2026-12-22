import type { LucideIcon } from 'lucide-react';
import { useRef, type KeyboardEvent } from 'react';

export interface SegmentedTab {
    value: string;
    label: string;
    icon?: LucideIcon;
    /** A real count worth showing next to the label — omitted when zero. */
    count?: number;
}

interface SegmentedTabsProps {
    /** Namespaces the generated ids so two tab groups can share a page. */
    idBase: string;
    tabs: SegmentedTab[];
    value: string;
    onChange: (value: string) => void;
    ariaLabel: string;
    /**
     * When every tab renders into one reused panel rather than a panel each, pass that panel's
     * id — otherwise the inactive tabs' `aria-controls` point at elements that are not in the DOM.
     */
    sharedPanelId?: string;
    /** Tailwind utilities for the group's own box — e.g. `mb-0` when it shares a row. */
    className?: string;
}

export function tabId(idBase: string, value: string): string {
    return `${idBase}-tab-${value}`;
}

export function panelId(idBase: string, value: string): string {
    return `${idBase}-panel-${value}`;
}

/**
 * The design system's segmented tab group (`.tabs` > `.tab[.active]`), with the roving
 * tabindex and arrow-key navigation the WAI-ARIA tabs pattern asks for — the mockup's version
 * is a row of plain buttons, which works with a mouse but makes a keyboard user tab through
 * every option to reach the last one.
 *
 * The caller renders the panels and links them with `panelId()` / `tabId()`.
 */
export function SegmentedTabs({
    idBase,
    tabs,
    value,
    onChange,
    ariaLabel,
    sharedPanelId,
    className,
}: SegmentedTabsProps) {
    const buttons = useRef<(HTMLButtonElement | null)[]>([]);

    function onKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
        const current = tabs.findIndex((tab) => tab.value === value);
        if (current === -1) {
            return;
        }

        let next = current;
        if (event.key === 'ArrowRight') {
            next = (current + 1) % tabs.length;
        } else if (event.key === 'ArrowLeft') {
            next = (current - 1 + tabs.length) % tabs.length;
        } else if (event.key === 'Home') {
            next = 0;
        } else if (event.key === 'End') {
            next = tabs.length - 1;
        } else {
            return;
        }

        event.preventDefault();
        onChange(tabs[next].value);
        buttons.current[next]?.focus();
    }

    return (
        <div
            className={className === undefined ? 'tabs' : `tabs ${className}`}
            role="tablist"
            aria-label={ariaLabel}
        >
            {tabs.map((tab, index) => {
                const active = tab.value === value;
                const Icon = tab.icon;

                return (
                    <button
                        key={tab.value}
                        ref={(element) => {
                            buttons.current[index] = element;
                        }}
                        type="button"
                        role="tab"
                        id={tabId(idBase, tab.value)}
                        aria-selected={active}
                        aria-controls={sharedPanelId ?? panelId(idBase, tab.value)}
                        tabIndex={active ? 0 : -1}
                        className={`tab${active ? ' active' : ''}`}
                        onClick={() => onChange(tab.value)}
                        onKeyDown={onKeyDown}
                    >
                        {Icon !== undefined && <Icon aria-hidden />}
                        {tab.label}
                        {tab.count !== undefined && tab.count > 0 && (
                            <span className="toolbar-btn-count">{tab.count}</span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
