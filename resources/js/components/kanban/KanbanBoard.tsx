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
import { ArrowRightLeft, CalendarDays, ChevronLeft, ChevronRight, CircleCheck, Clock, CornerUpLeft, FileSearch, FileText, Layers, ListChecks, MessageSquare, Paperclip, ShieldCheck, TriangleAlert, Upload } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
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
    const returned = card.sla_status?.startsWith('↩');
    const employee = card.assigned_employee;
    const employeeName = employee?.name ?? card.assigned_user ?? 'Unassigned';
    const employeeRole = employee?.role ?? card.required_role ?? 'Assigned officer';
    const hasSupportingContent = Boolean(
        returned
        || card.delegation
        || (!returned && card.sla_status)
        || (card.stage_meta && card.stage_meta.length > 0)
        || (card.progress && card.progress.total > 0)
        || card.quick_action,
    );
    const initials = employeeName.replace(/\s*\([^)]*\)\s*$/, '')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

    return (
        <div className="space-y-0">
            <div className="flex items-center justify-between gap-3">
                <span className="font-mono text-xs font-medium tracking-wide text-slate-500 dark:text-slate-400">
                    {card.reference_no}
                </span>
                <Badge
                    variant={card.priority === 'urgent' || card.priority === 'high' ? 'destructive' : 'outline'}
                    className="rounded-full border-slate-400/70 px-2 py-0.5 text-[11px] capitalize dark:border-slate-500 dark:text-slate-100"
                >
                    {card.priority}
                </Badge>
            </div>

            <p className="mt-1.5 line-clamp-2 text-base font-bold leading-tight text-slate-900 group-hover:text-primary dark:text-slate-50">
                {card.title}
            </p>

            {returned && <div className="mt-2 flex items-center gap-1.5 text-xs font-semibold text-amber-700 dark:text-amber-400"><CornerUpLeft className="size-4 shrink-0" />Returned from Opportunity</div>}

            <div className={`my-3 grid gap-3 py-3 @min-[380px]:grid-cols-2 ${hasSupportingContent ? 'border-y border-slate-200/80 dark:border-[#354952]' : ''}`}>
                <div className="flex min-w-0 items-start gap-2.5">
                    {employee ? <EmployeeProfilePopover employee={employee} avatarOnly className="shrink-0" /> : <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-100">{initials}</span>}
                    <div className="min-w-0 text-left">
                        <p className="break-words text-[13px] font-semibold leading-5 text-slate-900 dark:text-slate-50">{employeeName}</p>
                        <p className="break-words text-xs leading-4 text-slate-600 dark:text-[#B7C8D1]">{employeeRole}{card.department ? ` · ${card.department}` : ''}</p>
                    </div>
                </div>
                <div className="flex min-w-0 items-start gap-2 border-t border-slate-200 pt-2.5 dark:border-[#354952] @min-[380px]:border-t-0 @min-[380px]:border-l @min-[380px]:pt-0 @min-[380px]:pl-3">
                    <ShieldCheck className="size-4 shrink-0 text-slate-700 dark:text-slate-200" />
                    <div className="min-w-0"><p className="text-xs text-slate-500 dark:text-[#94A9B4]">Required Role</p><p className="break-words text-[13px] font-semibold leading-5 text-slate-800 dark:text-slate-100">{card.required_role ?? employeeRole}</p></div>
                </div>
            </div>
            {card.delegation && <p className="mb-2 flex items-center gap-1.5 text-xs text-primary"><ArrowRightLeft className="size-4" />Delegated from {card.delegation.from_user}</p>}
            {!returned && card.sla_status && <p className="mb-2 flex items-center gap-1.5 text-xs text-slate-600 dark:text-[#B7C8D1]"><Clock className="size-4" />{card.sla_status}</p>}

            {card.stage_meta && card.stage_meta.length > 0 && (
                <div className="mb-2 space-y-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                    {card.stage_meta.map((line, idx) => (
                        <div key={idx} className="truncate">{line}</div>
                    ))}
                </div>
            )}

            {card.progress && card.progress.total > 0 && (
                <div className="space-y-2.5 text-sm">
                    <div className="flex items-center justify-between gap-2 text-slate-700 dark:text-slate-200">
                        <span className="flex items-center gap-1 text-xs"><FileText className="size-3.5" />Requirements</span>
                        <span className="text-xs font-semibold tabular-nums">{card.progress.collected} / {card.progress.total} ({card.progress.collectionPercent}%)</span>
                    </div>
                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-[#40545E]">
                        <div className="h-full rounded-full bg-teal-600 transition-all dark:bg-teal-400" style={{ width: `${card.progress.collectionPercent}%` }} />
                    </div>
                    <div className="flex items-center justify-between text-slate-600 dark:text-slate-300">
                        <span className="flex items-center gap-1 text-xs"><CircleCheck className="size-4" />Verified: {card.progress.verificationPercent}%</span>
                        <span className="flex items-center gap-1 text-xs"><Layers className="size-4" />Missing: {card.progress.missing}</span>
                    </div>
                </div>
            )}

            {card.quick_action && (
                <div className="mt-3">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="h-9 w-full rounded-lg !border-[#20A58A] !bg-[#087F68] !text-white hover:!bg-[#066B58] focus-visible:ring-2 focus-visible:ring-[#20A58A] disabled:opacity-50 dark:!bg-[#10483E] dark:!text-[#ECFDF5] dark:hover:!bg-[#145C4F] text-sm font-semibold"
                        onPointerDown={(e) => e.stopPropagation()}
                        onClick={(e) => {
                            e.stopPropagation();
                            router.visit(card.quick_action!.href);
                        }}
                    >
                        {card.quick_action.label.toLowerCase().includes('upload') ? <Upload className="mr-1.5 size-4" /> : <FileSearch className="mr-1.5 size-4" />}{card.quick_action.label}
                    </Button>
                </div>
            )}

            <div className={`mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 pt-3 text-xs text-slate-600 dark:text-[#B7C8D1] ${hasSupportingContent ? 'border-t border-slate-200/80 dark:border-[#354952]' : ''}`}>
                    {typeof card.documents_count === 'number' && (
                        <span className="inline-flex items-center gap-1.5" title="Documents">
                            <FileText className="size-4" />
                            {card.documents_count}
                        </span>
                    )}
                    {typeof card.tasks_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Tasks">
                            <ListChecks className="size-4" />
                            {card.tasks_count}
                        </span>
                    )}
                    {typeof card.comments_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Internal updates">
                            <MessageSquare className="size-4" />
                            {card.comments_count}
                        </span>
                    )}
                    {typeof card.attachments_count === 'number' && (
                        <span className="inline-flex items-center gap-1" title="Attachments">
                            <Paperclip className="size-4" />
                            {card.attachments_count}
                        </span>
                    )}
                    {card.due_at && (
                        <span className="inline-flex items-center gap-1 whitespace-nowrap" title={String(card.due_at)}>
                            <CalendarDays className="size-4" />
                            {new Date(card.due_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                        </span>
                    )}
                {card.overdue && <span className="inline-flex items-center gap-1 font-medium text-destructive"><TriangleAlert className="size-4" />Overdue</span>}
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
        </div>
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
            className={`@container group ${card.can_move === false ? 'cursor-default' : 'cursor-grab active:cursor-grabbing'} touch-none rounded-xl border border-[#DCE3E8] bg-white p-4 text-sm text-[#172B36] shadow-sm transition-all select-none hover:border-primary/70 focus:outline-none focus:ring-2 focus:ring-ring dark:border-[#40545E] dark:bg-[#14242C] dark:text-[#F8FAFC] ${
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
            className={`flex h-full w-[min(360px,calc(100vw-32px))] shrink-0 flex-col overflow-hidden bg-[#EDF1F3] transition dark:bg-[#19282F] ${dropRingClass}`}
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
    const boardRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const board = boardRef.current;
        if (!board) return;

        // A native non-passive listener is required here: Chromium handles
        // Ctrl+wheel as page zoom unless the browser-level wheel event is
        // cancelled before React's delegated listener runs.
        const handleWheel = (event: WheelEvent) => {
            if (!event.ctrlKey) return;

            event.preventDefault();
            board.scrollLeft += event.deltaY || event.deltaX;
        };

        board.addEventListener('wheel', handleWheel, { passive: false });

        return () => board.removeEventListener('wheel', handleWheel);
    }, []);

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
                ref={boardRef}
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
