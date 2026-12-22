import { router } from '@inertiajs/react';
import { Building2, Layers, Network, ShieldCheck, Workflow } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';

import { SegmentedTabs, type SegmentedTab } from '@/Components/ui/SegmentedTabs';
import type { DashboardScopeLink, ScopeType } from '@/types';

interface DashboardScopeSwitcherProps {
    links: DashboardScopeLink[];
    current: { scopeType: ScopeType; scopeId: number | null; name: string };
}

const key = (type: ScopeType, id: number | null): string => `${type}:${id ?? ''}`;

/** The levels a dashboard can sit at, in the order they nest. */
const LEVELS: { type: ScopeType; label: string; icon: LucideIcon }[] = [
    { type: 'company', label: 'Company', icon: Building2 },
    { type: 'management_system', label: 'Management systems', icon: ShieldCheck },
    { type: 'department', label: 'Departments', icon: Building2 },
    { type: 'process', label: 'Processes', icon: Network },
    { type: 'activity', label: 'Activities', icon: Workflow },
    { type: 'home', label: 'Home', icon: Layers },
];

/**
 * The board switcher — `designs/27_dashboards.html`'s `.tabs`, in two steps because the mockup's
 * flat tab strip assumes two boards and this app has one per scope: company, plus every management
 * system, plus every department.
 *
 * So the tabs pick the *level* and the chips underneath pick the scope at that level. A level
 * holding a single board (Company) navigates straight from its tab. If the current scope isn't in
 * the switcher — an activity or process board reached by URL — it is added as its own level so the
 * control still says where you are.
 */
export function DashboardScopeSwitcher({ links, current }: DashboardScopeSwitcherProps) {
    const value = key(current.scopeType, current.scopeId);
    const hasCurrent = links.some((link) => key(link.type, link.id) === value);

    const options: DashboardScopeLink[] = hasCurrent
        ? links
        : [{ type: current.scopeType, id: current.scopeId, name: current.name, href: '#' }, ...links];

    const levels = LEVELS.filter((level) => options.some((option) => option.type === level.type));
    const [level, setLevel] = useState<ScopeType>(current.scopeType);
    const scopes = options.filter((option) => option.type === level);

    function open(link: DashboardScopeLink) {
        if (link.href !== '#' && key(link.type, link.id) !== value) {
            router.get(link.href);
        }
    }

    function pickLevel(next: string) {
        const type = next as ScopeType;
        setLevel(type);

        // A level with exactly one board (Company) has nothing to choose underneath, so the tab
        // itself is the navigation.
        const only = options.filter((option) => option.type === type);
        if (only.length === 1) {
            open(only[0]);
        }
    }

    const tabs: SegmentedTab[] = levels.map((one) => ({
        value: one.type,
        label: one.label,
        icon: one.icon,
    }));

    return (
        <div>
            <SegmentedTabs
                idBase="dashboard-scope"
                tabs={tabs}
                value={level}
                onChange={pickLevel}
                ariaLabel="Dashboard level"
                sharedPanelId="dashboard-board"
                className={scopes.length > 1 ? 'mb-2' : undefined}
            />

            {scopes.length > 1 && (
                <div className="chip-row" role="group" aria-label="Board" style={{ marginBottom: 18 }}>
                    {scopes.map((scope) => {
                        const isCurrent = key(scope.type, scope.id) === value;

                        return (
                            <button
                                key={key(scope.type, scope.id)}
                                type="button"
                                className={`chip${isCurrent ? ' active' : ''}`}
                                aria-current={isCurrent ? 'page' : undefined}
                                onClick={() => open(scope)}
                            >
                                {scope.name}
                            </button>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
