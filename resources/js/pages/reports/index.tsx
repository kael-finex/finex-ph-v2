import { Head, router } from '@inertiajs/react';
import { BarChart3, Download } from 'lucide-react';
import { useState } from 'react';
import { EnterpriseViewShell } from '@/components/enterprise/enterprise-view-shell';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

interface AppRow extends Record<string, unknown> {
    id: number;
    reference_number: string;
    client_name: string;
    department_name: string;
    status: string;
    current_phase_code: string;
    requested_amount: string;
    created_at: string;
}

export default function ReportsIndex({
    applications,
    departments,
    filters,
    summary,
    canExport,
}: {
    applications: AppRow[];
    departments: { id: number; name: string }[];
    filters: { department_id: number | null; date_from: string | null; date_to: string | null };
    summary: { total_applications: number; active_loans: number; open_collections: number; active_legal_cases: number };
    canExport: boolean;
}) {
    const [deptId, setDeptId] = useState(filters.department_id ? String(filters.department_id) : '');
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/reports', {
            department_id: deptId || undefined,
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
        }, { preserveState: true });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Reports & Analytics', href: '/reports' }]}>
            <Head title="Reports & Analytics" />
            <PageContainer width="wide" className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-bold tracking-tight">
                            <BarChart3 className="h-6 w-6 text-emerald-600" />
                            Reports &amp; Enterprise Analytics
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Real-time database-backed pipeline, servicing, collections, and legal analytics with multi-view switching and CSV export.
                        </p>
                    </div>
                    {canExport && (
                        <a href="/reports/export">
                            <Button variant="outline" size="sm" className="gap-1.5">
                                <Download className="h-4 w-4" /> Server CSV Export
                            </Button>
                        </a>
                    )}
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Filtered Applications</CardTitle></CardHeader><CardContent><p className="text-2xl font-bold tabular-nums">{summary.total_applications}</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Active Loan Accounts</CardTitle></CardHeader><CardContent><p className="text-2xl font-bold tabular-nums">{summary.active_loans}</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Open Collection Cases</CardTitle></CardHeader><CardContent><p className="text-2xl font-bold tabular-nums">{summary.open_collections}</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Active Legal Holds</CardTitle></CardHeader><CardContent><p className="text-2xl font-bold tabular-nums">{summary.active_legal_cases}</p></CardContent></Card>
                </div>

                <form onSubmit={applyFilters} className="grid gap-3 rounded-lg border bg-card p-3 sm:grid-cols-4">
                    <div>
                        <Label className="text-xs">Department</Label>
                        <select value={deptId} onChange={(e) => setDeptId(e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                            <option value="">All Departments</option>
                            {departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <Label className="text-xs">Date From</Label>
                        <Input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className="h-9 text-xs" />
                    </div>
                    <div>
                        <Label className="text-xs">Date To</Label>
                        <Input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} className="h-9 text-xs" />
                    </div>
                    <div className="flex items-end">
                        <Button type="submit" size="sm" className="w-full">Apply Filters</Button>
                    </div>
                </form>

                <EnterpriseViewShell
                    title="Loan Pipeline"
                    records={applications}
                    statusKey="status"
                    dateKey="created_at"
                    searchKeys={['reference_number', 'client_name', 'department_name', 'status']}
                    exportFilename="finex-pipeline-view.csv"
                    columns={[
                        { key: 'reference_number', label: 'Application #' },
                        { key: 'client_name', label: 'Client' },
                        { key: 'department_name', label: 'Department' },
                        { key: 'current_phase_code', label: 'Phase' },
                        { key: 'status', label: 'Status', render: (r) => <Badge variant="outline">{String(r.status)}</Badge> },
                        { key: 'requested_amount', label: 'Requested Amount', numeric: true },
                        { key: 'created_at', label: 'Created', numeric: true },
                    ]}
                />
            </PageContainer>
        </AppLayout>
    );
}
