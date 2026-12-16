import { Head, Link } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

interface DashboardProps {
    summary: {
        total: number;
        my_assigned: number;
        endorsed: number;
        returned: number;
        pending_handoffs: number;
    };
    byPhase: Record<string, number>;
    byStatus: Record<string, number>;
    recentApplications: Array<{
        id: number;
        application_no: string;
        requested_amount: string;
        status: string;
        current_phase_code: string;
        current_step_code: string;
        primary_client?: { client_code: string; display_name: string };
        assigned_cro?: { name: string } | null;
        assigned_cad?: { name: string } | null;
    }>;
}

const PHASES = [
    ['A', 'A: Intake'],
    ['B', 'B: Verification'],
    ['C', 'C: Analysis & Compliance'],
    ['D', 'D: Decision & Insurance'],
    ['E', 'E: Docs & Signing'],
    ['F', 'F: Book & Release'],
    ['G', 'G: Closeout'],
];

export default function CreditAssessmentDashboard({
    summary,
    byPhase,
    recentApplications,
}: DashboardProps) {
    return (
        <PageContainer width="standard" className="space-y-6 p-6">
            <Head title="Credit Assessment" />

            <PageHeader
                title="Credit Assessment & Origination"
                description="Live BP-001 pipeline overview across Phases A–G, pending handoffs, and assigned applications."
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="outline" size="sm">
                            <Link href="/lending/clients">Clients</Link>
                        </Button>
                        <Button asChild size="sm">
                            <Link href="/lending/applications">Open Kanban Board</Link>
                        </Button>
                    </div>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Total Applications</CardDescription>
                        <CardTitle className="text-3xl tabular-nums">{summary.total}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>My Assigned</CardDescription>
                        <CardTitle className="text-3xl tabular-nums">{summary.my_assigned}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Endorsed to CAD</CardDescription>
                        <CardTitle className="text-3xl tabular-nums text-primary">{summary.endorsed}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Returned to CRO</CardDescription>
                        <CardTitle className="text-3xl tabular-nums text-amber-600">{summary.returned}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Pending Handoffs</CardDescription>
                        <CardTitle className="text-3xl tabular-nums">{summary.pending_handoffs}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Applications by Credit Assessment Phase</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="grid gap-3 sm:grid-cols-4 lg:grid-cols-7">
                        {PHASES.map(([code, label]) => (
                            <div key={code} className="rounded-lg border border-border bg-muted/30 p-3">
                                <div className="text-xs font-medium text-muted-foreground">{label}</div>
                                <div className="mt-1 text-2xl font-bold tabular-nums">{byPhase[code] ?? 0}</div>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>

            <DataTable
                title="Recent Loan Applications"
                data={recentApplications}
                rowKey={(app) => app.id}
                searchPlaceholder="Search app #, client, or phase..."
                searchValue={(app) => `${app.application_no} ${app.primary_client?.display_name ?? ''} ${app.current_phase_code} ${app.status}`}
                filters={[
                    {
                        key: 'status',
                        label: 'Statuses',
                        options: Array.from(new Set(recentApplications.map((a) => a.status).filter(Boolean))).map((s) => ({
                            value: s,
                            label: s.replace(/_/g, ' '),
                        })),
                        match: (app, val) => app.status === val,
                    } satisfies DataTableFilterDef<DashboardProps['recentApplications'][number]>,
                ]}
                columns={[
                    {
                        key: 'application_no',
                        header: 'Application #',
                        sortable: true,
                        sortValue: (app) => app.application_no,
                        render: (app) => (
                            <Link href={`/lending/applications/${app.id}`} className="font-mono text-xs font-semibold text-primary hover:underline">
                                {app.application_no}
                            </Link>
                        ),
                    },
                    {
                        key: 'client',
                        header: 'Client',
                        sortable: true,
                        sortValue: (app) => app.primary_client?.display_name ?? '',
                        render: (app) => <span className="font-medium">{app.primary_client?.display_name ?? '—'}</span>,
                    },
                    {
                        key: 'phase',
                        header: 'Phase / Step',
                        sortable: true,
                        sortValue: (app) => `${app.current_phase_code}-${app.current_step_code}`,
                        render: (app) => (
                            <span className="text-xs text-muted-foreground">
                                Phase {app.current_phase_code} • {app.current_step_code}
                            </span>
                        ),
                    },
                    {
                        key: 'requested_amount',
                        header: 'Amount',
                        align: 'right',
                        sortable: true,
                        sortValue: (app) => Number(app.requested_amount),
                        render: (app) => <span className="font-medium tabular-nums">{formatPhp(app.requested_amount)}</span>,
                    },
                    {
                        key: 'status',
                        header: 'Status',
                        sortable: true,
                        sortValue: (app) => app.status,
                        render: (app) => <Badge variant="outline" className="capitalize">{app.status.replace(/_/g, ' ')}</Badge>,
                    },
                ] satisfies DataTableColumn<DashboardProps['recentApplications'][number]>[]}
                emptyMessage="No loan applications created yet."
                printable
            />
        </PageContainer>
    );
}
