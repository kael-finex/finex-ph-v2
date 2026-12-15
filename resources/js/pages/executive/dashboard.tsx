import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function ExecutiveDashboard({
    metrics,
    departments,
    committees,
    authorityRules,
    canConfigureAuthority,
}: any) {
    const [edits, setEdits] = useState<Record<number, { min: string; max: string; status: string }>>({});

    const getEdit = (rule: any) =>
        edits[rule.id] ?? {
            min: rule.min_amount ?? '',
            max: rule.max_amount ?? '',
            status: rule.config_status,
        };

    return (
        <PageContainer width="standard" className="space-y-6 p-6">
            <Head title="Executive Workspace" />

            <PageHeader
                title="CEO & Executive Workspace"
                description="Organization-wide lending pipeline, department capacity, committee governance, and approval authority matrix."
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Total Clients</CardDescription>
                        <CardTitle className="text-3xl tabular-nums">{metrics.total_clients}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Active Applications</CardDescription>
                        <CardTitle className="text-3xl tabular-nums">{metrics.active_applications}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Pipeline Volume</CardDescription>
                        <CardTitle className="text-2xl tabular-nums text-primary">{formatPhp(metrics.pipeline_volume)}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Released Loan Amount</CardDescription>
                        <CardTitle className="text-2xl tabular-nums">{formatPhp(metrics.released_loan_amount ?? 0)}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardDescription>Outstanding Receivables</CardDescription>
                        <CardTitle className="text-2xl tabular-nums">{formatPhp(metrics.outstanding_receivables ?? 0)}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <Card><CardHeader className="pb-2"><CardDescription>Pending Decisions</CardDescription><CardTitle className="text-xl tabular-nums">{metrics.pending_credit_decisions ?? 0}</CardTitle></CardHeader></Card>
                <Card><CardHeader className="pb-2"><CardDescription>Upcoming (7d)</CardDescription><CardTitle className="text-xl tabular-nums">{metrics.upcoming_collections ?? 0}</CardTitle></CardHeader></Card>
                <Card><CardHeader className="pb-2"><CardDescription>Overdue / Bounced</CardDescription><CardTitle className="text-xl tabular-nums text-destructive">{metrics.overdue_installments ?? 0} / {metrics.bounced_cheques ?? 0}</CardTitle></CardHeader></Card>
                <Card><CardHeader className="pb-2"><CardDescription>Pending Extensions</CardDescription><CardTitle className="text-xl tabular-nums">{metrics.pending_extensions ?? 0}</CardTitle></CardHeader></Card>
                <Card><CardHeader className="pb-2"><CardDescription>Legal / Escalations</CardDescription><CardTitle className="text-xl tabular-nums text-amber-600">{metrics.active_legal_cases ?? 0} / {metrics.compliance_escalations ?? 0}</CardTitle></CardHeader></Card>
                <Card><CardHeader className="pb-2"><CardDescription>SLA Compliance</CardDescription><CardTitle className="text-xl tabular-nums">{metrics.sla_compliance_pct ?? 100}%</CardTitle></CardHeader></Card>
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">FINEX.PH Departments (REV. 2026.13)</CardTitle>
                    </CardHeader>
                    <CardContent className="divide-y divide-border text-sm">
                        {departments.map((d: any) => (
                            <div key={d.id} className="flex items-center justify-between py-2">
                                <span>{d.name} <span className="text-xs text-muted-foreground">({d.code})</span></span>
                                <Badge variant="secondary" className="tabular-nums">{d.memberships_count} active</Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Committees & Governance</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        {committees.map((c: any) => (
                            <div key={c.id} className="rounded-lg border p-3">
                                <div className="flex items-center justify-between font-medium">
                                    <span>{c.name} ({c.code})</span>
                                    <Badge variant="outline">{c.members_count} members</Badge>
                                </div>
                                <div className="mt-1 text-xs text-muted-foreground">Schedule: {c.meeting_schedule_rule}</div>
                                <div className="text-xs text-muted-foreground">Cutoff: {c.cutoff_rule}</div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Approval Authority Matrix</CardTitle>
                    <CardDescription>
                        Thresholds remain in pending_configuration until formally approved by executive authority.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3 text-sm">
                    {authorityRules.map((rule: any) => {
                        const ed = getEdit(rule);
                        return (
                            <div key={rule.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                                <div>
                                    <div className="font-semibold">{rule.authority_tier} ({rule.role_name})</div>
                                    <div className="text-xs text-muted-foreground">Code: {rule.code}</div>
                                </div>
                                {canConfigureAuthority ? (
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Input
                                            type="number"
                                            placeholder="Min PHP"
                                            value={ed.min}
                                            onChange={(e) => setEdits({ ...edits, [rule.id]: { ...ed, min: e.target.value } })}
                                            className="w-32"
                                        />
                                        <Input
                                            type="number"
                                            placeholder="Max PHP"
                                            value={ed.max}
                                            onChange={(e) => setEdits({ ...edits, [rule.id]: { ...ed, max: e.target.value } })}
                                            className="w-32"
                                        />
                                        <select
                                            value={ed.status}
                                            onChange={(e) => setEdits({ ...edits, [rule.id]: { ...ed, status: e.target.value } })}
                                            className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                        >
                                            <option value="pending_configuration">Pending Config</option>
                                            <option value="active">Active</option>
                                            <option value="retired">Retired</option>
                                        </select>
                                        <Button
                                            size="sm"
                                            onClick={() => router.post(`/executive/authority-rules/${rule.id}`, {
                                                min_amount: ed.min || null,
                                                max_amount: ed.max || null,
                                                config_status: ed.status,
                                            })}
                                        >
                                            Save
                                        </Button>
                                    </div>
                                ) : (
                                    <Badge variant="outline">{rule.config_status}</Badge>
                                )}
                            </div>
                        );
                    })}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
