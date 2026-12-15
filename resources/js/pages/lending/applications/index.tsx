import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { ViewSwitcher } from '@/components/view-switcher';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

const PHASE_COLUMNS = [
    { code: 'PHASE-A', title: 'A — Intake' },
    { code: 'PHASE-B', title: 'B — Verification & Data Pull' },
    { code: 'PHASE-C', title: 'C — Financial & Compliance' },
    { code: 'PHASE-D', title: 'D — Decision & Insurance' },
    { code: 'PHASE-E', title: 'E — Documentation & Signing' },
    { code: 'PHASE-F', title: 'F — Book & Release' },
    { code: 'PHASE-G', title: 'G — Closeout' },
];

export default function LoanApplicationsIndex({
    applications,
    clients,
    industries,
    filters,
}: any) {
    const { can } = usePermissions();
    const [viewMode, setViewMode] = useState<'kanban' | 'list'>('kanban');
    const [search, setSearch] = useState(filters.search ?? '');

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
            onSuccess: () => form.reset('requested_amount', 'loan_purpose'),
        });
    };

    const cards = applications?.data ?? [];

    return (
        <PageContainer width="full" className="space-y-5 p-6">
            <Head title="Loan Applications" />

            <PageHeader
                title="Credit Assessment Kanban & Applications"
                description="7-phase BP-001 pipeline (Phases A–G) with 34-step progress tracking."
                actions={
                    <ViewSwitcher
                        activeView={viewMode}
                        availableViews={['kanban', 'list']}
                        onChange={(v) => setViewMode(v === 'list' ? 'list' : 'kanban')}
                    />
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

            {can('loan-applications.create') && (
                <Card>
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
                <div className="flex gap-4 overflow-x-auto pb-4">
                    {PHASE_COLUMNS.map((col) => {
                        const colCards = cards.filter((c: any) => c.current_phase_code === col.code);
                        return (
                            <div
                                key={col.code}
                                className="flex w-72 shrink-0 flex-col rounded-xl border border-border bg-muted/30 p-3"
                            >
                                <div className="mb-3 flex items-center justify-between">
                                    <span className="text-xs font-semibold uppercase tracking-wide text-foreground">
                                        {col.title}
                                    </span>
                                    <Badge variant="secondary" className="tabular-nums">{colCards.length}</Badge>
                                </div>
                                <div className="flex flex-col gap-2.5">
                                    {colCards.length === 0 ? (
                                        <div className="rounded-lg border border-dashed border-border p-4 text-center text-xs text-muted-foreground">
                                            No applications
                                        </div>
                                    ) : (
                                        colCards.map((app: any) => (
                                            <Link
                                                key={app.id}
                                                href={`/lending/applications/${app.id}`}
                                                className="block rounded-lg border border-border bg-card p-3 transition hover:border-primary/60"
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="text-xs font-semibold text-primary">{app.application_no}</span>
                                                    <Badge variant="outline" className="text-[10px]">{app.status}</Badge>
                                                </div>
                                                <div className="mt-1 truncate text-sm font-medium text-foreground">
                                                    {app.primary_client?.display_name}
                                                </div>
                                                <div className="mt-1 text-xs font-semibold tabular-nums text-foreground">
                                                    {formatPhp(app.requested_amount)}
                                                </div>
                                                <div className="mt-2 flex items-center justify-between text-[11px] text-muted-foreground">
                                                    <span>{app.current_step_code}</span>
                                                    <span>{app.assigned_cad?.name ?? app.assigned_cro?.name ?? 'Unassigned'}</span>
                                                </div>
                                            </Link>
                                        ))
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            ) : (
                <Card>
                    <CardContent className="pt-6">
                        <div className="divide-y divide-border">
                            {cards.map((app: any) => (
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
