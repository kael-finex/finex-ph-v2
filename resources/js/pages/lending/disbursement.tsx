import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ExternalLink, Eye, Landmark, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

export default function LendingDisbursementWorkspace({
    applications,
    history = [],
    filters,
    canPrepare = false,
    canApprove = false,
    canRelease = false,
}: {
    applications: { data: Array<any>; total: number };
    history: Array<any>;
    filters: { search: string; outcome: string };
    canPrepare?: boolean;
    canApprove?: boolean;
    canRelease?: boolean;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [outcome, setOutcome] = useState(filters.outcome ?? 'pending');
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);
    const [releaseReferences, setReleaseReferences] = useState<Record<number, string>>({});

    const galleryItems = useMemo<GalleryDocumentItem[]>(() => {
        const items: GalleryDocumentItem[] = [];
        for (const app of applications.data) {
            for (const doc of app.documents ?? []) {
                items.push({
                    documentId: doc.id,
                    referenceNo: doc.reference_no ?? `DOC-${doc.id}`,
                    title: `${app.application_no} — ${doc.title}`,
                    requirementName: doc.document_type?.name ?? 'Disbursement Document',
                    status: doc.status,
                    currentVersionNo: doc.current_version_no ?? 1,
                    versions: doc.versions ?? [],
                });
            }
        }
        return items;
    }, [applications.data]);

    const applyFilter = (nextSearch: string, nextOutcome: string) => {
        router.get('/lending/disbursement', { search: nextSearch, outcome: nextOutcome }, { preserveState: true, preserveScroll: true });
    };

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Disbursement Workspace | FINEX.PH" />

            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div>
                    <h1 className="text-lg font-bold tracking-tight sm:text-xl">Disbursement Workspace</h1>
                    <p className="text-xs text-muted-foreground">
                        Pre-disbursement readiness gates, signature &amp; insurance verification, and Accounting handoff ({applications.total} records)
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-56">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilter(search, outcome)}
                            placeholder="Search application or client..."
                            className="h-9 pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Disbursement queue"
                        value={outcome}
                        onChange={(e) => {
                            setOutcome(e.target.value);
                            applyFilter(search, e.target.value);
                        }}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="pending">For Disbursement</option>
                        <option value="disbursed">Disbursed History</option>
                    </select>
                    <Button type="button" size="sm" variant="outline" onClick={() => applyFilter(search, outcome)}>
                        Apply
                    </Button>
                </div>
            </div>

            {applications.data.length === 0 ? (
                <div className="rounded-xl border border-dashed border-border bg-card p-8 text-center">
                    <Landmark className="mx-auto mb-2 h-6 w-6 text-muted-foreground" />
                    <p className="text-sm font-medium">No opportunities in this disbursement queue.</p>
                    <p className="mt-1 text-xs text-muted-foreground">Opportunities completing Contract and Insurance stages appear here.</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {applications.data.map((app) => {
                        const r = app.disbursement_readiness ?? { missing_prerequisites: [], is_ready: false };
                        return (
                            <div key={app.id} className="flex flex-col justify-between rounded-xl border border-border bg-card p-4">
                                <div className="space-y-3">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p className="font-mono text-xs font-semibold text-primary">{app.application_no}</p>
                                            <h2 className="text-sm font-bold text-foreground">{app.primary_client?.display_name ?? 'Borrower'}</h2>
                                            <p className="text-xs text-muted-foreground">
                                                Requested: {formatPhp(app.requested_amount ?? 0)} • Approved: {formatPhp(r.approved_amount ?? 0)}
                                            </p>
                                        </div>
                                        <Badge variant={r.is_ready ? 'default' : 'secondary'} className="text-[10px]">
                                            {r.is_ready ? (
                                                <><CheckCircle2 className="mr-1 h-3 w-3" />Ready for Release</>
                                            ) : (
                                                <><AlertTriangle className="mr-1 h-3 w-3" />Blocked</>
                                            )}
                                        </Badge>
                                    </div>

                                    <div className="grid grid-cols-2 gap-2 rounded-lg bg-muted/40 p-2.5 text-xs">
                                        <div>
                                            <span className="text-muted-foreground">Credit Approval: </span>
                                            <span className="font-medium">{r.approval_ready ? 'Approved' : 'Missing'}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Contract &amp; Sig: </span>
                                            <span className="font-medium">{r.contract_ready && r.signature_evidence ? 'Verified' : 'Incomplete'}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Insurance: </span>
                                            <span className="font-medium">{r.insurance_ready ? 'Issued' : 'Pending'}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Accounting Handoff: </span>
                                            <span className="font-medium">{formatStatusLabel(r.latest_disbursement?.status ?? 'not_initiated')}</span>
                                        </div>
                                    </div>

                                    {r.missing_prerequisites.length > 0 && (
                                        <ul className="space-y-1 text-xs text-amber-700 dark:text-amber-300">
                                            {r.missing_prerequisites.map((m: string, idx: number) => (
                                                <li key={idx}>• {m}</li>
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

                                    {canPrepare && !r.latest_disbursement && r.latest_calculation && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => router.post(`/lending/applications/${app.id}/disbursements/prepare`, {
                                                loan_calculation_id: r.latest_calculation.id,
                                                idempotency_key: `disbursement-${app.id}-${r.latest_calculation.id}`,
                                            })}
                                        >
                                            Prepare Disbursement Request
                                        </Button>
                                    )}
                                    {r.latest_disbursement?.status === 'pending_approval' && canApprove && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => router.post(`/lending/disbursements/${r.latest_disbursement.id}/approve`)}
                                        >
                                            Approve Release Request
                                        </Button>
                                    )}
                                    {r.latest_disbursement?.status === 'approved' && canRelease && r.latest_calculation && (
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Input
                                                value={releaseReferences[app.id] ?? ''}
                                                onChange={(e) => setReleaseReferences((current) => ({ ...current, [app.id]: e.target.value }))}
                                                placeholder="Cheque / transfer reference"
                                                className="h-8 w-56 text-xs"
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                disabled={!releaseReferences[app.id]?.trim()}
                                                onClick={() => router.post(`/lending/disbursements/${r.latest_disbursement.id}/release`, {
                                                    loan_calculation_id: r.latest_calculation.id,
                                                    payment_reference: releaseReferences[app.id].trim(),
                                                })}
                                            >
                                                Release &amp; Book Loan
                                            </Button>
                                        </div>
                                    )}
                                </div>

                                <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3">
                                    <span className="text-[11px] text-muted-foreground">
                                        Updated {app.updated_at ? formatDateTimeManila(app.updated_at) : '—'}
                                    </span>
                                    <Button asChild size="sm">
                                        <Link href={`/opportunities/${app.id}?tab=Disbursement`}>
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

            {history.length > 0 && (
                <div className="rounded-xl border border-border bg-card p-4">
                    <h3 className="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">Recent Disbursement Activity</h3>
                    <div className="divide-y divide-border text-xs">
                        {history.slice(0, 8).map((h, i) => (
                            <div key={h.id ?? i} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span className="font-medium">{formatStatusLabel(h.action)} — {h.actor?.name ?? 'System'}</span>
                                <span className="text-muted-foreground">{h.created_at ? formatDateTimeManila(h.created_at) : ''}</span>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            <DocumentPreviewModal open={previewOpen} onOpenChange={setPreviewOpen} initialDocumentId={previewDocId} items={galleryItems} />
        </PageContainer>
    );
}
