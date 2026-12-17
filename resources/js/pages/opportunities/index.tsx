import { Head, Link, router, usePage } from '@inertiajs/react';
import { AlertCircle, Plus, Search, X } from 'lucide-react';
import { useState } from 'react';
import { KanbanBoard, type KanbanCardItem, type KanbanColumnDef } from '@/components/kanban/KanbanBoard';
import { PageContainer } from '@/components/page-container';
import { StageConfigurationModal, type PipelineStageConfig } from '@/components/pipeline/StageConfigurationModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';
import { formatPhp } from '@/lib/format';

interface StageDef extends PipelineStageConfig {
    id: number;
    stage_key: string;
    label: string;
    color: string;
    sort_order: number;
    allowed_transitions?: string[] | null;
}

interface OpportunityRow {
    id: number;
    uuid: string;
    application_no: string;
    requested_amount: string;
    opportunity_stage: string;
    disbursed_outcome?: string | null;
    current_phase_code: string;
    current_step_code: string;
    priority: string;
    version_lock: number;
    documents_count?: number;
    tasks_count?: number;
    checklist_total_count?: number;
    checklist_collected_count?: number;
    checklist_verified_count?: number;
    checklist_missing_count?: number;
    progress?: {
        total: number;
        collected: number;
        verified: number;
        missing: number;
        percent: number;
        verified_percent: number;
    };
    investigations?: Array<{
        id: number;
        scheduled_date?: string | null;
        start_time?: string | null;
        appointment_status?: string | null;
        investigator?: { id: number; name: string } | null;
    }>;
    credit_memos?: Array<{ id: number; status: string }>;
    external_ci_reports?: Array<{ id: number; review_status: string }>;
    committee_reviews?: Array<{ id: number; decision: string }>;
    documentation?: { id: number; client_approval_status?: string | null; signing_status?: string | null; lcps_reference?: string | null; tila_reference?: string | null } | null;
    insurance_records?: Array<{ id: number; status: string; policy_number?: string | null; assignee?: { id: number; name: string } | null }>;
    disbursements?: Array<{ id: number; status: string }>;
    primary_client?: { id: number; client_code: string; display_name: string } | null;
    assigned_cro?: { id: number; name: string } | null;
    assigned_cad?: { id: number; name: string } | null;
    assigned_department?: { id: number; name: string } | null;
    industry?: { id: number; name: string } | null;
}

export default function OpportunitiesIndex({
    opportunities,
    stages,
    allStages = [],
    canConfigureStages = false,
    filters,
    preferredView,
}: {
    opportunities: { data: OpportunityRow[]; total: number } & LaravelPaginationMeta;
    stages: StageDef[];
    allStages?: PipelineStageConfig[];
    canConfigureStages?: boolean;
    filters: { search: string; outcome: string };
    preferredView: string;
}) {
    const [view, setView] = useState<ViewType>((preferredView === 'list' ? 'list' : 'kanban') as ViewType);
    const [search, setSearch] = useState(filters.search ?? '');
    const [lostModal, setLostModal] = useState<{ opp: OpportunityRow; reason: string } | null>(null);
    const [stageModal, setStageModal] = useState<{ open: boolean; stage: PipelineStageConfig | null; mode: 'create' | 'edit' | 'archive' }>({
        open: false,
        stage: null,
        mode: 'create',
    });

    const switchView = (next: ViewType) => {
        setView(next);
        router.post('/workflows/preferences', { module_key: 'opportunities', default_view: next }, { preserveState: true, preserveScroll: true });
    };

    const columns: KanbanColumnDef[] = stages.map((s) => ({
        id: s.stage_key,
        stageId: s.id,
        title: s.label,
        color: s.color,
        is_protected: s.is_protected,
        card_fields: s.card_fields,
    }));

    const cards: KanbanCardItem[] = opportunities.data.map((o) => {
        const latestInv = o.investigations?.[0];
        const invName = latestInv?.investigator?.name ?? 'Unassigned';
        const apptDate = latestInv?.scheduled_date ? `${String(latestInv.scheduled_date).slice(0, 10)} ${latestInv.start_time ?? ''}`.trim() : null;
        const prog = o.progress;
        const total = prog?.total ?? o.checklist_total_count ?? 0;
        const collected = prog?.collected ?? o.checklist_collected_count ?? 0;
        const missing = prog?.missing ?? Math.max(0, total - collected);
        const collectionPct = prog?.percent ?? (total > 0 ? Math.round((collected / total) * 100) : 0);
        const verifiedPct = prog?.verified_percent ?? 0;

        const ltrStatus = o.external_ci_reports?.[0]?.review_status ?? 'Pending';
        const memoStatus = o.credit_memos?.[0]?.status ?? 'Pending';
        const reviewDecision = o.committee_reviews?.[0]?.decision ?? 'Pending Decision';
        const docRec = o.documentation;
        const insRec = o.insurance_records?.[0];
        const disbRec = o.disbursements?.[0];

        const stage = o.opportunity_stage || 'new';
        const stageMeta: string[] = [];
        let quickAction: { label: string; href: string } | null = null;
        let showProgress = false;

        if (stage === 'new') {
            stageMeta.push(`Investigator: ${invName}`, `Status: ${latestInv?.appointment_status ?? 'Needs Scheduling'}`);
            quickAction = { label: 'Schedule Investigation', href: `/opportunities/${o.id}?tab=Credit+Investigation` };
        } else if (stage === 'scheduled') {
            stageMeta.push(`Investigator: ${invName}`, `Appt: ${apptDate ?? 'Pending'} (${latestInv?.appointment_status ?? 'scheduled'})`);
            quickAction = { label: 'Reschedule', href: '/workflows/activities' };
        } else if (stage === 'ongoing') {
            showProgress = true;
            stageMeta.push(`LTR: ${ltrStatus} • Memo: ${memoStatus}`);
            quickAction = { label: 'Upload Documents', href: `/opportunities/${o.id}?tab=Requirements+%26+Documents` };
        } else if (stage === 'for_approval') {
            stageMeta.push(`Decision: ${reviewDecision}`);
            quickAction = { label: 'Review', href: `/opportunities/${o.id}?tab=Credit+Approval` };
        } else if (stage === 'contracted') {
            stageMeta.push(
                `Prep: ${docRec ? 'Prepared' : 'Pending'} • Client: ${docRec?.client_approval_status ?? 'Pending'}`,
                `Signing: ${docRec?.signing_status ?? 'Pending'}`,
            );
            quickAction = { label: 'Contract Workspace', href: `/opportunities/${o.id}?tab=Loan+Documentation` };
        } else if (stage === 'awaiting_insurance') {
            stageMeta.push(
                `Status: ${insRec?.status ?? 'Pending'} • Assigned: ${insRec?.assignee?.name ?? 'Unassigned'}`,
                `Policy: ${insRec?.policy_number ? insRec.policy_number : 'Pending issuance'}`,
            );
            quickAction = { label: 'Insurance Workspace', href: `/opportunities/${o.id}?tab=Insurance` };
        } else if (stage === 'for_disbursement') {
            stageMeta.push(
                `Docs: ${collectionPct}% • Contract: ${docRec?.signing_status ?? 'Pending'}`,
                `Insurance: ${insRec?.policy_number ? 'Ready' : (insRec?.status ?? 'Pending')} • Accounting: ${disbRec?.status ?? 'Ready for Handoff'}`,
            );
            quickAction = { label: 'Disbursement Readiness', href: `/opportunities/${o.id}?tab=Disbursement` };
        }

        return {
            id: o.id,
            uuid: o.uuid,
            reference_no: o.application_no,
            title: o.primary_client?.display_name ?? o.application_no,
            column_id: stage,
            priority: o.priority || 'normal',
            status: stage,
            version_lock: o.version_lock || 1,
            assigned_user: o.assigned_cad?.name ?? o.assigned_cro?.name ?? null,
            department: o.industry?.name ?? o.assigned_department?.name ?? null,
            due_at: latestInv?.scheduled_date ?? null,
            sla_status: formatPhp(o.requested_amount),
            documents_count: o.documents_count ?? 0,
            tasks_count: o.tasks_count ?? 0,
            stage_meta: stageMeta,
            progress: showProgress
                ? {
                      collectionPercent: collectionPct,
                      verificationPercent: verifiedPct,
                      collected,
                      total,
                      missing,
                  }
                : null,
            quick_action: quickAction,
            href: `/opportunities/${o.id}`,
        };
    });

    const pageProps = usePage<{ flash?: { error?: string; success?: string } }>().props;
    const [transitionError, setTransitionError] = useState<string | null>(null);
    const [dismissedFlash, setDismissedFlash] = useState<string | null>(null);
    const activeError = transitionError ?? (pageProps.flash?.error && pageProps.flash.error !== dismissedFlash ? pageProps.flash.error : null);

    const canDrop = (sourceColId: string, targetColId: string): boolean => {
        const sourceDef = stages.find((s) => s.stage_key === sourceColId);
        if (!sourceDef?.allowed_transitions || sourceDef.allowed_transitions.length === 0) return true;
        return sourceDef.allowed_transitions.includes(targetColId);
    };

    const handleMoveCard = (card: KanbanCardItem, targetColumnId: string) => {
        const opp = opportunities.data.find((o) => o.id === card.id);
        if (!opp) return;
        setTransitionError(null);
        if (targetColumnId === 'lost') {
            setLostModal({ opp, reason: '' });
            return;
        }
        router.post(
            `/opportunities/${opp.id}/transition`,
            { stage: targetColumnId, version_lock: opp.version_lock },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const msg = Object.values(errors).flat().join(' ') || 'Unable to transition opportunity stage.';
                    setTransitionError(msg);
                },
            },
        );
    };

    return (
        <PageContainer
            width="full"
            className={`flex flex-col space-y-4 px-6 pt-5 ${
                view === 'kanban' ? 'pb-2 lg:h-[calc(100dvh-4rem)] lg:overflow-hidden' : 'pb-6'
            }`}
        >
            <Head title="Opportunities" />

            {activeError && (
                <div
                    role="alert"
                    data-testid="kanban-transition-error"
                    className="flex shrink-0 items-center justify-between gap-3 rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-2 text-xs text-destructive"
                >
                    <span className="flex items-center gap-2 font-medium">
                        <AlertCircle className="h-4 w-4 shrink-0" />
                        {activeError}
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            setTransitionError(null);
                            setDismissedFlash(pageProps.flash?.error ?? null);
                        }}
                        aria-label="Dismiss error"
                        className="rounded p-0.5 hover:bg-destructive/20"
                    >
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            <div className="flex shrink-0 flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Opportunities</h1>
                    <p className="text-xs text-muted-foreground">
                        Track loan applications across the 8 commercial stages from initial intake through disbursement.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex rounded-md border bg-background p-0.5">
                        {(['active', 'disbursed', 'all'] as const).map((outcome) => (
                            <Button
                                key={outcome}
                                type="button"
                                size="sm"
                                variant={filters.outcome === outcome ? 'secondary' : 'ghost'}
                                className="h-7 px-2.5 text-xs capitalize"
                                onClick={() => router.get('/opportunities', { outcome, search: search || undefined }, { preserveState: true })}
                            >
                                {outcome}
                            </Button>
                        ))}
                    </div>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get('/opportunities', { outcome: filters.outcome, search: search || undefined }, { preserveState: true });
                        }}
                        className="relative w-56"
                    >
                        <Search className="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search opportunities..." className="h-8 pl-8 text-xs" />
                    </form>

                    <ViewSwitcher availableViews={['kanban', 'list']} activeView={view} onChange={switchView} />
                    {canConfigureStages && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5 text-xs"
                            data-testid="opportunities-add-stage-btn"
                            onClick={() => setStageModal({ open: true, stage: null, mode: 'create' })}
                        >
                            <Plus className="h-3.5 w-3.5" /> Add Stage
                        </Button>
                    )}
                </div>
            </div>

            {view === 'kanban' ? (
                <KanbanBoard
                    columns={columns}
                    cards={cards}
                    onCardMove={handleMoveCard}
                    canDrop={canDrop}
                    canConfigureStages={canConfigureStages}
                    onColumnReorder={(orderedKeys) => {
                        const orderedIds = orderedKeys
                            .map((key) => stages.find((s) => s.stage_key === key)?.id)
                            .filter((id): id is number => typeof id === 'number');
                        if (orderedIds.length === stages.length) {
                            router.post('/crm/pipeline-stages/reorder', {
                                pipeline_key: 'opportunities',
                                ordered_ids: orderedIds,
                            }, { preserveScroll: true });
                        }
                    }}
                    onEditStage={(col) => {
                        const found = allStages.find((s) => s.stage_key === col.id) ?? stages.find((s) => s.stage_key === col.id) ?? null;
                        if (found) setStageModal({ open: true, stage: found, mode: 'edit' });
                    }}
                    onArchiveStage={(col) => {
                        const found = allStages.find((s) => s.stage_key === col.id) ?? stages.find((s) => s.stage_key === col.id) ?? null;
                        if (found) setStageModal({ open: true, stage: found, mode: 'archive' });
                    }}
                />
            ) : (
                <DataTable
                    title="Opportunities"
                    data={opportunities.data}
                    rowKey={(opp) => opp.id}
                    pagination={opportunities}
                    searchPlaceholder="Filter opportunities..."
                    searchValue={(o) => `${o.application_no} ${o.primary_client?.display_name ?? ''} ${o.assigned_department?.name ?? ''}`}
                    filters={[
                        {
                            key: 'stage',
                            label: 'Stages',
                            options: stages.map((s) => ({ value: s.stage_key, label: s.label })),
                            match: (o, v) => o.opportunity_stage === v,
                        },
                    ]}
                    columns={[
                        {
                            key: 'application_no',
                            header: 'Opportunity #',
                            sortable: true,
                            sortValue: (o) => o.application_no,
                            render: (opp) => (
                                <Link href={`/opportunities/${opp.id}`} className="font-mono text-xs font-semibold text-primary hover:underline">
                                    {opp.application_no}
                                </Link>
                            ),
                        },
                        {
                            key: 'client',
                            header: 'Client',
                            sortable: true,
                            sortValue: (o) => o.primary_client?.display_name ?? '',
                            render: (opp) => <span className="font-medium">{opp.primary_client?.display_name ?? '—'}</span>,
                        },
                        {
                            key: 'stage',
                            header: 'Stage',
                            sortable: true,
                            sortValue: (o) => o.opportunity_stage,
                            render: (opp) => (
                                <Badge variant="outline">
                                    {stages.find((s) => s.stage_key === opp.opportunity_stage)?.label ?? opp.opportunity_stage}
                                </Badge>
                            ),
                        },
                        {
                            key: 'step',
                            header: 'Workflow Step',
                            render: (opp) => <span className="font-mono text-xs">{opp.current_phase_code} / {opp.current_step_code}</span>,
                        },
                        {
                            key: 'requested_amount',
                            header: 'Requested Amount',
                            align: 'right',
                            sortable: true,
                            sortValue: (o) => Number(o.requested_amount ?? 0),
                            render: (opp) => <span className="font-mono tabular-nums">{formatPhp(opp.requested_amount)}</span>,
                        },
                        {
                            key: 'department',
                            header: 'Department',
                            render: (opp) => <span className="text-xs">{opp.assigned_department?.name ?? '—'}</span>,
                        },
                    ]}
                />
            )}

            <Dialog open={!!lostModal} onOpenChange={(o) => !o && setLostModal(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Mark Opportunity as Lost</DialogTitle>
                        <DialogDescription>Provide a reason for marking {lostModal?.opp.application_no} as Lost.</DialogDescription>
                    </DialogHeader>
                    <div className="space-y-3">
                        <Input
                            value={lostModal?.reason ?? ''}
                            onChange={(e) => lostModal && setLostModal({ ...lostModal, reason: e.target.value })}
                            placeholder="Reason for lost opportunity..."
                        />
                        <Button
                            className="w-full"
                            onClick={() => {
                                if (!lostModal) return;
                                router.post(
                                    `/opportunities/${lostModal.opp.id}/transition`,
                                    { stage: 'lost', version_lock: lostModal.opp.version_lock, lost_reason: lostModal.reason },
                                    { onSuccess: () => setLostModal(null) },
                                );
                            }}
                        >
                            Confirm Lost
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
            <StageConfigurationModal
                open={stageModal.open}
                onOpenChange={(open) => setStageModal((prev) => ({ ...prev, open }))}
                pipelineKey="opportunities"
                stage={stageModal.stage}
                allStages={allStages.length > 0 ? allStages : stages}
                initialMode={stageModal.mode}
            />
        </PageContainer>
    );
}
