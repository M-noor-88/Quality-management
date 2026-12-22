import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
    type DragEndEvent,
} from '@dnd-kit/core';
import {
    arrayMove,
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { GripVertical } from 'lucide-react';
import { type CSSProperties, type ReactNode, useState } from 'react';

import { cn } from '@/lib/utils';

/** The drag-handle props a row spreads onto its grip button. */
type DragHandle = Pick<ReturnType<typeof useSortable>, 'attributes' | 'listeners'>;

interface SortableListProps<T extends { id: number }> {
    items: T[];
    /** Fired with the new full order of IDs after a drag (or keyboard move). */
    onReorder: (orderedIds: number[]) => void;
    renderItem: (item: T) => ReactNode;
    /** Accessible label for each grip button, e.g. "Reorder process". */
    handleLabel: string;
}

/**
 * Accessible 1D reorderable list (dnd-kit — Arch §11.2). Order is held locally for a smooth
 * drag and re-synced from props whenever the server returns a new order (the "derive state
 * from props" pattern — no effect loop). Keyboard reordering works via the grip button.
 */
export function SortableList<T extends { id: number }>({
    items,
    onReorder,
    renderItem,
    handleLabel,
}: SortableListProps<T>) {
    const serverIds = items.map((item) => item.id);
    const serverKey = serverIds.join(',');

    // Hold order locally for a smooth drag; re-sync when the server returns a new order
    // (the React "adjust state during render from a prop change" pattern — no effect loop).
    const [order, setOrder] = useState<number[]>(serverIds);
    const [syncedKey, setSyncedKey] = useState(serverKey);
    if (syncedKey !== serverKey) {
        setSyncedKey(serverKey);
        setOrder(serverIds);
    }

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const byId = new Map(items.map((item) => [item.id, item]));
    const ordered = order.map((id) => byId.get(id)).filter((item): item is T => item !== undefined);

    function handleDragEnd(event: DragEndEvent) {
        const { active, over } = event;
        if (over === null || active.id === over.id) {
            return;
        }
        const oldIndex = order.indexOf(Number(active.id));
        const newIndex = order.indexOf(Number(over.id));
        const next = arrayMove(order, oldIndex, newIndex);
        setOrder(next);
        onReorder(next);
    }

    return (
        <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
            <SortableContext items={order} strategy={verticalListSortingStrategy}>
                <ul className="space-y-1.5">
                    {ordered.map((item) => (
                        <SortableRow key={item.id} id={item.id} handleLabel={handleLabel}>
                            {renderItem(item)}
                        </SortableRow>
                    ))}
                </ul>
            </SortableContext>
        </DndContext>
    );
}

function SortableRow({
    id,
    handleLabel,
    children,
}: {
    id: number;
    handleLabel: string;
    children: ReactNode;
}) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id });

    const style: CSSProperties = {
        transform: CSS.Transform.toString(transform),
        transition,
    };

    const handle: DragHandle = { attributes, listeners };

    return (
        <li
            ref={setNodeRef}
            style={style}
            className={cn(
                'flex items-center gap-2 rounded-md border border-border bg-card px-2 py-1.5',
                isDragging && 'relative z-10 opacity-80 shadow-sm',
            )}
        >
            <button
                type="button"
                aria-label={handleLabel}
                className="flex size-7 shrink-0 cursor-grab touch-none items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring active:cursor-grabbing"
                {...handle.attributes}
                {...(handle.listeners ?? {})}
            >
                <GripVertical className="size-4" aria-hidden />
            </button>
            <div className="min-w-0 flex-1">{children}</div>
        </li>
    );
}
