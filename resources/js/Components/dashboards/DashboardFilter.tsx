import { SlidersHorizontal } from 'lucide-react';

import type { DashboardFilterOptions, DashboardFilters } from '@/types';

interface DashboardFilterProps {
    options: DashboardFilterOptions;
    filters: DashboardFilters;
    onChange: (filters: DashboardFilters) => void;
}

/**
 * The unified dashboard filter bar (Design §11.3), rebuilt on the design system's `.card` and
 * `.form-field` contract: a date range, a department and a management system, applied to **every**
 * widget on the board at once.
 *
 * Changes lift to the page, which threads them into each widget's data fetch, so the whole board
 * recomputes together rather than tile by tile.
 *
 * It is deliberately not a `.filter-toolbar` — that class is a four-column grid built around a
 * search box, and this bar carries four labelled controls with no search at all.
 */
export function DashboardFilter({ options, filters, onChange }: DashboardFilterProps) {
    const active = Boolean(
        filters.from || filters.to || filters.departmentId || filters.managementSystemId,
    );

    function update(patch: Partial<DashboardFilters>): void {
        onChange({ ...filters, ...patch });
    }

    return (
        <div className="card" style={{ marginBottom: 16 }}>
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <SlidersHorizontal />
                        </span>
                        Board filters
                    </div>
                    <div className="subtitle">Applied to every widget on this board at once</div>
                </div>
                {active && (
                    <button type="button" className="toolbar-btn" onClick={() => onChange({})}>
                        Clear
                    </button>
                )}
            </div>

            <div className="card-body">
                <div
                    style={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))',
                        gap: 14,
                    }}
                >
                    <div className="form-field" style={{ marginBottom: 0 }}>
                        <label htmlFor="dashboard-from">From</label>
                        <input
                            id="dashboard-from"
                            type="date"
                            className="form-input mono"
                            value={filters.from ?? ''}
                            max={filters.to || undefined}
                            onChange={(e) => update({ from: e.target.value || undefined })}
                        />
                    </div>

                    <div className="form-field" style={{ marginBottom: 0 }}>
                        <label htmlFor="dashboard-to">To</label>
                        <input
                            id="dashboard-to"
                            type="date"
                            className="form-input mono"
                            value={filters.to ?? ''}
                            min={filters.from || undefined}
                            onChange={(e) => update({ to: e.target.value || undefined })}
                        />
                    </div>

                    <div className="form-field" style={{ marginBottom: 0 }}>
                        <label htmlFor="dashboard-department">Department</label>
                        <select
                            id="dashboard-department"
                            className="form-select"
                            value={filters.departmentId ?? ''}
                            onChange={(e) =>
                                update({ departmentId: e.target.value ? Number(e.target.value) : null })
                            }
                        >
                            <option value="">All departments</option>
                            {options.departments.map((d) => (
                                <option key={d.id} value={d.id}>
                                    {d.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="form-field" style={{ marginBottom: 0 }}>
                        <label htmlFor="dashboard-ms">Management system</label>
                        <select
                            id="dashboard-ms"
                            className="form-select"
                            value={filters.managementSystemId ?? ''}
                            onChange={(e) =>
                                update({
                                    managementSystemId: e.target.value ? Number(e.target.value) : null,
                                })
                            }
                        >
                            <option value="">All systems</option>
                            {options.managementSystems.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {m.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>
            </div>
        </div>
    );
}
