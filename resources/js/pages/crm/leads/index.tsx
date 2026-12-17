import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRightCircle, Plus, Search, Trash2, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { KanbanBoard, type KanbanCardItem, type KanbanColumnDef } from '@/components/kanban/KanbanBoard';
import { IndustryChecklistPreview, type IndustryChecklistPreviewData } from '@/components/lending/IndustryChecklistPreview';
import { SearchableIndustryCombobox } from '@/components/lending/SearchableIndustryCombobox';
import { PageContainer } from '@/components/page-container';
import { StageConfigurationModal, type PipelineStageConfig } from '@/components/pipeline/StageConfigurationModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';
import { formatPhp } from '@/lib/format';

interface StageDef extends PipelineStageConfig {
    id: number;
    stage_key: string;
    label: string;
    color: string;
    sort_order: number;
    is_provisional: boolean;
    allowed_transitions?: string[] | null;
    description?: string | null;
    is_protected?: boolean;
    required_remarks?: boolean;
    turnaround_hours?: number | null;
    archived_at?: string | null;
}

interface LeadRow {
    id: number;
    uuid: string;
    lead_code: string;
    first_name?: string | null;
    last_name?: string | null;
    company_or_name: string;
    contact_person?: string | null;
    email?: string | null;
    phone?: string | null;
    lead_source: string;
    business_entity_type?: string | null;
    estimated_amount?: string | null;
    loan_purpose?: string | null;
    stage: string;
    stage_entered_at?: string | null;
    next_follow_up_at?: string | null;
    priority: string;
    version_lock: number;
    assigned_cro?: { id: number; name: string } | null;
    industry?: { id: number; code?: string; name: string } | null;
    checklist_total_count?: number;
    checklist_collected_count?: number;
    checklist_verified_count?: number;
    checklist_pending_count?: number;
    progress?: {
        total: number;
        collected: number;
        verified: number;
        missing: number;
        percent: number;
        verified_percent: number;
    };
    converted_opportunity?: { id: number; application_no: string; opportunity_stage: string } | null;
    converted_by_user?: { id: number; name: string } | null;
}

export default function CrmLeadsIndex({
    leads,
    stages,
    allStages = [],
    industries,
    users = [],
    filters,
    preferredView,
    canConfigureStages = false,
}: {
    leads: { data: LeadRow[]; total: number } & LaravelPaginationMeta;
    stages: StageDef[];
    allStages?: PipelineStageConfig[];
    industries: { id: number; code: string; name: string }[];
    users?: { id: number; name: string }[];
    filters: { search: string; stage: string; outcome?: string; industry_id?: string; assigned_cro_id?: string };
    preferredView: string;
    canConfigureStages?: boolean;
}) {
    const [view, setView] = useState<ViewType>((preferredView === 'list' ? 'list' : 'kanban') as ViewType);
    const [search, setSearch] = useState(filters.search ?? '');
    const [outcomeFilter, setOutcomeFilter] = useState(filters.outcome ?? 'active');
    const [industryFilter, setIndustryFilter] = useState(filters.industry_id ?? '');
    const [croFilter, setCroFilter] = useState(filters.assigned_cro_id ?? '');
    const [stageFilter, setStageFilter] = useState(filters.stage ?? '');
    const [createOpen, setCreateOpen] = useState(false);
    const [createStep, setCreateStep] = useState<1 | 2 | 3>(1);
    const [lostModal, setLostModal] = useState<{ lead: LeadRow; reason: string } | null>(null);
    const [deleteModal, setDeleteModal] = useState<{ lead: LeadRow; reason: string } | null>(null);
    const [preview, setPreview] = useState<IndustryChecklistPreviewData | null>(null);
    const [previewLoading, setPreviewLoading] = useState(false);
    const [stageModal, setStageModal] = useState<{ open: boolean; stage: PipelineStageConfig | null; mode: 'create' | 'edit' | 'archive' }>({
        open: false,
        stage: null,
        mode: 'create',
    });

    const form = useForm({
        first_name: '',
        last_name: '',
        company_or_name: '',
        contact_person: '',
        email: '',
        phone: '',
        business_address: '',
        lead_source: 'referral',
        industry_id: industries[0]?.id ? String(industries[0].id) : '',
        business_entity_type: 'sole_proprietorship',
        estimated_amount: '',
        loan_purpose: '',
        priority: 'normal',
        first_call_notes: '',
    });

    useEffect(() => {
        if (!createOpen || !form.data.industry_id) {
            setPreview(null);
            return;
        }
        const controller = new AbortController();
        setPreviewLoading(true);
        fetch(`/api/industries/${form.data.industry_id}/checklist-preview`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((r) => (r.ok ? r.json() : null))
            .then((data) => {
                if (!controller.signal.aborted) setPreview(data);
            })
            .catch(() => {
                if (!controller.signal.aborted) setPreview(null);
            })
            .finally(() => {
                if (!controller.signal.aborted) setPreviewLoading(false);
            });
        return () => {
            controller.abort();
        };
    }, [createOpen, form.data.industry_id]);

    const switchView = (next: ViewType) => {
        setView(next);
        router.post('/workflows/preferences', { module_key: 'crm_leads', default_view: next }, { preserveState: true, preserveScroll: true });
    };

    const columns: KanbanColumnDef[] = stages.map((s) => ({
        id: s.stage_key,
        stageId: s.id,
        title: s.label,
        color: s.color,
        is_protected: s.is_protected,
        card_fields: s.card_fields,
    }));

    const cards: KanbanCardItem[] = leads.data.map((l) => {
        const prog = l.progress;
        const total = prog?.total ?? l.checklist_total_count ?? 0;
        const collected = prog?.collected ?? l.checklist_collected_count ?? 0;
        const verifiedPct = prog?.verified_percent ?? 0;
        const collectionPct = prog?.percent ?? (total > 0 ? Math.round((collected / total) * 100) : 0);
        const missing = prog?.missing ?? l.checklist_pending_count ?? Math.max(0, total - collected);
        const amountLabel = l.estimated_amount ? formatPhp(l.estimated_amount) : null;
        const docsLabel = total > 0 ? `${collected}/${total} req • ${missing} missing` : null;
        const metaParts = [amountLabel, docsLabel].filter(Boolean).join(' • ');

        const showProgress = l.stage === 'requirements_collected' || l.stage === 'complete';
        const quickAction =
            l.stage === 'requirements_collected'
                ? { label: 'Upload Documents', href: `/crm/leads/${l.id}#requirements` }
                : l.stage === 'complete'
                  ? { label: 'Review & Convert', href: `/crm/leads/${l.id}` }
                  : null;

        return {
            id: l.id,
            uuid: l.uuid,
            reference_no: l.lead_code,
            title: l.company_or_name,
            column_id: l.stage,
            priority: l.priority || 'normal',
            status: l.stage,
            version_lock: l.version_lock || 1,
            assigned_user: l.assigned_cro?.name ?? null,
            department: l.industry?.name ?? null,
            due_at: l.next_follow_up_at ?? null,
            documents_count: collected,
            sla_status: metaParts || null,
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
            href: `/crm/leads/${l.id}`,
        };
    });

    const pageProps = usePage<{ flash?: { error?: string; success?: string } }>().props;
    const [transitionError, setTransitionError] = useState<string | null>(null);
    const [dismissedFlash, setDismissedFlash] = useState<string | null>(null);
    const activeError = transitionError ?? (pageProps.flash?.error && pageProps.flash.error !== dismissedFlash ? pageProps.flash.error : null);

    const canDrop = (sourceColId: string, targetColId: string): boolean => {
        if (targetColId === 'converted') return false;
        const sourceDef = stages.find((s) => s.stage_key === sourceColId);
        if (!sourceDef?.allowed_transitions || sourceDef.allowed_transitions.length === 0) return true;
        return sourceDef.allowed_transitions.includes(targetColId);
    };

    const handleMoveCard = (card: KanbanCardItem, targetColumnId: string) => {
        const lead = leads.data.find((l) => l.id === card.id);
        if (!lead) return;
        setTransitionError(null);
        if (targetColumnId === 'lost') {
            setLostModal({ lead, reason: '' });
            return;
        }
        router.post(
            `/crm/leads/${lead.id}/stage`,
            { stage: targetColumnId, version_lock: lead.version_lock },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const msg = Object.values(errors).flat().join(' ') || 'Unable to transition lead stage.';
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
            <Head title="Leads Pipeline" />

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
                    <h1 className="text-2xl font-bold tracking-tight">Leads Pipeline</h1>
                    <p className="text-xs text-muted-foreground">
                        Manage leads, collect requirements, and convert qualified clients into opportunities.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex rounded-md border border-border bg-muted/30 p-0.5 text-xs">
                        {([
                            { key: 'active', label: 'Active' },
                            { key: 'converted', label: 'Converted / Won' },
                            { key: 'lost', label: 'Lost' },
                            { key: 'all', label: 'All' },
                        ] as const).map((tab) => (
                            <button
                                key={tab.key}
                                type="button"
                                data-testid={`outcome-filter-${tab.key}`}
                                onClick={() => {
                                    setOutcomeFilter(tab.key);
                                    router.get('/crm/leads', {
                                        search: search || undefined,
                                        outcome: tab.key,
                                        industry_id: industryFilter || undefined,
                                        assigned_cro_id: croFilter || undefined,
                                        stage: stageFilter || undefined,
                                    }, { preserveState: true });
                                }}
                                className={`rounded px-2.5 py-1 font-medium transition ${
                                    outcomeFilter === tab.key
                                        ? 'bg-background text-foreground shadow-xs'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get('/crm/leads', { search: search || undefined }, { preserveState: true });
                        }}
                        className="relative w-56"
                    >
                        <Search className="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search leads..." className="h-8 pl-8 text-xs" />
                    </form>

                    <div className="w-52">
                        <SearchableIndustryCombobox
                            industries={industries}
                            value={industryFilter}
                            allowAllOption
                            allLabel="All Industries"
                            onChange={(val) => {
                                setIndustryFilter(val);
                                router.get('/crm/leads', {
                                    search: search || undefined,
                                    industry_id: val || undefined,
                                    assigned_cro_id: croFilter || undefined,
                                    stage: stageFilter || undefined,
                                }, { preserveState: true });
                            }}
                        />
                    </div>

                    <select
                        aria-label="Filter by assigned employee"
                        value={croFilter}
                        onChange={(e) => {
                            const val = e.target.value;
                            setCroFilter(val);
                            router.get('/crm/leads', {
                                search: search || undefined,
                                industry_id: industryFilter || undefined,
                                assigned_cro_id: val || undefined,
                                stage: stageFilter || undefined,
                            }, { preserveState: true });
                        }}
                        className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        <option value="">All Employees</option>
                        {users.map((u) => (
                            <option key={u.id} value={String(u.id)}>{u.name}</option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by status"
                        value={stageFilter}
                        onChange={(e) => {
                            const val = e.target.value;
                            setStageFilter(val);
                            router.get('/crm/leads', {
                                search: search || undefined,
                                industry_id: industryFilter || undefined,
                                assigned_cro_id: croFilter || undefined,
                                stage: val || undefined,
                            }, { preserveState: true });
                        }}
                        className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        <option value="">All Stages</option>
                        {stages.map((s) => (
                            <option key={s.stage_key} value={s.stage_key}>{s.label}</option>
                        ))}
                    </select>

                    <ViewSwitcher availableViews={['kanban', 'list']} activeView={view} onChange={switchView} />

                    {canConfigureStages && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5"
                            onClick={() => setStageModal({ open: true, stage: null, mode: 'create' })}
                            data-testid="add-stage-btn"
                        >
                            <Plus className="h-3.5 w-3.5" /> Add Stage
                        </Button>
                    )}

                    <Dialog open={createOpen} onOpenChange={(o) => { setCreateOpen(o); if (!o) setCreateStep(1); }}>
                        <DialogTrigger asChild>
                            <Button size="sm" className="h-8 gap-1.5" data-testid="new-lead-btn">
                                <Plus className="h-3.5 w-3.5" /> New Lead
                            </Button>
                        </DialogTrigger>
                        <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                            <DialogHeader>
                                <DialogTitle>Create New Lead</DialogTitle>
                                <DialogDescription>
                                    Capture prospect information and preview dynamic industry-specific document requirements.
                                </DialogDescription>
                            </DialogHeader>

                            <div className="flex items-center gap-2 border-b border-border pb-3 text-xs">
                                {([
                                    { step: 1, label: '1. Lead Info' },
                                    { step: 2, label: '2. Business & Industry' },
                                    { step: 3, label: '3. Document Preview' },
                                ] as const).map((item) => (
                                    <button
                                        key={item.step}
                                        type="button"
                                        onClick={() => setCreateStep(item.step)}
                                        className={`rounded-md px-2.5 py-1 font-medium transition ${
                                            createStep === item.step
                                                ? 'bg-primary text-primary-foreground'
                                                : 'bg-muted text-muted-foreground hover:text-foreground'
                                        }`}
                                    >
                                        {item.label}
                                    </button>
                                ))}
                            </div>

                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    form.post('/crm/leads', {
                                        onSuccess: () => {
                                            setCreateOpen(false);
                                            setCreateStep(1);
                                            form.reset();
                                        },
                                    });
                                }}
                                className="space-y-4"
                            >
                                {createStep === 1 && (
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <Label>First Name</Label>
                                            <Input
                                                value={form.data.first_name}
                                                onChange={(e) => {
                                                    const first = e.target.value;
                                                    form.setData('first_name', first);
                                                    if (!form.data.contact_person) {
                                                        form.setData('contact_person', `${first} ${form.data.last_name}`.trim());
                                                    }
                                                }}
                                            />
                                        </div>
                                        <div>
                                            <Label>Last Name</Label>
                                            <Input
                                                value={form.data.last_name}
                                                onChange={(e) => {
                                                    const last = e.target.value;
                                                    form.setData('last_name', last);
                                                    form.setData('contact_person', `${form.data.first_name} ${last}`.trim());
                                                }}
                                            />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <Label htmlFor="lead-company-input">Registered Business Name *</Label>
                                            <Input
                                                id="lead-company-input"
                                                data-testid="lead-company-input"
                                                value={form.data.company_or_name}
                                                onChange={(e) => form.setData('company_or_name', e.target.value)}
                                                required
                                            />
                                            {form.errors.company_or_name && (
                                                <p className="mt-1 text-xs text-destructive">{form.errors.company_or_name}</p>
                                            )}
                                        </div>
                                        <div>
                                            <Label htmlFor="lead-email-input">Email Address</Label>
                                            <Input id="lead-email-input" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                                            {form.errors.email && <p className="mt-1 text-xs text-destructive">{form.errors.email}</p>}
                                        </div>
                                        <div>
                                            <Label htmlFor="lead-phone-input">Contact Number</Label>
                                            <Input id="lead-phone-input" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                                            {form.errors.phone && <p className="mt-1 text-xs text-destructive">{form.errors.phone}</p>}
                                        </div>
                                        <div>
                                            <Label>Lead Source</Label>
                                            <select value={form.data.lead_source} onChange={(e) => form.setData('lead_source', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                                <option value="referral">Referral</option>
                                                <option value="walk_in">Walk-in</option>
                                                <option value="social_media">Social Media</option>
                                                <option value="website">Website</option>
                                                <option value="telemarketing">Telemarketing</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Priority</Label>
                                            <select value={form.data.priority} onChange={(e) => form.setData('priority', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                                <option value="low">Low</option>
                                                <option value="normal">Normal</option>
                                                <option value="high">High</option>
                                                <option value="urgent">Urgent</option>
                                            </select>
                                        </div>
                                    </div>
                                )}

                                {createStep === 2 && (
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="sm:col-span-2">
                                            <Label>Industry (75 Templates)</Label>
                                            <SearchableIndustryCombobox
                                                industries={industries}
                                                value={form.data.industry_id}
                                                onChange={(val) => form.setData('industry_id', val)}
                                            />
                                        </div>
                                        <div>
                                            <Label>Business Entity Type</Label>
                                            <select value={form.data.business_entity_type} onChange={(e) => form.setData('business_entity_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                                <option value="sole_proprietorship">Sole Proprietorship</option>
                                                <option value="partnership">Partnership</option>
                                                <option value="corporation">Corporation</option>
                                                <option value="opc">One Person Corporation (OPC)</option>
                                                <option value="cooperative">Cooperative / Non-Profit</option>
                                            </select>
                                        </div>
                                        <div>
                                            <Label htmlFor="lead-estimated-amount-input">Requested Loan Amount (PHP)</Label>
                                            <Input
                                                id="lead-estimated-amount-input"
                                                type="number"
                                                min="0"
                                                max="9999999999.99"
                                                step="0.01"
                                                value={form.data.estimated_amount}
                                                onChange={(e) => form.setData('estimated_amount', e.target.value)}
                                            />
                                            {form.errors.estimated_amount && (
                                                <p className="mt-1 text-xs text-destructive">{form.errors.estimated_amount}</p>
                                            )}
                                        </div>
                                        <div className="sm:col-span-2">
                                            <Label>Business Address</Label>
                                            <Input value={form.data.business_address} onChange={(e) => form.setData('business_address', e.target.value)} />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <Label>Loan Purpose</Label>
                                            <Input value={form.data.loan_purpose} onChange={(e) => form.setData('loan_purpose', e.target.value)} />
                                        </div>
                                        <div className="sm:col-span-2">
                                            <Label>Initial Call / Interview Notes</Label>
                                            <Input value={form.data.first_call_notes} onChange={(e) => form.setData('first_call_notes', e.target.value)} />
                                        </div>
                                    </div>
                                )}

                                {createStep === 3 && (
                                    <IndustryChecklistPreview preview={preview} loading={previewLoading} />
                                )}

                                <div className="flex items-center justify-between border-t border-border pt-3">
                                    <div className="flex gap-2">
                                        {createStep > 1 && (
                                            <Button type="button" variant="outline" size="sm" onClick={() => setCreateStep((s) => (s === 3 ? 2 : 1))}>
                                                Back
                                            </Button>
                                        )}
                                    </div>
                                    <div className="flex gap-2">
                                        {createStep < 3 && (
                                            <Button type="button" variant="outline" size="sm" data-testid="lead-next-step" onClick={() => setCreateStep((s) => (s === 1 ? 2 : 3))}>
                                                Next
                                            </Button>
                                        )}
                                        <Button type="submit" size="sm" disabled={form.processing} data-testid="save-lead-btn">
                                            {form.processing ? 'Saving...' : 'Save Lead'}
                                        </Button>
                                    </div>
                                </div>
                            </form>
                        </DialogContent>
                    </Dialog>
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
                                pipeline_key: 'leads_provisional',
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
                    title="Leads Pipeline"
                    data={leads.data}
                    rowKey={(lead) => lead.id}
                    pagination={leads}
                    searchPlaceholder="Filter visible leads..."
                    searchValue={(l) => `${l.lead_code} ${l.company_or_name} ${l.assigned_cro?.name ?? ''} ${l.industry?.name ?? ''}`}
                    filters={[
                        {
                            key: 'stage',
                            label: 'Stages',
                            options: stages.map((s) => ({ value: s.stage_key, label: s.label })),
                            match: (l, v) => l.stage === v,
                        },
                    ]}
                    columns={[
                        {
                            key: 'lead_code',
                            header: 'Lead #',
                            sortable: true,
                            sortValue: (l) => l.lead_code,
                            render: (lead) => (
                                <Link href={`/crm/leads/${lead.id}`} className="font-mono text-xs font-semibold text-primary hover:underline">
                                    {lead.lead_code}
                                </Link>
                            ),
                        },
                        {
                            key: 'company_or_name',
                            header: 'Name / Company',
                            sortable: true,
                            sortValue: (l) => l.company_or_name,
                            render: (lead) => (
                                <div>
                                    <p className="font-medium">{lead.company_or_name}</p>
                                    {lead.industry?.name && <p className="text-[11px] text-muted-foreground">{lead.industry.name}</p>}
                                </div>
                            ),
                        },
                        {
                            key: 'stage',
                            header: 'Stage',
                            sortable: true,
                            sortValue: (l) => l.stage,
                            render: (lead) => (
                                <Badge variant="outline">
                                    {stages.find((s) => s.stage_key === lead.stage)?.label ?? lead.stage}
                                </Badge>
                            ),
                        },
                        {
                            key: 'estimated_amount',
                            header: 'Est. Amount',
                            align: 'right',
                            sortable: true,
                            sortValue: (l) => Number(l.estimated_amount ?? 0),
                            render: (lead) => (
                                <span className="font-mono tabular-nums">
                                    {lead.estimated_amount ? formatPhp(lead.estimated_amount) : '—'}
                                </span>
                            ),
                        },
                        {
                            key: 'assigned_cro',
                            header: 'Assigned CRO',
                            sortable: true,
                            sortValue: (l) => l.assigned_cro?.name ?? '',
                            render: (lead) => <span className="text-xs">{lead.assigned_cro?.name ?? '—'}</span>,
                        },
                        {
                            key: 'actions',
                            header: 'Actions',
                            align: 'right',
                            className: 'print:hidden',
                            render: (lead) => (
                                <div className="inline-flex items-center gap-1.5">
                                    {lead.converted_opportunity ? (
                                        <Link href={`/opportunities/${lead.converted_opportunity.id}`}>
                                            <Button size="sm" variant="secondary" className="h-7 text-xs">
                                                {lead.converted_opportunity.application_no}
                                            </Button>
                                        </Link>
                                    ) : (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            className="h-7 gap-1 text-xs"
                                            onClick={() => router.post(`/crm/leads/${lead.id}/convert-opportunity`)}
                                        >
                                            <ArrowRightCircle className="h-3.5 w-3.5 text-emerald-600" /> Convert
                                        </Button>
                                    )}
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        className="h-7 px-2 text-destructive"
                                        onClick={() => setDeleteModal({ lead, reason: '' })}
                                        aria-label={`Archive ${lead.lead_code}`}
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            ),
                        },
                    ]}
                />
            )}

            <Dialog open={!!lostModal} onOpenChange={(o) => !o && setLostModal(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Mark Lead as Lost</DialogTitle>
                        <DialogDescription>Provide a reason for marking {lostModal?.lead.lead_code} as Lost.</DialogDescription>
                    </DialogHeader>
                    <div className="space-y-3">
                        <Input
                            value={lostModal?.reason ?? ''}
                            onChange={(e) => lostModal && setLostModal({ ...lostModal, reason: e.target.value })}
                            placeholder="Reason for lost lead..."
                        />
                        <Button
                            className="w-full"
                            onClick={() => {
                                if (!lostModal) return;
                                router.post(
                                    `/crm/leads/${lostModal.lead.id}/stage`,
                                    { stage: 'lost', version_lock: lostModal.lead.version_lock, lost_reason: lostModal.reason },
                                    { onSuccess: () => setLostModal(null) },
                                );
                            }}
                        >
                            Confirm Lost
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
            <Dialog open={!!deleteModal} onOpenChange={(o) => !o && setDeleteModal(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Archive Lead</DialogTitle>
                        <DialogDescription>Provide an audit reason for archiving {deleteModal?.lead.lead_code}.</DialogDescription>
                    </DialogHeader>
                    <div className="space-y-3">
                        <Input
                            value={deleteModal?.reason ?? ''}
                            onChange={(e) => deleteModal && setDeleteModal({ ...deleteModal, reason: e.target.value })}
                            placeholder="Reason for archiving lead..."
                        />
                        <Button
                            variant="destructive"
                            className="w-full"
                            disabled={!deleteModal?.reason.trim()}
                            onClick={() => {
                                if (!deleteModal) return;
                                router.delete(`/crm/leads/${deleteModal.lead.id}`, {
                                    data: { deletion_reason: deleteModal.reason.trim() },
                                    onSuccess: () => setDeleteModal(null),
                                });
                            }}
                        >
                            Confirm Archive
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            <StageConfigurationModal
                open={stageModal.open}
                onOpenChange={(open) => setStageModal((prev) => ({ ...prev, open }))}
                pipelineKey="leads_provisional"
                stage={stageModal.stage}
                allStages={allStages.length > 0 ? allStages : stages}
                initialMode={stageModal.mode}
            />
        </PageContainer>
    );
}
