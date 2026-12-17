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
import { router } from '@inertiajs/react';
import { AlertTriangle, CalendarClock, ChevronLeft, ChevronRight, Clock, FileText, MessageCircle, Paperclip, ShieldCheck, User as UserIcon } from 'lucide-react';
import { useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { EmployeeProfilePopover } from '@/components/employee-profile-popover';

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
    assigned_employee?: { id: number; name: string; avatar?: string | null; role?: string | null; department?: string | null; position?: string | null } | null;
    required_role?: string | null;
    delegation?: { from_user: string; at?: string | null; note?: string | null } | null;
    department?: string | null;
    sla_status?: string | null;
    due_at?: string | null;
    documents_count?: number;
    tasks_count?: number;
    comments_count?: number;
    attachments_count?: number;
    overdue?: boolean;
    progress?: KanbanCardProgress | null;
    stage_meta?: string[];
    quick_action?: { label: string; href: string } | null;
    /** Whether this user may drag the card to another stage. */
    can_move?: boolean;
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
    onKeyboardMove,
}: {
    card: KanbanCardItem;
    onKeyboardMove?: (card: KanbanCardItem) => void;
}) {
    return (
        <>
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

            {(card.department || card.assigned_user || card.assigned_employee || card.required_role) && (
                <div className="mt-2 flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
                    {card.department && (
                        <span className="max-w-full truncate rounded bg-muted px-1.5 py-0.5 font-medium text-foreground/80">
                            {card.department}
                        </span>
                    )}
                    {card.assigned_employee ? (
                        <span className="inline-flex min-w-0 items-center gap-1">
                            <EmployeeProfilePopover employee={card.assigned_employee} className="max-w-48" />
                            {card.assigned_employee.role && !card.assigned_employee.name.toLowerCase().includes(`(${card.assigned_employee.role.toLowerCase()})`) && (
                                <span className="truncate">{card.assigned_employee.role}</span>
                            )}
                        </span>
                    ) : card.assigned_user ? (
                        <span className="inline-flex items-center gap-1 truncate">
                            <UserIcon className="h-3 w-3 shrink-0" />
                            <span className="truncate">{card.assigned_user}</span>
                        </span>
                    ) : (
                        <span>Unassigned</span>
                    )}
                    {card.required_role && <span className="w-full truncate">Required: {card.required_role}</span>}
                    {card.delegation && <span className="w-full truncate text-primary">Delegated from {card.delegation.from_user}</span>}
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
                    {typeof card.comments_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Internal updates">
                            <MessageCircle className="h-3 w-3" />
                            {card.comments_count}
                        </span>
                    )}
                    {typeof card.attachments_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Attachments">
                            <Paperclip className="h-3 w-3" />
                            {card.attachments_count}
                        </span>
                    )}
                    {card.due_at && (
                        <span className="inline-flex items-center gap-1" title="Follow-up / Due">
                            <CalendarClock className="h-3 w-3" />
                            {String(card.due_at).slice(0, 10)}
                        </span>
                    )}
                </div>
                {card.overdue && <span className="inline-flex items-center gap-1 font-medium text-destructive"><AlertTriangle className="h-3 w-3" />Overdue</span>}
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
    onKeyboardMove,
    onCardOpen,
    wasDraggingRef,
}: {
    card: KanbanCardItem;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    onCardOpen?: (card: KanbanCardItem) => void;
    wasDraggingRef: React.MutableRefObject<boolean>;
}) {
    const { attributes, listeners, setNodeRef, isDragging } = useDraggable({
        id: `card-${card.id}`,
        data: { card },
        disabled: card.can_move === false,
    });

    const handleCardClick = () => {
        if (isDragging || wasDraggingRef.current) return;
        if (onCardOpen) {
            onCardOpen(card);
        } else {
            router.visit(card.href);
        }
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
            className={`group ${card.can_move === false ? 'cursor-default' : 'cursor-grab active:cursor-grabbing'} touch-none rounded-lg border border-border bg-card p-3.5 text-sm text-card-foreground shadow-xs transition-all select-none hover:border-primary/70 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-ring ${
                isDragging ? 'border-dashed border-primary/60 opacity-30' : ''
            }`}
        >
            <KanbanCardBody card={card} onKeyboardMove={onKeyboardMove} />
        </div>
    );
}

function DroppableColumn({
    column,
    cards,
    collapsed,
    onToggleCollapse,
    onKeyboardMove,
    onCardOpen,
    activeCard,
    canDrop,
    wasDraggingRef,
}: {
    column: KanbanColumnDef;
    cards: KanbanCardItem[];
    collapsed: boolean;
    onToggleCollapse: () => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    onCardOpen?: (card: KanbanCardItem) => void;
    activeCard: KanbanCardItem | null;
    canDrop?: (sourceColId: string, targetColId: string) => boolean;
    wasDraggingRef: React.MutableRefObject<boolean>;
}) {
    const { setNodeRef, isOver } = useDroppable({
        id: `col-${column.id}`,
        data: { columnId: column.id },
    });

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
                ref={setNodeRef}
                data-testid={`kanban-col-${column.id}`}
                className={`flex h-full w-12 shrink-0 flex-col items-center rounded-xl border border-border bg-muted/40 py-3 transition ${dropRingClass}`}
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
            ref={setNodeRef}
            data-testid={`kanban-col-${column.id}`}
            style={column.color ? { borderTopColor: column.color, borderTopWidth: '3px' } : undefined}
            className={`flex h-full w-80 shrink-0 flex-col overflow-hidden bg-muted/35 transition ${dropRingClass}`}
        >
            <CardHeader className="shrink-0 border-b border-border/60 bg-muted/20 px-3.5 py-2.5">
                <CardTitle className="flex items-center justify-between text-xs font-semibold tracking-wide uppercase">
                    <span className="truncate">{column.title}</span>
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
                            onKeyboardMove={onKeyboardMove}
                            onCardOpen={onCardOpen}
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
    onCardOpen,
    canDrop,
    fullHeight = true,
}: {
    columns: KanbanColumnDef[];
    cards: KanbanCardItem[];
    onCardMove?: (card: KanbanCardItem, targetColumnId: string) => void;
    onKeyboardMove?: (card: KanbanCardItem) => void;
    onCardOpen?: (card: KanbanCardItem) => void;
    canDrop?: (sourceColId: string, targetColId: string) => boolean;
    fullHeight?: boolean;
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
                        onCardOpen={onCardOpen}
                        activeCard={activeCard}
                        canDrop={canDrop}
                        wasDraggingRef={wasDraggingRef}
                    />
                ))}
            </div>

            {typeof document !== 'undefined' ? createPortal(overlayContent, document.body) : overlayContent}
        </DndContext>
    );
}
