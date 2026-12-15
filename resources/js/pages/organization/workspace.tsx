import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { KanbanBoard, type KanbanCardItem, type KanbanColumnDef } from '@/components/kanban/KanbanBoard';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';
import { formatPhp } from '@/lib/format';

export default function DepartmentWorkspacePage({
    department,
    opportunities,
    stages,
    tasks,
    handoffs,
}: any) {
    const [view, setView] = useState<ViewType>('kanban');

    const columns: KanbanColumnDef[] = stages.map((s: any) => ({
        id: s.stage_key,
        title: s.label,
        color: s.color,
    }));

    const cards: KanbanCardItem[] = opportunities.map((o: any) => ({
        id: o.id,
        uuid: o.uuid,
        reference_no: o.application_no,
        title: o.primary_client?.display_name ?? o.application_no,
        column_id: o.opportunity_stage || 'new',
        priority: o.priority || 'normal',
        status: o.opportunity_stage || 'new',
        version_lock: o.version_lock || 1,
        assigned_user: o.assigned_cro?.name ?? null,
        department: o.assigned_department?.name ?? null,
        sla_status: formatPhp(o.requested_amount),
        href: `/opportunities/${o.id}`,
    }));

    return (
        <PageContainer width="full" className="space-y-5 p-6">
            <Head title={`${department?.name ?? 'Department'} Workspace`} />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">{department?.name ?? 'Departmental'} Workspace</h1>
                    <p className="text-xs text-muted-foreground">
                        Departmental Kanban connected to canonical Opportunities, Workflow Tasks, and Handoffs.
                    </p>
                </div>
                <ViewSwitcher availableViews={['kanban', 'list']} activeView={view} onChange={setView} />
            </div>

            {view === 'kanban' ? (
                <KanbanBoard
                    columns={columns}
                    cards={cards}
                    onCardMove={(card, target) => router.post(`/opportunities/${card.id}/transition`, { stage: target, version_lock: card.version_lock })}
                />
            ) : (
                <Card>
                    <CardContent className="divide-y p-0 text-sm">
                        {opportunities.map((o: any) => (
                            <div key={o.id} className="flex items-center justify-between px-4 py-2.5">
                                <span><span className="font-mono font-semibold">{o.application_no}</span> — {o.primary_client?.display_name}</span>
                                <Badge variant="outline">{o.opportunity_stage}</Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader><CardTitle className="text-sm">Pending Department Handoffs ({handoffs.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {handoffs.map((h: any) => (
                            <div key={h.id} className="flex justify-between rounded border p-2">
                                <span>{h.loan_application?.application_no} from {h.from_department?.name ?? 'Origin'}</span>
                                <Badge variant="outline">{h.status}</Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-sm">Department Tasks ({tasks.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {tasks.map((t: any) => (
                            <div key={t.id} className="flex justify-between rounded border p-2">
                                <span>{t.title}</span>
                                <Badge variant="secondary">{t.status}</Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </PageContainer>
    );
}
