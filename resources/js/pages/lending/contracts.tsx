import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ExternalLink, Eye, FileText, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

export default function LendingContractsWorkspace({
    applications,
    history = [],
    filters,
}: {
    applications: { data: Array<any>; total: number };
    history: Array<any>;
    filters: { search: string; signing_status: string };
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [signingStatus, setSigningStatus] = useState(filters.signing_status ?? '');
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
                    requirementName: doc.document_type?.name ?? 'Contract Document',
                    status: doc.status,
                    currentVersionNo: doc.current_version_no ?? 1,
                    versions: doc.versions ?? [],
                });
            }
        }
        return items;
    }, [applications.data]);

    const applyFilter = (nextSearch: string, nextSigning: string) => {
        router.get('/lending/contracts', { search: nextSearch, signing_status: nextSigning }, { preserveState: true, preserveScroll: true });
    };

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Contracts Workspace | FINEX.PH" />

            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div>
                    <h1 className="text-lg font-bold tracking-tight sm:text-xl">Contracts Workspace</h1>
                    <p className="text-xs text-muted-foreground">
                        Opportunities in Processing Contract ({applications.total} active) — preparation, client confirmation &amp; signature evidence
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-56">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilter(search, signingStatus)}
                            placeholder="Search application or client..."
                            className="h-9 pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Signing status"
                        value={signingStatus}
                        onChange={(e) => {
                            setSigningStatus(e.target.value);
                            applyFilter(search, e.target.value);
                        }}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Signing Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="for_signing">For Signing</option>
                        <option value="signed">Signed</option>
                    </select>
                    <Button type="button" size="sm" variant="outline" onClick={() => applyFilter(search, signingStatus)}>
                        Apply
                    </Button>
                </div>
            </div>

            {applications.data.length === 0 ? (
                <div className="rounded-xl border border-dashed border-border bg-card p-8 text-center">
                    <FileText className="mx-auto mb-2 h-6 w-6 text-muted-foreground" />
                    <p className="text-sm font-medium">No opportunities currently in Processing Contract.</p>
                    <p className="mt-1 text-xs text-muted-foreground">Approved opportunities moved to Contracted will appear here automatically.</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {applications.data.map((app) => {
                        const readiness = app.contract_readiness ?? { prerequisites: [], is_ready: false };
                        const doc = app.documentation;
                        return (
                            <div key={app.id} className="flex flex-col justify-between rounded-xl border border-border bg-card p-4">
                                <div className="space-y-3">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p className="font-mono text-xs font-semibold text-primary">{app.application_no}</p>
                                            <h2 className="text-sm font-bold text-foreground">{app.primary_client?.display_name ?? 'Borrower'}</h2>
                                            <p className="text-xs text-muted-foreground">
                                                Amount: {formatPhp(app.requested_amount ?? 0)} • CAD: {app.assigned_cad?.name ?? 'Unassigned'}
                                            </p>
                                        </div>
                                        <Badge variant={readiness.is_ready ? 'default' : 'secondary'} className="text-[10px]">
                                            {readiness.is_ready ? (
                                                <><CheckCircle2 className="mr-1 h-3 w-3" />Contract Ready</>
                                            ) : (
                                                <><AlertTriangle className="mr-1 h-3 w-3" />Pending Prerequisites</>
                                            )}
                                        </Badge>
                                    </div>

                                    <div className="grid grid-cols-2 gap-2 rounded-lg bg-muted/40 p-2.5 text-xs">
                                        <div>
                                            <span className="text-muted-foreground">Client Confirmation: </span>
                                            <span className="font-medium">{formatStatusLabel(doc?.client_approval_status ?? 'pending')}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Signing Status: </span>
                                            <span className="font-medium">{formatStatusLabel(doc?.signing_status ?? 'pending')}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Contract Doc: </span>
                                            <span className="font-medium">{readiness.has_contract_doc ? 'Available' : 'Missing'}</span>
                                        </div>
                                        <div>
                                            <span className="text-muted-foreground">Signature Evidence: </span>
                                            <span className="font-medium">{readiness.has_signature_evidence ? 'Verified' : 'Missing'}</span>
                                        </div>
                                    </div>

                                    {readiness.prerequisites.length > 0 && (
                                        <ul className="space-y-1 text-xs text-amber-700 dark:text-amber-300">
                                            {readiness.prerequisites.map((p: string, idx: number) => (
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
                                        <Link href={`/opportunities/${app.id}?tab=Loan+Documentation`}>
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
                    <h3 className="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">Recent Contract Activity</h3>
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
