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
import { router } from '@inertiajs/react';
import { CalendarClock, ChevronLeft, ChevronRight, Clock, FileText, ShieldCheck, User as UserIcon } from 'lucide-react';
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

export interface KanbanCardProgress {
    collectionPercent: number;
    verificationPercent: number;
    collected: number;
    total: number;
    missing: number;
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
    due_at?: string | null;
    documents_count?: number;
    tasks_count?: number;
    progress?: KanbanCardProgress | null;
    stage_meta?: string[];
    quick_action?: { label: string; href: string } | null;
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

    const handleCardClick = () => {
        if (isDragging) return;
        router.visit(card.href);
    };

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...listeners}
            {...attributes}
            role="link"
            tabIndex={0}
            onClick={handleCardClick}
            onKeyDown={(e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    handleCardClick();
                }
            }}
            data-testid={`kanban-card-${card.id}`}
            className={`group cursor-pointer rounded-lg border border-border bg-card p-3.5 text-sm text-card-foreground shadow-xs transition-all hover:border-primary/70 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-ring ${
                isDragging ? 'z-50 opacity-70 shadow-lg ring-2 ring-primary' : ''
            }`}
        >
            <div className="flex items-center justify-between gap-2">
                <span className="font-mono text-[11px] font-medium text-muted-foreground group-hover:text-primary">
                    {card.reference_no}
                </span>
                <Badge
                    variant={card.priority === 'urgent' || card.priority === 'high' ? 'destructive' : 'outline'}
                    className="text-[10px] capitalize"
                >
                    {card.priority}
                </Badge>
            </div>

            <p className="mt-1.5 line-clamp-2 font-semibold leading-snug text-foreground group-hover:text-primary">
                {card.title}
            </p>

            {(card.department || card.assigned_user) && (
                <div className="mt-2 flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
                    {card.department && (
                        <span className="max-w-full truncate rounded bg-muted px-1.5 py-0.5 font-medium text-foreground/80">
                            {card.department}
                        </span>
                    )}
                    {card.assigned_user && (
                        <span className="inline-flex items-center gap-1 truncate">
                            <UserIcon className="h-3 w-3 shrink-0" />
                            <span className="truncate">{card.assigned_user}</span>
                        </span>
                    )}
                </div>
            )}

            {card.sla_status && (
                <div className="mt-2 flex items-center gap-1.5 text-[11px] font-medium text-foreground/85">
                    <Clock className="h-3 w-3 shrink-0 text-primary" />
                    <span className="truncate">{card.sla_status}</span>
                </div>
            )}

            {card.stage_meta && card.stage_meta.length > 0 && (
                <div className="mt-2 space-y-0.5 text-[11px] text-muted-foreground">
                    {card.stage_meta.map((line, idx) => (
                        <div key={idx} className="truncate">{line}</div>
                    ))}
                </div>
            )}

            {card.progress && card.progress.total > 0 && (
                <div className="mt-2 space-y-1 rounded bg-muted/30 p-1.5 text-[10px]">
                    <div className="flex items-center justify-between">
                        <span className="text-muted-foreground">Collected</span>
                        <span className="font-mono font-semibold tabular-nums">
                            {card.progress.collected}/{card.progress.total} ({card.progress.collectionPercent}%)
                        </span>
                    </div>
                    <div className="h-1 w-full overflow-hidden rounded-full bg-muted">
                        <div className="h-full bg-primary transition-all" style={{ width: `${card.progress.collectionPercent}%` }} />
                    </div>
                    <div className="flex items-center justify-between text-muted-foreground">
                        <span>Verified: {card.progress.verificationPercent}%</span>
                        <span>Missing: {card.progress.missing}</span>
                    </div>
                </div>
            )}

            {card.quick_action && (
                <div className="mt-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="h-6 w-full text-[11px]"
                        onPointerDown={(e) => e.stopPropagation()}
                        onClick={(e) => {
                            e.stopPropagation();
                            router.visit(card.quick_action!.href);
                        }}
                    >
                        {card.quick_action.label}
                    </Button>
                </div>
            )}

            <div className="mt-2.5 flex items-center justify-between border-t border-border/60 pt-2 text-[11px] text-muted-foreground">
                <div className="flex items-center gap-2.5">
                    {typeof card.documents_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Documents">
                            <FileText className="h-3 w-3" />
                            {card.documents_count}
                        </span>
                    )}
                    {typeof card.tasks_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Tasks">
                            <ShieldCheck className="h-3 w-3" />
                            {card.tasks_count}
                        </span>
                    )}
                    {card.due_at && (
                        <span className="inline-flex items-center gap-1" title="Follow-up / Due">
                            <CalendarClock className="h-3 w-3" />
                            {String(card.due_at).slice(0, 10)}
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
            <div className="flex h-full w-12 shrink-0 flex-col items-center rounded-xl border border-border bg-muted/40 py-3">
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    className="h-6 w-6"
                    onClick={onToggleCollapse}
                    aria-label={`Expand ${column.title}`}
                >
                    <ChevronRight className="h-4 w-4" />
                </Button>
                <Badge variant="secondary" className="my-2 font-mono text-[11px]">
                    {cards.length}
                </Badge>
                <span className="text-xs font-medium text-muted-foreground [writing-mode:vertical-rl]">
                    {column.title}
                </span>
            </div>
        );
    }

    return (
        <Card
            ref={setNodeRef}
            style={column.color ? { borderTopColor: column.color, borderTopWidth: '3px' } : undefined}
            className={`flex h-full w-80 shrink-0 flex-col overflow-hidden bg-muted/35 transition ${
                isOver ? 'ring-2 ring-primary' : ''
            }`}
        >
            <CardHeader className="shrink-0 border-b border-border/60 bg-muted/20 px-3.5 py-2.5">
                <CardTitle className="flex items-center justify-between text-xs font-semibold tracking-wide uppercase">
                    <span className="truncate">{column.title}</span>
                    <div className="flex items-center gap-1">
                        <Badge variant="secondary" className="font-mono text-[11px]">
                            {cards.length}
                        </Badge>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            className="h-6 w-6"
                            onClick={onToggleCollapse}
                            aria-label={`Collapse ${column.title}`}
                        >
                            <ChevronLeft className="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </CardTitle>
            </CardHeader>
            <CardContent className="min-h-0 flex-1 space-y-2.5 overflow-y-auto p-3">
                {cards.length === 0 ? (
                    <div className="rounded-lg border border-dashed border-border p-4 text-center text-xs text-muted-foreground">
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
    fullHeight = true,
}: {
    columns: KanbanColumnDef[];
    cards: KanbanCardItem[];
    onCardMove?: (card: KanbanCardItem, targetColumnId: string) => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    fullHeight?: boolean;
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
            <div
                data-testid="kanban-board-scroll"
                className={`flex min-h-0 gap-4 overflow-x-auto pb-2 ${
                    fullHeight ? 'h-[calc(100dvh-13.5rem)] min-h-[26rem] flex-1' : ''
                }`}
            >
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
