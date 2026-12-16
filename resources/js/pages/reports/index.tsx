import { Head, router } from '@inertiajs/react';
import { BarChart3, Download } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatPhp } from '@/lib/format';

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
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head title="Reports & Analytics" />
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

                <DataTable
                    title="Loan Pipeline"
                    data={applications}
                    rowKey={(r) => r.id}
                    searchPlaceholder="Search application #, client, department..."
                    searchValue={(r) => `${r.reference_number} ${r.client_name} ${r.department_name} ${r.status} ${r.current_phase_code}`}
                    filters={[
                        {
                            key: 'status',
                            label: 'Statuses',
                            options: Array.from(new Set(applications.map((a) => a.status).filter(Boolean))).map((s) => ({
                                value: s,
                                label: s.replace(/_/g, ' '),
                            })),
                            match: (r, val) => r.status === val,
                        } satisfies DataTableFilterDef<AppRow>,
                        {
                            key: 'phase',
                            label: 'Phases',
                            options: Array.from(new Set(applications.map((a) => a.current_phase_code).filter(Boolean))).map((p) => ({
                                value: p,
                                label: `Phase ${p}`,
                            })),
                            match: (r, val) => r.current_phase_code === val,
                        } satisfies DataTableFilterDef<AppRow>,
                    ]}
                    columns={[
                        {
                            key: 'reference_number',
                            header: 'Application #',
                            sortable: true,
                            sortValue: (r) => r.reference_number,
                            render: (r) => <span className="font-mono text-xs font-medium">{r.reference_number}</span>,
                        },
                        {
                            key: 'client_name',
                            header: 'Client',
                            sortable: true,
                            sortValue: (r) => r.client_name,
                            render: (r) => <span className="font-medium">{r.client_name}</span>,
                        },
                        {
                            key: 'department_name',
                            header: 'Department',
                            sortable: true,
                            sortValue: (r) => r.department_name,
                            render: (r) => r.department_name,
                        },
                        {
                            key: 'current_phase_code',
                            header: 'Phase',
                            sortable: true,
                            sortValue: (r) => r.current_phase_code,
                            render: (r) => <Badge variant="secondary">{r.current_phase_code}</Badge>,
                        },
                        {
                            key: 'status',
                            header: 'Status',
                            sortable: true,
                            sortValue: (r) => r.status,
                            render: (r) => <Badge variant="outline" className="capitalize">{r.status.replace(/_/g, ' ')}</Badge>,
                        },
                        {
                            key: 'requested_amount',
                            header: 'Requested Amount',
                            align: 'right',
                            sortable: true,
                            sortValue: (r) => Number(r.requested_amount),
                            render: (r) => <span className="tabular-nums">{formatPhp(r.requested_amount)}</span>,
                        },
                        {
                            key: 'created_at',
                            header: 'Created',
                            align: 'right',
                            sortable: true,
                            sortValue: (r) => r.created_at,
                            render: (r) => <span className="text-xs text-muted-foreground tabular-nums">{r.created_at}</span>,
                        },
                    ] satisfies DataTableColumn<AppRow>[]}
                    printable
                />
            </PageContainer>
    );
}
