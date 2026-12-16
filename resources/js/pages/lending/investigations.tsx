import { Head, Link, router } from '@inertiajs/react';
import { Calendar, Search, SearchCheck } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

export default function InvestigationsWorkspace({
    applications,
    filters,
}: {
    applications: { data: any[]; total?: number };
    filters: { search: string; status: string };
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    const applyFilters = (e?: React.FormEvent) => {
        e?.preventDefault();
        router.get('/lending/investigations', { search, status }, { preserveState: true, replace: true });
    };

    const rows = applications?.data ?? [];

    return (
        <PageContainer width="wide" className="space-y-6 p-4 md:p-6">
            <Head title="Investigations Workspace | FINEX.PH" />

            <PageHeader
                title="Credit Investigations Workspace"
                description="Field validation queue, scheduled CI appointments, and investigator assignments."
                actions={
                    <Button asChild variant="outline" size="sm" className="gap-1.5">
                        <Link href="/workflows/activities">
                            <Calendar className="size-4" />
                            Open Calendar
                        </Link>
                    </Button>
                }
            />

            <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
                <div className="relative flex-1 sm:max-w-xs">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search application # or client..."
                        className="pl-8"
                    />
                </div>
                <select
                    value={status}
                    onChange={(e) => {
                        setStatus(e.target.value);
                        router.get('/lending/investigations', { search, status: e.target.value }, { preserveState: true, replace: true });
                    }}
                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">All Statuses</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="completed">Completed</option>
                    <option value="rescheduled">Rescheduled</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <Button type="submit" size="sm" variant="secondary">
                    Filter
                </Button>
            </form>

            {rows.length === 0 ? (
                <Card>
                    <CardContent className="flex flex-col items-center justify-center gap-2 py-12 text-center text-sm text-muted-foreground">
                        <SearchCheck className="size-8 text-muted-foreground/60" />
                        No credit investigation records match the current filter.
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {rows.map((app: any) => {
                        const latestInv = app.investigations?.[0] ?? null;
                        const apptDate = latestInv?.scheduled_date
                            ? `${String(latestInv.scheduled_date).slice(0, 10)} ${latestInv.start_time ?? ''}`.trim()
                            : 'Not scheduled';
                        return (
                            <Card key={app.id} className="transition hover:border-primary/50">
                                <CardContent className="space-y-3 p-4">
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <span className="font-mono text-xs font-semibold text-primary">
                                                    {app.application_no}
                                                </span>
                                                <Badge variant="outline" className="text-[11px]">
                                                    {formatStatusLabel(app.opportunity_stage)}
                                                </Badge>
                                            </div>
                                            <h3 className="mt-1 text-base font-semibold text-foreground">
                                                {app.primary_client?.display_name ?? 'Client'}
                                            </h3>
                                        </div>
                                        <Badge variant={latestInv?.appointment_status === 'scheduled' ? 'default' : 'secondary'}>
                                            {formatStatusLabel(latestInv?.appointment_status ?? latestInv?.status ?? 'Pending Schedule')}
                                        </Badge>
                                    </div>

                                    <div className="grid gap-1 text-xs text-muted-foreground sm:grid-cols-2">
                                        <div>Amount: <span className="font-medium text-foreground tabular-nums">{formatPhp(app.requested_amount ?? 0)}</span></div>
                                        <div>Investigator: <span className="font-medium text-foreground">{latestInv?.investigator?.name ?? 'Unassigned'}</span></div>
                                        <div>Appointment: <span className="font-medium text-foreground">{apptDate}</span></div>
                                        <div>Updated: <span className="font-medium text-foreground">{formatDateTimeManila(app.updated_at)}</span></div>
                                    </div>

                                    <div className="flex items-center justify-end gap-2 border-t border-border pt-2.5">
                                        <Button asChild size="sm" variant="outline">
                                            <Link href={`/opportunities/${app.id}?tab=Credit+Investigation`}>
                                                Open Investigation
                                            </Link>
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </PageContainer>
    );
}
