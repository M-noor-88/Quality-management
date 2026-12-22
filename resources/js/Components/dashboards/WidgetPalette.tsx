import { ChartColumnBig, GripVertical, Plus } from 'lucide-react';

import type { PaletteWidget } from '@/types';

interface WidgetPaletteProps {
    widgets: PaletteWidget[];
    onAdd: (widgetId: number) => void;
}

/**
 * The widgets not yet on this board (admin/manager only). Each entry is HTML5-draggable onto the
 * canvas — react-grid-layout's drop target — and also carries a keyboard-reachable Add button, so
 * composing a board never requires a mouse (Design §13).
 *
 * `designs/27_dashboards.html` puts this list in a modal. It stays inline here on purpose: a modal
 * covers the canvas, which would make the drag-onto-the-board gesture impossible.
 */
export function WidgetPalette({ widgets, onAdd }: WidgetPaletteProps) {
    return (
        <div className="card" style={{ marginBottom: 16 }}>
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ChartColumnBig />
                        </span>
                        Add a widget
                    </div>
                    <div className="subtitle">
                        {widgets.length === 0
                            ? 'Every widget in your library is already on this board'
                            : 'Drag one onto the board, or press Add to drop it at the end'}
                    </div>
                </div>
            </div>

            {widgets.length > 0 && (
                <div className="card-body">
                    <ul
                        style={{
                            display: 'flex',
                            flexWrap: 'wrap',
                            gap: 8,
                            listStyle: 'none',
                            margin: 0,
                            padding: 0,
                        }}
                    >
                        {widgets.map((widget) => (
                            <li key={widget.id}>
                                <div
                                    draggable
                                    onDragStart={(e) => {
                                        e.dataTransfer.setData('text/plain', String(widget.id));
                                        e.dataTransfer.effectAllowed = 'copy';
                                    }}
                                    style={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        gap: 6,
                                        background: 'var(--bg-2)',
                                        border: '1px solid var(--line-soft)',
                                        borderRadius: 999,
                                        paddingInlineStart: 10,
                                        paddingInlineEnd: 4,
                                        paddingBlock: 4,
                                    }}
                                >
                                    <GripVertical
                                        size={14}
                                        style={{ cursor: 'grab', color: 'var(--muted)' }}
                                        aria-hidden
                                    />
                                    <span
                                        style={{
                                            fontSize: 12.5,
                                            fontWeight: 600,
                                            color: 'var(--ink)',
                                            maxWidth: '14rem',
                                            overflow: 'hidden',
                                            textOverflow: 'ellipsis',
                                            whiteSpace: 'nowrap',
                                        }}
                                    >
                                        {widget.name}
                                    </span>
                                    <button
                                        type="button"
                                        className="row-menu-btn"
                                        onClick={() => onAdd(widget.id)}
                                        title={`Add ${widget.name} to this board`}
                                        aria-label={`Add ${widget.name} to this board`}
                                    >
                                        <Plus aria-hidden />
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}
