import {
    DndContext,
    type DragEndEvent,
    KeyboardSensor,
    PointerSensor,
    useDraggable,
    useDroppable,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Clock, FileText, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export interface KanbanColumnDef {
    id: string;
    title: string;
    color?: string;
    description?: string | null;
}

export interface KanbanCardItem {
    id: number;
    uuid: string;
    reference_no: string;
    title: string;
    column_id: string;
    priority: string;
    status: string;
    version_lock: number;
    assigned_user?: string | null;
    department?: string | null;
    sla_status?: string | null;
    documents_count?: number;
    tasks_count?: number;
    href: string;
}

function DraggableCard({
    card,
    onKeyboardMove,
}: {
    card: KanbanCardItem;
    onKeyboardMove?: (card: KanbanCardItem) => void;
}) {
    const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
        id: `card-${card.id}`,
        data: { card },
    });

    const style = transform
        ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` }
        : undefined;

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...listeners}
            {...attributes}
            className={`rounded-md border bg-background p-3 text-sm shadow-xs transition hover:border-primary ${
                isDragging ? 'opacity-60 ring-2 ring-primary' : ''
            }`}
        >
            <div className="flex items-center justify-between gap-2">
                <span className="font-mono text-xs text-muted-foreground">{card.reference_no}</span>
                <Badge variant={card.priority === 'urgent' || card.priority === 'high' ? 'destructive' : 'outline'} className="text-[10px]">
                    {card.priority}
                </Badge>
            </div>
            <Link href={card.href} className="mt-1 block font-medium hover:underline">
                {card.title}
            </Link>
            <div className="mt-2 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                {card.department && <span>{card.department}</span>}
                {card.assigned_user && <span>• {card.assigned_user}</span>}
            </div>
            <div className="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                <div className="flex items-center gap-2">
                    <span className="inline-flex items-center gap-1"><FileText className="h-3 w-3" />{card.documents_count ?? 0}</span>
                    <span className="inline-flex items-center gap-1"><ShieldCheck className="h-3 w-3" />{card.tasks_count ?? 0}</span>
                    {card.sla_status && (
                        <span className="inline-flex items-center gap-1">
                            <Clock className="h-3 w-3" />
                            {card.sla_status}
                        </span>
                    )}
                </div>
                {onKeyboardMove && (
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        className="h-6 px-1.5 text-[11px]"
                        onClick={(e) => {
                            e.stopPropagation();
                            onKeyboardMove(card);
                        }}
                    >
                        Move
                    </Button>
                )}
            </div>
        </div>
    );
}

function DroppableColumn({
    column,
    cards,
    collapsed,
    onToggleCollapse,
    onKeyboardMove,
}: {
    column: KanbanColumnDef;
    cards: KanbanCardItem[];
    collapsed: boolean;
    onToggleCollapse: () => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
}) {
    const { setNodeRef, isOver } = useDroppable({
        id: `col-${column.id}`,
        data: { columnId: column.id },
    });

    if (collapsed) {
        return (
            <div className="flex w-12 shrink-0 flex-col items-center rounded-lg border bg-muted/40 py-3">
                <Button type="button" size="icon" variant="ghost" className="h-6 w-6" onClick={onToggleCollapse} aria-label={`Expand ${column.title}`}>
                    <ChevronRight className="h-4 w-4" />
                </Button>
                <Badge variant="secondary" className="my-2">{cards.length}</Badge>
                <span className="text-xs font-medium [writing-mode:vertical-rl]">{column.title}</span>
            </div>
        );
    }

    return (
        <Card
            ref={setNodeRef}
            className={`w-80 shrink-0 bg-muted/30 transition ${isOver ? 'ring-2 ring-primary' : ''}`}
        >
            <CardHeader className="pb-2">
                <CardTitle className="flex items-center justify-between text-xs font-semibold uppercase tracking-wide">
                    <span className="truncate">{column.title}</span>
                    <div className="flex items-center gap-1">
                        <Badge variant="secondary">{cards.length}</Badge>
                        <Button type="button" size="icon" variant="ghost" className="h-6 w-6" onClick={onToggleCollapse} aria-label={`Collapse ${column.title}`}>
                            <ChevronLeft className="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-2.5">
                {cards.length === 0 ? (
                    <div className="rounded-md border border-dashed p-4 text-center text-xs text-muted-foreground">
                        No records in this stage
                    </div>
                ) : (
                    cards.map((c) => <DraggableCard key={c.id} card={c} onKeyboardMove={onKeyboardMove} />)
                )}
            </CardContent>
        </Card>
    );
}

export function KanbanBoard({
    columns,
    cards,
    onCardMove,
    onKeyboardMove,
}: {
    columns: KanbanColumnDef[];
    cards: KanbanCardItem[];
    onCardMove?: (card: KanbanCardItem, targetColumnId: string) => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
}) {
    const [collapsedCols, setCollapsedCols] = useState<Record<string, boolean>>({});
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
        useSensor(KeyboardSensor),
    );

    const handleDragEnd = (event: DragEndEvent) => {
        const { active, over } = event;
        if (!over || !onCardMove) return;

        const card = active.data.current?.card as KanbanCardItem | undefined;
        const targetColId = over.data.current?.columnId as string | undefined;

        if (card && targetColId && card.column_id !== targetColId) {
            onCardMove(card, targetColId);
        }
    };

    return (
        <DndContext sensors={sensors} onDragEnd={handleDragEnd}>
            <div className="flex gap-4 overflow-x-auto pb-4">
                {columns.map((col) => (
                    <DroppableColumn
                        key={col.id}
                        column={col}
                        cards={cards.filter((c) => c.column_id === col.id)}
                        collapsed={Boolean(collapsedCols[col.id])}
                        onToggleCollapse={() =>
                            setCollapsedCols((prev) => ({ ...prev, [col.id]: !prev[col.id] }))
                        }
                        onKeyboardMove={onKeyboardMove}
                    />
                ))}
            </div>
        </DndContext>
    );
}
