import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ExternalLink, Eye, Search, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

export default function LendingInsuranceWorkspace({
    applications,
    filters,
    isHrRestricted = false,
}: {
    applications: { data: Array<any>; total: number };
    filters: { search: string; status: string };
    isHrRestricted?: boolean;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const galleryItems = useMemo<GalleryDocumentItem[]>(() => {
        const items: GalleryDocumentItem[] = [];
        for (const app of applications.data) {
            for (const doc of app.documents ?? []) {
                items.push({
                    documentId: doc.id,
                    referenceNo: doc.reference_no ?? `DOC-${doc.id}`,
                    title: `${app.application_no} — ${doc.title}`,
                    requirementName: doc.document_type?.name ?? 'Insurance Document',
                    status: doc.status,
                    currentVersionNo: doc.current_version_no ?? 1,
                    versions: doc.versions ?? [],
                });
            }
        }
        return items;
    }, [applications.data]);

    const applyFilter = (nextSearch: string, nextStatus: string) => {
        router.get('/lending/insurance', { search: nextSearch, status: nextStatus }, { preserveState: true, preserveScroll: true });
    };

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Insurance Workspace | FINEX.PH" />

            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div>
                    <h1 className="text-lg font-bold tracking-tight sm:text-xl">Insurance Workspace</h1>
                    <p className="text-xs text-muted-foreground">
                        Opportunities in Processing Insurance ({applications.total} active)
                        {isHrRestricted ? ' • HR Scoped View (Insurance-authorized records only)' : ''}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-56">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilter(search, status)}
                            placeholder="Search application or client..."
                            className="h-9 pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Insurance status"
                        value={status}
                        onChange={(e) => {
                            setStatus(e.target.value);
                            applyFilter(search, e.target.value);
                        }}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="applied">Applied</option>
                        <option value="issued">Issued</option>
                    </select>
                    <Button type="button" size="sm" variant="outline" onClick={() => applyFilter(search, status)}>
                        Apply
                    </Button>
                </div>
            </div>

            {applications.data.length === 0 ? (
                <div className="rounded-xl border border-dashed border-border bg-card p-8 text-center">
                    <ShieldCheck className="mx-auto mb-2 h-6 w-6 text-muted-foreground" />
                    <p className="text-sm font-medium">No opportunities currently in Processing Insurance.</p>
                    <p className="mt-1 text-xs text-muted-foreground">Contracted opportunities moved to Awaiting Insurance will appear here.</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {applications.data.map((app) => {
                        const summary = app.insurance_summary ?? { latest_record: null, pending_actions: [], is_ready: false };
                        const rec = summary.latest_record;
                        return (
                            <div key={app.id} className="flex flex-col justify-between rounded-xl border border-border bg-card p-4">
                                <div className="space-y-3">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p className="font-mono text-xs font-semibold text-primary">{app.application_no}</p>
                                            <h2 className="text-sm font-bold text-foreground">{app.primary_client?.display_name ?? 'Borrower'}</h2>
                                            <p className="text-xs text-muted-foreground">
                                                Amount: {formatPhp(app.requested_amount ?? 0)} • Assigned: {rec?.assignee?.name ?? 'HR / CAD'}
                                            </p>
                                        </div>
                                        <Badge variant={summary.is_ready ? 'default' : 'secondary'} className="text-[10px]">
                                            {summary.is_ready ? (
                                                <><CheckCircle2 className="mr-1 h-3 w-3" />Issued</>
                                            ) : (
                                                <><AlertTriangle className="mr-1 h-3 w-3" />{formatStatusLabel(rec?.status ?? 'pending')}</>
                                            )}
                                        </Badge>
                                    </div>

                                    <div className="grid grid-cols-2 gap-2 rounded-lg bg-muted/40 p-2.5 text-xs">
                                        <div>
                                            <span className="text-muted-foreground">Provider: </span>
                                            <span className="font-medium">{rec?.provider_or_broker || 'Pioneer / Pending'}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Policy Ref: </span>
                                            <span className="font-mono font-medium">{rec?.policy_number || 'Pending'}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Effective: </span>
                                            <span className="font-medium">
                                                {rec?.effective_date ? String(rec.effective_date).slice(0, 10) : '—'}
                                            </span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Expiry: </span>
                                            <span className="font-medium">
                                                {rec?.expiry_date
                                                    ? new Date(rec.expiry_date).toLocaleDateString('en-PH', {
                                                          dateStyle: 'medium',
                                                          timeZone: 'Asia/Manila',
                                                      })
                                                    : '—'}
                                            </span>
                                        </div>
                                    </div>

                                    {summary.pending_actions.length > 0 && (
                                        <ul className="space-y-1 text-xs text-amber-700 dark:text-amber-300">
                                            {summary.pending_actions.map((p: string, idx: number) => (
                                                <li key={idx}>• {p}</li>
                                            ))}
                                        </ul>
                                    )}

                                    {(app.documents ?? []).length > 0 && (
                                        <div className="flex flex-wrap gap-1.5">
                                            {app.documents.slice(0, 3).map((d: any) => (
                                                <Button
                                                    key={d.id}
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="h-7 gap-1 text-[11px]"
                                                    onClick={() => {
                                                        setPreviewDocId(d.id);
                                                        setPreviewOpen(true);
                                                    }}
                                                >
                                                    <Eye className="h-3 w-3" />
                                                    {d.title}
                                                </Button>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3">
                                    <span className="text-[11px] text-muted-foreground">
                                        Updated {app.updated_at ? formatDateTimeManila(app.updated_at) : '—'}
                                    </span>
                                    <Button asChild size="sm">
                                        <Link href={`/opportunities/${app.id}?tab=Insurance`}>
                                            Open Opportunity
                                            <ExternalLink className="ml-1.5 h-3.5 w-3.5" />
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            <DocumentPreviewModal open={previewOpen} onOpenChange={setPreviewOpen} initialDocumentId={previewDocId} items={galleryItems} />
        </PageContainer>
    );
}
