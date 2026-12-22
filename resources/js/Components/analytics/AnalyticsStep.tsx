import { WidgetWorkspace } from '@/Components/analytics/WidgetWorkspace';
import type { ChartSource, WidgetNode } from '@/types';

interface AnalyticsStepProps {
    widgets: WidgetNode[];
    sources: ChartSource[];
}

/**
 * Wizard Step 5b — build the dashboards' widgets from the fields and KPIs defined earlier. Shares
 * the WidgetWorkspace with the standalone Analytics page so both render from one contract, and
 * carries no card of its own: the workspace brings the design system's `.card` with it.
 */
export function AnalyticsStep({ widgets, sources }: AnalyticsStepProps) {
    return (
        <div>
            <div className="page-subtitle" style={{ marginBottom: 14 }}>
                Turn the fields and calculated fields you defined into charts. You&rsquo;ll arrange
                them on dashboards next.
            </div>
            <WidgetWorkspace widgets={widgets} sources={sources} />
        </div>
    );
}
