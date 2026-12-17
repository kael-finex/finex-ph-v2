import {
    DndContext,
    type CollisionDetection,
    type DragCancelEvent,
    type DragEndEvent,
    DragOverlay,
    type DragStartEvent,
    KeyboardSensor,
    PointerSensor,
    TouchSensor,
    pointerWithin,
    rectIntersection,
    useDraggable,
    useDroppable,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import { SortableContext, arrayMove, horizontalListSortingStrategy, useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { router } from '@inertiajs/react';
import { CalendarClock, ChevronLeft, ChevronRight, Clock, FileText, GripVertical, MoreVertical, ShieldCheck, SlidersHorizontal, Trash2, User as UserIcon } from 'lucide-react';
import { useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';

export interface KanbanColumnDef {
    id: string;
    stageId?: number;
    title: string;
    color?: string;
    description?: string | null;
    is_protected?: boolean;
    card_fields?: string[] | null;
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

const kanbanCollisionDetection: CollisionDetection = (args) => {
    const pointerCollisions = pointerWithin(args);
    if (pointerCollisions.length > 0) {
        return pointerCollisions;
    }

    return rectIntersection(args);
};

function KanbanCardBody({
    card,
    cardFields,
    onKeyboardMove,
}: {
    card: KanbanCardItem;
    cardFields?: string[] | null;
    onKeyboardMove?: (card: KanbanCardItem) => void;
}) {
    const showField = (key: string) => !cardFields || cardFields.length === 0 || cardFields.includes(key);

    return (
        <>
            {(showField('reference_no') || showField('priority')) && (
                <div className="flex items-center justify-between gap-2">
                    {showField('reference_no') ? (
                        <span className="font-mono text-[11px] font-medium text-muted-foreground group-hover:text-primary">
                            {card.reference_no}
                        </span>
                    ) : (
                        <span />
                    )}
                    {showField('priority') && (
                        <Badge
                            variant={card.priority === 'urgent' || card.priority === 'high' ? 'destructive' : 'outline'}
                            className="text-[10px] capitalize"
                        >
                            {card.priority}
                        </Badge>
                    )}
                </div>
            )}

            <p className="mt-1.5 line-clamp-2 font-semibold leading-snug text-foreground group-hover:text-primary">
                {card.title}
            </p>

            {((showField('department') && card.department) || (showField('assigned_user') && card.assigned_user)) && (
                <div className="mt-2 flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
                    {showField('department') && card.department && (
                        <span className="max-w-full truncate rounded bg-muted px-1.5 py-0.5 font-medium text-foreground/80">
                            {card.department}
                        </span>
                    )}
                    {showField('assigned_user') && card.assigned_user && (
                        <span className="inline-flex items-center gap-1 truncate">
                            <UserIcon className="h-3 w-3 shrink-0" />
                            <span className="truncate">{card.assigned_user}</span>
                        </span>
                    )}
                </div>
            )}

            {showField('sla_status') && card.sla_status && (
                <div className="mt-2 flex items-center gap-1.5 text-[11px] font-medium text-foreground/85">
                    <Clock className="h-3 w-3 shrink-0 text-primary" />
                    <span className="truncate">{card.sla_status}</span>
                </div>
            )}

            {showField('stage_meta') && card.stage_meta && card.stage_meta.length > 0 && (
                <div className="mt-2 space-y-0.5 text-[11px] text-muted-foreground">
                    {card.stage_meta.map((line, idx) => (
                        <div key={idx} className="truncate">{line}</div>
                    ))}
                </div>
            )}

            {showField('progress') && card.progress && card.progress.total > 0 && (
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

            {showField('quick_action') && card.quick_action && (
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
                    {showField('documents_count') && typeof card.documents_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Documents">
                            <FileText className="h-3 w-3" />
                            {card.documents_count}
                        </span>
                    )}
                    {showField('tasks_count') && typeof card.tasks_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Tasks">
                            <ShieldCheck className="h-3 w-3" />
                            {card.tasks_count}
                        </span>
                    )}
                    {showField('due_at') && card.due_at && (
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
                        onPointerDown={(e) => e.stopPropagation()}
                        onClick={(e) => {
                            e.stopPropagation();
                            onKeyboardMove(card);
                        }}
                    >
                        Move
                    </Button>
                )}
            </div>
        </>
    );
}

function DraggableCard({
    card,
    cardFields,
    onKeyboardMove,
    wasDraggingRef,
}: {
    card: KanbanCardItem;
    cardFields?: string[] | null;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    wasDraggingRef: React.MutableRefObject<boolean>;
}) {
    const { attributes, listeners, setNodeRef, isDragging } = useDraggable({
        id: `card-${card.id}`,
        data: { card },
    });

    const handleCardClick = () => {
        if (isDragging || wasDraggingRef.current) return;
        router.visit(card.href);
    };

    return (
        <div
            ref={setNodeRef}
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
            className={`group cursor-grab touch-none rounded-lg border border-border bg-card p-3.5 text-sm text-card-foreground shadow-xs transition-all select-none hover:border-primary/70 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-ring active:cursor-grabbing ${
                isDragging ? 'border-dashed border-primary/60 opacity-30' : ''
            }`}
        >
            <KanbanCardBody card={card} cardFields={cardFields} onKeyboardMove={onKeyboardMove} />
        </div>
    );
}

function DroppableColumn({
    column,
    cards,
    collapsed,
    onToggleCollapse,
    onKeyboardMove,
    activeCard,
    canDrop,
    wasDraggingRef,
    canConfigureStages,
    onEditStage,
    onArchiveStage,
}: {
    column: KanbanColumnDef;
    cards: KanbanCardItem[];
    collapsed: boolean;
    onToggleCollapse: () => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    activeCard: KanbanCardItem | null;
    canDrop?: (sourceColId: string, targetColId: string) => boolean;
    wasDraggingRef: React.MutableRefObject<boolean>;
    canConfigureStages?: boolean;
    onEditStage?: (column: KanbanColumnDef) => void;
    onArchiveStage?: (column: KanbanColumnDef) => void;
}) {
    const { setNodeRef: setDropRef, isOver } = useDroppable({
        id: `col-${column.id}`,
        data: { type: 'column-drop', columnId: column.id },
    });
    const {
        attributes: sortAttributes,
        listeners: sortListeners,
        setNodeRef: setSortRef,
        transform: sortTransform,
        transition: sortTransition,
        isDragging: isColDragging,
    } = useSortable({
        id: `sort-col-${column.id}`,
        data: { type: 'column-sort', columnId: column.id },
        disabled: !canConfigureStages,
    });

    const combinedRef = (node: HTMLDivElement | null) => {
        setDropRef(node);
        setSortRef(node);
    };

    const sortStyle = sortTransform
        ? {
              transform: CSS.Translate.toString(sortTransform),
              transition: sortTransition,
          }
        : undefined;

    const isSameCol = activeCard?.column_id === column.id;
    const isDropAllowed =
        activeCard && !isSameCol ? (canDrop ? canDrop(activeCard.column_id, column.id) : true) : true;

    const dropRingClass = isOver
        ? isSameCol
            ? 'ring-2 ring-border'
            : isDropAllowed
              ? 'ring-2 ring-primary bg-primary/5'
              : 'ring-2 ring-destructive bg-destructive/5'
        : '';

    if (collapsed) {
        return (
            <div
                ref={combinedRef}
                style={sortStyle}
                data-testid={`kanban-col-${column.id}`}
                className={`flex h-full w-12 shrink-0 flex-col items-center rounded-xl border border-border bg-muted/40 py-3 transition ${dropRingClass} ${isColDragging ? 'opacity-50' : ''}`}
            >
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
            ref={combinedRef}
            data-testid={`kanban-col-${column.id}`}
            style={{
                ...(column.color ? { borderTopColor: column.color, borderTopWidth: '3px' } : {}),
                ...sortStyle,
            }}
            className={`flex h-full w-80 shrink-0 flex-col overflow-hidden bg-muted/35 transition ${dropRingClass} ${isColDragging ? 'opacity-60 ring-2 ring-primary' : ''}`}
        >
            <CardHeader className="shrink-0 border-b border-border/60 bg-muted/20 px-3.5 py-2.5">
                <CardTitle className="flex items-center justify-between text-xs font-semibold tracking-wide uppercase">
                    <div className="flex min-w-0 items-center gap-1.5">
                        {canConfigureStages && (
                            <button
                                type="button"
                                {...sortAttributes}
                                {...sortListeners}
                                aria-label={`Reorder ${column.title} column`}
                                data-testid={`kanban-col-drag-${column.id}`}
                                className="cursor-grab rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground active:cursor-grabbing"
                            >
                                <GripVertical className="h-3.5 w-3.5" />
                            </button>
                        )}
                        <span className="truncate">{column.title}</span>
                    </div>
                    <div className="flex items-center gap-1">
                        {isOver && activeCard && !isSameCol && (
                            <Badge
                                variant={isDropAllowed ? 'default' : 'destructive'}
                                className="text-[10px] font-medium normal-case"
                            >
                                {isDropAllowed ? 'Drop here' : 'Not allowed'}
                            </Badge>
                        )}
                        <Badge variant="secondary" className="font-mono text-[11px]">
                            {cards.length}
                        </Badge>
                        {canConfigureStages && (onEditStage || onArchiveStage) && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        className="h-6 w-6"
                                        aria-label={`Stage settings for ${column.title}`}
                                        data-testid={`kanban-col-settings-${column.id}`}
                                    >
                                        <MoreVertical className="h-3.5 w-3.5" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    {onEditStage && (
                                        <DropdownMenuItem onClick={() => onEditStage(column)}>
                                            <SlidersHorizontal className="mr-2 h-3.5 w-3.5" /> Configure Stage
                                        </DropdownMenuItem>
                                    )}
                                    {onArchiveStage && !column.is_protected && (
                                        <DropdownMenuItem className="text-destructive" onClick={() => onArchiveStage(column)}>
                                            <Trash2 className="mr-2 h-3.5 w-3.5" /> Archive / Migrate Stage
                                        </DropdownMenuItem>
                                    )}
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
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
                    <div
                        className={`rounded-lg border border-dashed p-4 text-center text-xs transition ${
                            isOver && activeCard && !isSameCol
                                ? isDropAllowed
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'border-destructive bg-destructive/10 text-destructive'
                                : 'border-border text-muted-foreground'
                        }`}
                    >
                        {isOver && activeCard && !isSameCol
                            ? isDropAllowed
                                ? `Move to ${column.title}`
                                : 'Transition not permitted'
                            : 'No records in this stage'}
                    </div>
                ) : (
                    cards.map((c) => (
                        <DraggableCard
                            key={c.id}
                            card={c}
                            cardFields={column.card_fields}
                            onKeyboardMove={onKeyboardMove}
                            wasDraggingRef={wasDraggingRef}
                        />
                    ))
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
    canDrop,
    fullHeight = true,
    canConfigureStages = false,
    onColumnReorder,
    onEditStage,
    onArchiveStage,
}: {
    columns: KanbanColumnDef[];
    cards: KanbanCardItem[];
    onCardMove?: (card: KanbanCardItem, targetColumnId: string) => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    canDrop?: (sourceColId: string, targetColId: string) => boolean;
    fullHeight?: boolean;
    canConfigureStages?: boolean;
    onColumnReorder?: (orderedColumnIds: string[]) => void;
    onEditStage?: (column: KanbanColumnDef) => void;
    onArchiveStage?: (column: KanbanColumnDef) => void;
}) {
    const [collapsedCols, setCollapsedCols] = useState<Record<string, boolean>>({});
    const [activeCard, setActiveCard] = useState<KanbanCardItem | null>(null);
    const [activeWidth, setActiveWidth] = useState<number>(296);
    const wasDraggingRef = useRef(false);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
        useSensor(TouchSensor, { activationConstraint: { delay: 180, tolerance: 5 } }),
        useSensor(KeyboardSensor),
    );

    const handleDragStart = (event: DragStartEvent) => {
        const card = event.active.data.current?.card as KanbanCardItem | undefined;
        if (!card) return;
        wasDraggingRef.current = true;
        setActiveCard(card);
        const rectWidth = event.active.rect.current.initial?.width;
        if (rectWidth && rectWidth > 0) {
            setActiveWidth(rectWidth);
        }
    };

    const clearDragState = () => {
        setActiveCard(null);
        window.setTimeout(() => {
            wasDraggingRef.current = false;
        }, 80);
    };

    const handleDragEnd = (event: DragEndEvent) => {
        const { active, over } = event;
        if (active.data.current?.type === 'column-sort') {
            clearDragState();
            const activeColId = active.data.current?.columnId as string | undefined;
            const overColId = over?.data.current?.columnId as string | undefined;
            if (!activeColId || !overColId || activeColId === overColId || !onColumnReorder) {
                return;
            }
            const oldIndex = columns.findIndex((c) => c.id === activeColId);
            const newIndex = columns.findIndex((c) => c.id === overColId);
            if (oldIndex !== -1 && newIndex !== -1) {
                const reordered = arrayMove(columns, oldIndex, newIndex).map((c) => c.id);
                onColumnReorder(reordered);
            }
            return;
        }

        const card = active.data.current?.card as KanbanCardItem | undefined;
        const targetColId = over?.data.current?.columnId as string | undefined;

        clearDragState();

        if (!over || !onCardMove || !card || !targetColId || card.column_id === targetColId) {
            return;
        }

        if (canDrop && !canDrop(card.column_id, targetColId)) {
            return;
        }

        onCardMove(card, targetColId);
    };

    const handleDragCancel = (_event: DragCancelEvent) => {
        clearDragState();
    };

    const overlayContent = activeCard ? (
        <DragOverlay dropAnimation={null} zIndex={9999}>
            <div
                style={{ width: `${activeWidth}px` }}
                data-testid="kanban-drag-overlay"
                className="cursor-grabbing rounded-lg border-2 border-primary bg-card p-3.5 text-sm text-card-foreground shadow-2xl ring-2 ring-primary/25"
            >
                <KanbanCardBody card={activeCard} />
            </div>
        </DragOverlay>
    ) : (
        <DragOverlay dropAnimation={null} zIndex={9999} />
    );

    return (
        <DndContext
            sensors={sensors}
            collisionDetection={kanbanCollisionDetection}
            autoScroll={{ threshold: { x: 0.15, y: 0.15 }, acceleration: 10 }}
            onDragStart={handleDragStart}
            onDragEnd={handleDragEnd}
            onDragCancel={handleDragCancel}
        >
            <div
                data-testid="kanban-board-scroll"
                className={`flex min-h-0 gap-4 overflow-x-auto pb-2 ${
                    fullHeight ? 'min-h-[24rem] flex-1' : ''
                }`}
            >
                <SortableContext items={columns.map((c) => `sort-col-${c.id}`)} strategy={horizontalListSortingStrategy}>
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
                            activeCard={activeCard}
                            canDrop={canDrop}
                            wasDraggingRef={wasDraggingRef}
                            canConfigureStages={canConfigureStages}
                            onEditStage={onEditStage}
                            onArchiveStage={onArchiveStage}
                        />
                    ))}
                </SortableContext>
            </div>

            {typeof document !== 'undefined' ? createPortal(overlayContent, document.body) : overlayContent}
        </DndContext>
    );
}
