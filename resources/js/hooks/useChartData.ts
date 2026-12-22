import axios from 'axios';
import { useCallback, useEffect, useState } from 'react';

import type { ChartData, TimeFilter } from '@/types';

interface UseChartDataResult {
    data: ChartData | null;
    loading: boolean;
    error: boolean;
    reload: () => void;
}

/** The viewer's runtime filters for a widget. */
export interface ChartDataFilters {
    timeFilter?: TimeFilter;
    /** Inclusive period-date range (Y-m-d). */
    from?: string;
    to?: string;
    /** Dashboard scope filters — restrict data to a department / management system. */
    departmentId?: number | null;
    managementSystemId?: number | null;
}

/**
 * Fetches a widget's resolved data from the ChartData endpoint — the sanctioned in-page XHR
 * (Arch §10.1), so each widget loads its (server-cached) data lazily and independently. The
 * `filters` (time grouping + a from/to period-date range) become query params (the server caches
 * per filter set). Exposes the four UI states the WidgetCard renders; `reload` re-fetches.
 */
export function useChartData(widgetId: number, filters: ChartDataFilters = {}): UseChartDataResult {
    const { timeFilter, from, to, departmentId, managementSystemId } = filters;
    const [data, setData] = useState<ChartData | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(false);
    const [nonce, setNonce] = useState(0);

    const reload = useCallback(() => setNonce((value) => value + 1), []);

    useEffect(() => {
        let cancelled = false;

        // Wrapped in an async function so the status resets aren't synchronous setState in the
        // effect body (they run as the fetch progresses).
        const load = async (): Promise<void> => {
            setLoading(true);
            setError(false);
            try {
                const params: Record<string, string> = {};
                if (timeFilter) params.time_filter = timeFilter;
                if (from) params.from = from;
                if (to) params.to = to;
                if (departmentId) params.department_id = String(departmentId);
                if (managementSystemId) params.management_system_id = String(managementSystemId);

                const { data: payload } = await axios.get<ChartData>(`/analytics/widgets/${widgetId}/data`, {
                    params,
                });
                if (!cancelled) {
                    setData(payload);
                }
            } catch {
                if (!cancelled) {
                    setError(true);
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        };

        void load();

        return () => {
            cancelled = true;
        };
    }, [widgetId, timeFilter, from, to, departmentId, managementSystemId, nonce]);

    return { data, loading, error, reload };
}
