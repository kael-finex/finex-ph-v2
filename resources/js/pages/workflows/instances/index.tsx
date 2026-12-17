import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { KanbanBoard, type KanbanCardItem, type KanbanColumnDef } from '@/components/kanban/KanbanBoard';
import { WorkflowInstanceRecordModal } from '@/components/workflows/WorkflowInstanceRecordModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';
import { usePermissions } from '@/hooks/use-permissions';

export default function WorkflowInstancesIndex({
    instances,
    definitions,
    users,
    filters,
}: {
    instances: { data: any[] };
    users: Array<{ id: number; name: string }>;
    definitions: Array<{
        id: number;
        code: string;
        name: string;
        versions: Array<{
            id: number;
            phases: Array<{ id: number; code: string; name: string }>;
            stages: Array<{ id: number; code: string; name: string }>;
            steps: Array<{ id: number; step_code: string; title: string; workflow_stage_id: number | null; workflow_phase_id: number | null }>;
            transitions: Array<{ id: number; from_step_id: number; to_step_id: number; name: string }>;
        }>;
    }>;
    filters: { search: string; priority: string; group_by: string; definition_id: number | null };
}) {
    const { can } = usePermissions();
    const [view, setView] = useState<ViewType>('kanban');
    const [search, setSearch] = useState(filters.search);
    const [transitionError, setTransitionError] = useState<string | null>(null);
    const [selectedCard, setSelectedCard] = useState<KanbanCardItem | null>(null);

    const createForm = useForm({
        workflow_definition_id: definitions[0]?.id ?? 0,
        title: '',
        priority: 'normal',
        is_demo: true,
    });

    const selectedDef = definitions.find((d) => d.id === (filters.definition_id ?? definitions[0]?.id)) ?? definitions[0];
    const activeVersion = selectedDef?.versions[0];

    const columns: KanbanColumnDef[] = (() => {
        if (filters.group_by === 'priority') {
            return ['low', 'normal', 'high', 'urgent'].map((p) => ({ id: p, title: p.toUpperCase() }));
        }
        if (filters.group_by === 'phase' && activeVersion) {
            return activeVersion.phases.map((p) => ({ id: String(p.id), title: p.name }));
        }
        if (filters.group_by === 'step' && activeVersion) {
            return activeVersion.steps.map((s) => ({ id: String(s.id), title: `${s.step_code}: ${s.title}` }));
        }
        return activeVersion?.stages.map((s) => ({ id: String(s.id), title: s.name })) ?? [];
    })();

    const cards: KanbanCardItem[] = instances.data.map((inst) => ({
        id: inst.id,
        uuid: inst.uuid,
        reference_no: inst.reference_no,
        title: inst.title,
        column_id:
            filters.group_by === 'priority'
                ? inst.priority
                : filters.group_by === 'phase'
                  ? String(inst.current_phase_id ?? '')
                  : filters.group_by === 'step'
                    ? String(inst.current_step_id ?? '')
                    : String(inst.current_stage_id ?? ''),
        priority: inst.priority,
        status: inst.status,
        version_lock: inst.version_lock,
        assigned_user: inst.assigned_user?.name ?? null,
        assigned_employee: inst.assigned_employee ?? null,
        department: inst.assigned_department?.name ?? null,
        sla_status: inst.sla_instances?.[0]?.status ?? null,
        documents_count: inst.documents_count,
        tasks_count: inst.tasks_count,
        href: `/workflows/instances/${inst.id}`,
    }));

    const handleCardMove = (card: KanbanCardItem, targetColId: string) => {
        setTransitionError(null);
        if (filters.group_by === 'priority') {
            setTransitionError('Changing visual grouping does not trigger a workflow transition.');
            return;
        }
        const inst = instances.data.find((i) => i.id === card.id);
        if (!inst || !activeVersion) return;

        const targetStep = activeVersion.steps.find((s) =>
            filters.group_by === 'step'
                ? String(s.id) === targetColId
                : filters.group_by === 'phase'
                  ? String(s.workflow_phase_id) === targetColId
                  : String(s.workflow_stage_id) === targetColId,
        );

        const matchingTransition = targetStep
            ? activeVersion.transitions.find((t) => t.from_step_id === inst.current_step_id && t.to_step_id === targetStep.id)
            : null;

        if (!matchingTransition) {
            setTransitionError(`No valid workflow transition from current step to selected column.`);
            return;
        }

        router.post(
            `/workflows/instances/${card.id}/transition`,
            { transition_id: matchingTransition.id, version_lock: card.version_lock },
            {
                preserveScroll: true,
                onError: (errs) => setTransitionError(errs.transition ?? 'Workflow transition rejected.'),
            },
        );
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        createForm.post('/workflows/instances', { onSuccess: () => createForm.reset('title') });
    };

    return (
        <>
            <Head title="Workflows & Kanban" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get('/workflows/instances', { ...filters, search }, { preserveState: true });
                        }}
                        className="flex flex-wrap items-center gap-2"
                    >
                        <Input placeholder="Search ref or title..." value={search} onChange={(e) => setSearch(e.target.value)} className="w-56" />
                        <select
                            aria-label="Group By"
                            className="h-9 rounded-md border bg-background px-2 text-xs"
                            value={filters.group_by}
                            onChange={(e) => router.get('/workflows/instances', { ...filters, group_by: e.target.value }, { preserveState: true })}
                        >
                            <option value="stage">Group: Stage</option>
                            <option value="phase">Group: Phase</option>
                            <option value="step">Group: Step</option>
                            <option value="priority">Group: Priority</option>
                        </select>
                        <Button type="submit" variant="secondary" size="sm">Filter</Button>
                    </form>

                    <ViewSwitcher availableViews={['kanban', 'list']} activeView={view} onChange={setView} />
                </div>

                {transitionError && (
                    <div className="rounded-md border border-destructive bg-destructive/10 px-4 py-2 text-sm text-destructive">
                        {transitionError}
                    </div>
                )}

                {can('workflow-instances.create') && definitions.length > 0 && (
                    <Card>
                        <CardContent className="pt-4">
                            <form onSubmit={submitCreate} className="flex flex-wrap items-center gap-2">
                                <select
                                    className="h-9 rounded-md border bg-background px-2 text-sm"
                                    value={createForm.data.workflow_definition_id}
                                    onChange={(e) => createForm.setData('workflow_definition_id', Number(e.target.value))}
                                >
                                    {definitions.map((d) => <option key={d.id} value={d.id}>{d.code} — {d.name}</option>)}
                                </select>
                                <Input
                                    placeholder="New synthetic demonstration instance title..."
                                    value={createForm.data.title}
                                    onChange={(e) => createForm.setData('title', e.target.value)}
                                    className="max-w-sm"
                                    required
                                />
                                <Button type="submit" size="sm" disabled={createForm.processing}>Create Instance</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {view === 'kanban' ? (
                    <KanbanBoard columns={columns} cards={cards} onCardMove={handleCardMove} onCardOpen={setSelectedCard} />
                ) : (
                    <DataTable
                        title="Workflow Instances"
                        data={instances.data}
                        rowKey={(i) => i.id}
                        searchPlaceholder="Search ref, title, or step..."
                        searchValue={(i) => `${i.reference_no ?? ''} ${i.title ?? ''} ${i.current_step?.step_code ?? ''} ${i.current_step?.title ?? ''} ${i.status ?? ''}`}
                        filters={[
                            {
                                key: 'status',
                                label: 'Status',
                                options: Array.from(new Set(instances.data.map((i) => i.status).filter(Boolean))).map((s) => ({
                                    value: String(s),
                                    label: String(s),
                                })),
                                match: (i, val) => i.status === val,
                            } satisfies DataTableFilterDef<any>,
                        ]}
                        columns={[
                            {
                                key: 'reference_no',
                                header: 'Ref',
                                sortable: true,
                                sortValue: (i) => i.reference_no ?? '',
                                render: (i) => <span className="font-mono text-xs">{i.reference_no}</span>,
                            },
                            {
                                key: 'title',
                                header: 'Title',
                                sortable: true,
                                sortValue: (i) => i.title ?? '',
                                render: (i) => <span className="font-medium">{i.title}</span>,
                            },
                            {
                                key: 'step',
                                header: 'Current Step',
                                sortable: true,
                                sortValue: (i) => i.current_step?.step_code ?? '',
                                render: (i) => (
                                    <span className="text-xs text-muted-foreground">
                                        {i.current_step?.step_code} — {i.current_step?.title}
                                    </span>
                                ),
                            },
                            {
                                key: 'status',
                                header: 'Status',
                                sortable: true,
                                sortValue: (i) => i.status ?? '',
                                render: (i) => <Badge variant="outline">{i.status}</Badge>,
                            },
                            {
                                key: 'actions',
                                header: 'Actions',
                                align: 'right',
                                render: (i) => (
                                    <Button asChild size="sm" variant="ghost">
                                        <Link href={`/workflows/instances/${i.id}`}>Open</Link>
                                    </Button>
                                ),
                            },
                        ] satisfies DataTableColumn<any>[]}
                        printable
                    />
                )}
            </div>
            <WorkflowInstanceRecordModal
                instanceId={selectedCard?.id ?? null}
                open={selectedCard !== null}
                users={users}
                onClose={() => setSelectedCard(null)}
            />
        </>
    );
}
