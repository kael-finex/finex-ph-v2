import { Head, Link } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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
    ['PHASE-A', 'A: Intake'],
    ['PHASE-B', 'B: Verification'],
    ['PHASE-C', 'C: Analysis & Compliance'],
    ['PHASE-D', 'D: Decision & Insurance'],
    ['PHASE-E', 'E: Docs & Signing'],
    ['PHASE-F', 'F: Book & Release'],
    ['PHASE-G', 'G: Closeout'],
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

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Recent Loan Applications</CardTitle>
                </CardHeader>
                <CardContent>
                    {recentApplications.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No loan applications created yet.</p>
                    ) : (
                        <div className="divide-y divide-border">
                            {recentApplications.map((app) => (
                                <div key={app.id} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                    <div>
                                        <Link href={`/lending/applications/${app.id}`} className="font-semibold text-primary hover:underline">
                                            {app.application_no}
                                        </Link>
                                        <span className="ml-2 text-foreground">{app.primary_client?.display_name}</span>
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
                    )}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
