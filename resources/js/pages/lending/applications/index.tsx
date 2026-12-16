import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AlertCircle, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { KanbanBoard, type KanbanCardItem, type KanbanColumnDef } from '@/components/kanban/KanbanBoard';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { ViewSwitcher } from '@/components/view-switcher';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

const PHASE_COLUMNS: KanbanColumnDef[] = [
    { id: 'PHASE-A', title: 'A — Intake' },
    { id: 'PHASE-B', title: 'B — Verification & Data Pull' },
    { id: 'PHASE-C', title: 'C — Financial & Compliance' },
    { id: 'PHASE-D', title: 'D — Decision & Insurance' },
    { id: 'PHASE-E', title: 'E — Documentation & Signing' },
    { id: 'PHASE-F', title: 'F — Book & Release' },
    { id: 'PHASE-G', title: 'G — Closeout' },
];

export default function LoanApplicationsIndex({
    applications,
    clients,
    industries,
    filters,
}: any) {
    const { can } = usePermissions();
    const pageProps = usePage<{ flash?: { error?: string; status?: string } }>().props;
    const [viewMode, setViewMode] = useState<'kanban' | 'list'>('kanban');
    const [search, setSearch] = useState(filters.search ?? '');
    const [showCreateForm, setShowCreateForm] = useState(false);
    const [transitionError, setTransitionError] = useState<string | null>(null);
    const [dismissedFlash, setDismissedFlash] = useState<string | null>(null);

    const activeError =
        transitionError ??
        (pageProps.flash?.error && pageProps.flash.error !== dismissedFlash ? pageProps.flash.error : null);

    const form = useForm({
        primary_client_id: clients[0]?.id ? String(clients[0].id) : '',
        industry_id: industries[0]?.id ? String(industries[0].id) : '',
        loan_product_name: 'Business Loan',
        requested_amount: '',
        requested_term_months: '12',
        loan_purpose: '',
        priority: 'normal',
    });

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/lending/applications', {
            onSuccess: () => {
                form.reset('requested_amount', 'loan_purpose');
                setShowCreateForm(false);
            },
        });
    };

    const rawApplications: any[] = applications?.data ?? [];

    const kanbanCards: KanbanCardItem[] = rawApplications.map((app: any) => {
        const currentStepTitle = app.workflow_instance?.current_step?.title;
        const stepLabel = currentStepTitle ? `${app.current_step_code} · ${currentStepTitle}` : app.current_step_code;
        return {
            id: app.id,
            uuid: app.uuid ?? String(app.id),
            reference_no: app.application_no,
            title: app.primary_client?.display_name ?? app.loan_product_name ?? app.application_no,
            column_id: app.current_phase_code,
            priority: app.priority ?? 'normal',
            status: app.status ?? 'draft',
            version_lock: app.version_lock ?? 1,
            assigned_user: app.assigned_cad?.name ?? app.assigned_cro?.name ?? 'Unassigned',
            department: app.assigned_department?.name ?? null,
            stage_meta: [formatPhp(app.requested_amount), stepLabel].filter(Boolean),
            href: `/lending/applications/${app.id}`,
        };
    });

    const handleCardMove = (card: KanbanCardItem, targetColumnId: string) => {
        setTransitionError(null);
        const app = rawApplications.find((item) => item.id === card.id);
        if (!app) {
            return;
        }

        const outgoingTransitions: any[] = app.workflow_instance?.current_step?.outgoing_transitions ?? [];
        const matchingTransition = outgoingTransitions.find(
            (t: any) => t.to_step?.phase?.code === targetColumnId,
        );

        if (!matchingTransition) {
            const targetPhase = PHASE_COLUMNS.find((c) => c.id === targetColumnId)?.title ?? targetColumnId;
            const currentStepTitle = app.workflow_instance?.current_step?.title;
            const stepDesc = currentStepTitle ? `${app.current_step_code} (${currentStepTitle})` : app.current_step_code;
            setTransitionError(
                `Cannot move ${app.application_no} directly to ${targetPhase}: current step is ${stepDesc}. Open the application to advance through the required steps and approval gates.`,
            );
            return;
        }

        router.post(
            `/lending/applications/${app.id}/transition`,
            {
                transition_id: matchingTransition.id,
                version_lock: app.version_lock,
            },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const msg = Object.values(errors).flat().join(' ') || 'Unable to transition application phase.';
                    setTransitionError(msg);
                },
            },
        );
    };

    return (
        <PageContainer
            width="full"
            className={`flex flex-col space-y-4 px-6 pt-5 ${
                viewMode === 'kanban' ? 'pb-2 lg:h-[calc(100dvh-4rem)] lg:overflow-hidden' : 'pb-6'
            }`}
        >
            <Head title="Loan Applications" />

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

            <PageHeader
                title="Credit Assessment Kanban & Applications"
                description="7-phase BP-001 pipeline (Phases A–G) with 34-step progress tracking."
                actions={
                    <div className="flex items-center gap-2">
                        {can('loan-applications.create') && (
                            <Button
                                type="button"
                                size="sm"
                                variant={showCreateForm ? 'secondary' : 'default'}
                                onClick={() => setShowCreateForm((prev) => !prev)}
                            >
                                <Plus className="mr-1.5 h-4 w-4" />
                                New Application
                            </Button>
                        )}
                        <ViewSwitcher
                            activeView={viewMode}
                            availableViews={['kanban', 'list']}
                            onChange={(v) => setViewMode(v === 'list' ? 'list' : 'kanban')}
                        />
                    </div>
                }
            />

            <div className="flex flex-wrap items-center gap-2">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder="Search application # or client..."
                    className="max-w-xs"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => router.get('/lending/applications', { search }, { preserveState: true })}
                >
                    Search
                </Button>
                <Button type="button" variant={filters.scope === 'mine' ? 'default' : 'outline'} size="sm" onClick={() => router.get('/lending/applications', { scope: 'mine' })}>
                    My Applications
                </Button>
                <Button type="button" variant={filters.scope === 'unassigned' ? 'default' : 'outline'} size="sm" onClick={() => router.get('/lending/applications', { scope: 'unassigned' })}>
                    Unassigned CAD
                </Button>
                <Button type="button" variant={filters.scope === 'all' ? 'default' : 'outline'} size="sm" onClick={() => router.get('/lending/applications', { scope: 'all' })}>
                    All
                </Button>
            </div>

            {can('loan-applications.create') && showCreateForm && (
                <Card className="shrink-0">
                    <CardHeader>
                        <CardTitle className="text-base">New Loan Application</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {clients.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Register a client in <Link href="/lending/clients" className="text-primary underline">Clients & Borrowers</Link> before creating a loan application.
                            </p>
                        ) : (
                            <form onSubmit={handleCreate} className="grid gap-3 sm:grid-cols-4">
                                <select
                                    value={form.data.primary_client_id}
                                    onChange={(e) => form.setData('primary_client_id', e.target.value)}
                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    required
                                >
                                    {clients.map((c: any) => (
                                        <option key={c.id} value={c.id}>
                                            {c.client_code} — {c.display_name}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={form.data.industry_id}
                                    onChange={(e) => form.setData('industry_id', e.target.value)}
                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">Industry (Optional)</option>
                                    {industries.map((ind: any) => (
                                        <option key={ind.id} value={ind.id}>{ind.name}</option>
                                    ))}
                                </select>
                                <Input
                                    type="number"
                                    step="0.01"
                                    min="1000"
                                    placeholder="Requested amount (PHP) *"
                                    value={form.data.requested_amount}
                                    onChange={(e) => form.setData('requested_amount', e.target.value)}
                                    required
                                />
                                <Input
                                    placeholder="Loan purpose *"
                                    value={form.data.loan_purpose}
                                    onChange={(e) => form.setData('loan_purpose', e.target.value)}
                                    required
                                />
                                <div>
                                    <Button type="submit" size="sm" disabled={form.processing}>
                                        Create Draft Application
                                    </Button>
                                </div>
                            </form>
                        )}
                    </CardContent>
                </Card>
            )}

            {viewMode === 'kanban' ? (
                <KanbanBoard
                    columns={PHASE_COLUMNS}
                    cards={kanbanCards}
                    onCardMove={handleCardMove}
                    fullHeight
                />
            ) : (
                <Card>
                    <CardContent className="pt-6">
                        <div className="divide-y divide-border">
                            {rawApplications.map((app: any) => (
                                <div key={app.id} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                    <div>
                                        <Link href={`/lending/applications/${app.id}`} className="font-semibold text-primary hover:underline">
                                            {app.application_no}
                                        </Link>
                                        <span className="ml-2">{app.primary_client?.display_name}</span>
                                        <div className="text-xs text-muted-foreground">
                                            {app.current_phase_code} • {app.current_step_code}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="font-medium tabular-nums">{formatPhp(app.requested_amount)}</span>
                                        <Badge variant="outline">{app.status}</Badge>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            )}
        </PageContainer>
    );
}
