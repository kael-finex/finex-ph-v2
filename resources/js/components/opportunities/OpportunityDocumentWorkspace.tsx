import { Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeftRight,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Download,
    Eye,
    FileText,
    FolderOpen,
    LayoutGrid,
    List,
    Search,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { DocumentRequirementCard, type RequirementCardModel } from '@/components/documents/DocumentRequirementCard';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/hooks/use-permissions';
import { formatStatusLabel } from '@/lib/format';

const VIEW_STORAGE_KEY = 'finex.checklist.view';

const PACK_GROUPS = [
    { key: 'endorsement', label: 'Endorsement Pack' },
    { key: 'completion', label: 'Completion Pack' },
    { key: 'industry_proposed', label: 'Industry-Specific Requirements (Draft)' },
] as const;

export function OpportunityDocumentWorkspace({
    opportunityId,
    opportunityStatus,
    linkedLead = null,
    checklist,
    checklistGroupSummary,
    galleryItems,
    onOpenPreview,
    canSelectApprovalRequirements = false,
    canReturnToLeads = false,
    returnSummary = null,
}: {
    opportunityId: number;
    opportunityStatus?: string;
    linkedLead?: { id: number; lead_code: string; stage: string } | null;
    checklist: Array<any>;
    checklistGroupSummary: Record<string, any>;
    galleryItems: GalleryDocumentItem[];
    onOpenPreview: (documentId: number | null) => void;
    canSelectApprovalRequirements?: boolean;
    canReturnToLeads?: boolean;
    returnSummary?: { count: number; reason?: string | null; invalid_requirements?: string[]; returned_at?: string | null } | null;
}) {
    const { can } = usePermissions();
    const canReview = can('documents.review') || can('loan-applications.update') || canSelectApprovalRequirements;

    const [returnOpen, setReturnOpen] = useState(false);
    const [returnReason, setReturnReason] = useState('');
    const [returnSubmitting, setReturnSubmitting] = useState(false);

    const [viewMode, setViewMode] = useState<'grid' | 'list'>(() => {
        if (typeof window === 'undefined') return 'grid';
        return window.localStorage.getItem(VIEW_STORAGE_KEY) === 'list' ? 'list' : 'grid';
    });
    const [search, setSearch] = useState('');
    const [packFilter, setPackFilter] = useState<string>('all');
    const [statusFilter, setStatusFilter] = useState<string>('all');
    const [expandedGroups, setExpandedGroups] = useState<Record<string, boolean>>({
        endorsement: true,
        completion: true,
        industry_proposed: true,
    });

    useEffect(() => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(VIEW_STORAGE_KEY, viewMode);
        }
    }, [viewMode]);

    const overall = checklistGroupSummary?.overall ?? { collected: 0, verified: 0, total: 0, percent: 0, verified_percent: 0 };

    const filteredChecklist = useMemo(() => {
        const q = search.trim().toLowerCase();
        return (checklist ?? []).filter((c) => {
            const pack = c.catalog_item?.pack_group ?? c.pack_group ?? 'completion';
            if (packFilter !== 'all' && pack !== packFilter) return false;
            if (statusFilter === 'missing' && !['pending', 'missing'].includes(c.status)) return false;
            if (statusFilter === 'for_review' && !['submitted', 'received'].includes(c.status)) return false;
            if (statusFilter === 'verified' && c.status !== 'verified') return false;
            if (statusFilter === 'rejected' && !['rejected', 'resubmission_required'].includes(c.status)) return false;
            if (statusFilter === 'required_for_approval' && !c.is_required_for_approval) return false;
            if (q) {
                const code = String(c.catalog_item?.item_code ?? c.item_code ?? '').toLowerCase();
                const title = String(c.catalog_item?.title ?? c.title ?? '').toLowerCase();
                if (!code.includes(q) && !title.includes(q)) return false;
            }
            return true;
        });
    }, [checklist, search, packFilter, statusFilter]);

    const toggleAll = (open: boolean) => {
        setExpandedGroups({ endorsement: open, completion: open, industry_proposed: open });
    };

    const handleReviewDecision = (c: any, status: string, remarks?: string) => {
        const decision = status === 'verified' ? 'verified' : status === 'rejected' ? 'rejected' : status === 'resubmission_required' ? 'resubmission_required' : status;
        router.post(
            `/opportunities/${opportunityId}/checklist-items/${c.id}/review`,
            { status: decision, remarks: remarks ?? c.notes ?? c.remarks ?? '' },
            { preserveScroll: true },
        );
    };

    const approvalRequiredItems = useMemo(
        () => (checklist ?? []).filter((c) => Boolean(c.is_required_for_approval)),
        [checklist],
    );
    const incompleteApprovalItems = useMemo(
        () => approvalRequiredItems.filter((c) => !['submitted', 'verified'].includes(c.status)),
        [approvalRequiredItems],
    );

    const handleToggleApprovalRequired = (c: any, required: boolean) => {
        router.post(
            `/opportunities/${opportunityId}/checklist-requirements`,
            { item_id: c.id, is_required_for_approval: required },
            { preserveScroll: true },
        );
    };

    const openReturnDialog = () => {
        if (incompleteApprovalItems.length > 0 && !returnReason.trim()) {
            const names = incompleteApprovalItems
                .slice(0, 5)
                .map((c) => `${c.catalog_item?.item_code ?? ''} ${c.catalog_item?.title ?? c.title ?? 'Requirement'}`.trim())
                .join(', ');
            setReturnReason(`Incomplete CAD-required files for Approval: ${names}`);
        }
        setReturnOpen(true);
    };

    const submitReturnToLeads = () => {
        if (returnReason.trim().length < 5) return;
        setReturnSubmitting(true);
        router.post(
            `/opportunities/${opportunityId}/return-to-leads`,
            { reason: returnReason.trim() },
            {
                preserveScroll: true,
                onFinish: () => setReturnSubmitting(false),
                onSuccess: () => {
                    setReturnOpen(false);
                    setReturnReason('');
                },
            },
        );
    };

    const toCardModel = (c: any): RequirementCardModel => {
        const latestFile = c.document?.versions?.[0];
        const isDraft = c.catalog_item?.cad_review_status === 'provisional_draft';
        return {
            id: c.id,
            code: c.catalog_item?.item_code ?? c.item_code ?? '',
            title: c.catalog_item?.title ?? c.title ?? 'Requirement',
            status: c.status,
            isDraft,
            isOptional: c.catalog_item?.requirement_level === 'optional' || c.catalog_item?.requirement_level === 'if_applicable',
            isRequiredForApproval: Boolean(c.is_required_for_approval),
            remarks: c.notes ?? c.remarks ?? null,
            documentId: c.document?.id ?? null,
            referenceNo: c.document?.reference_no ?? null,
            originalFilename: latestFile?.original_filename ?? c.document?.reference_no ?? null,
            mimeType: latestFile?.mime_type ?? null,
            versionNo: c.document?.current_version_no ?? latestFile?.version_no ?? null,
            attachmentCount: c.document?.versions?.length ?? (c.document ? 1 : 0),
            uploadedAt: latestFile?.created_at ?? c.document?.updated_at ?? null,
            uploaderName: latestFile?.uploader?.name ?? null,
            scanStatus: latestFile?.scan_status ?? null,
            downloadUrl: c.document ? `/workflows/documents/${c.document.id}/download` : null,
            fileExplorerUrl: c.document?.reference_no ? `/files?search=${encodeURIComponent(c.document.reference_no)}` : '/files',
            previewTestId: c.document ? `preview-opp-checklist-${c.id}` : undefined,
        };
    };

    return (
        <div className="space-y-4" data-testid="opportunity-requirements-tab">
            {/* Top Summary Header */}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 className="text-base font-semibold">Requirements &amp; Documents</h2>
                    <p className="text-xs text-muted-foreground">Canonical document checklist, verification status &amp; gallery preview</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {galleryItems.length > 0 && (
                        <Button type="button" size="sm" data-testid="open-opp-gallery-btn" onClick={() => onOpenPreview(galleryItems[0]?.documentId ?? null)} className="gap-1.5">
                            <Eye className="h-3.5 w-3.5" /> Open Gallery ({galleryItems.length})
                        </Button>
                    )}
                    <Link href="/files">
                        <Button type="button" size="sm" variant="outline" className="gap-1.5">
                            <FolderOpen className="h-3.5 w-3.5" /> File Explorer
                        </Button>
                    </Link>
                </div>
            </div>

            {/* Dual Progress Cards (Collected vs Verified) */}
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="rounded-xl border border-border bg-card p-4">
                    <p className="text-xs text-muted-foreground">Collected</p>
                    <p className="mt-1 text-2xl font-bold tabular-nums">{overall.collected} / {overall.total}</p>
                    <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-muted">
                        <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${overall.percent}%` }} />
                    </div>
                </div>
                <div className="rounded-xl border border-border bg-card p-4">
                    <p className="text-xs text-muted-foreground">Verified</p>
                    <p className="mt-1 text-2xl font-bold tabular-nums">{overall.verified} / {overall.total}</p>
                    <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-muted">
                        <div className="h-full rounded-full bg-emerald-500 transition-all" style={{ width: `${overall.verified_percent}%` }} />
                    </div>
                </div>
            </div>

            {/* CAD Approval File Gate & Return to Leads Banner */}
            {(canSelectApprovalRequirements || canReturnToLeads || approvalRequiredItems.length > 0 || opportunityStatus === 'returned_to_cro') && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs">
                    <div className="flex min-w-0 items-start gap-2.5">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <div className="space-y-0.5">
                            <p className="font-semibold text-foreground">
                                {opportunityStatus === 'returned_to_cro'
                                    ? 'Returned to Leads (Collect Requirements)'
                                    : 'CAD Approval File Requirements'}
                            </p>
                            <p className="text-muted-foreground">
                                {approvalRequiredItems.length > 0
                                    ? `${approvalRequiredItems.length - incompleteApprovalItems.length} / ${approvalRequiredItems.length} CAD-selected required file(s) collected or verified for Approval.`
                                    : 'Select files below with "Require" to enforce them before moving this Opportunity to For Approval.'}
                            </p>
                            {returnSummary && returnSummary.count > 0 && (
                                <div className="mt-2 space-y-1 text-[11px]">
                                    <p><span className="font-medium">Return count:</span> {returnSummary.count}</p>
                                    {returnSummary.reason && <p><span className="font-medium">Latest reason:</span> {returnSummary.reason}</p>}
                                    {(returnSummary.invalid_requirements ?? []).length > 0 && (
                                        <p><span className="font-medium">Invalid or incomplete files:</span> {returnSummary.invalid_requirements?.join(', ')}</p>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                    {canReturnToLeads && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="gap-1.5 border-amber-500/50 bg-background text-xs hover:bg-amber-500/10"
                            data-testid="return-to-leads-btn"
                            onClick={openReturnDialog}
                        >
                            <ArrowLeftRight className="h-3.5 w-3.5" />
                            Return to Leads (Collect Requirements)
                        </Button>
                    )}
                </div>
            )}

            {/* Sticky Search, Filter & View Switcher Toolbar */}
            <div className="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card/95 p-3 backdrop-blur-xs">
                <div className="flex min-w-[200px] flex-1 flex-wrap items-center gap-2">
                    <div className="relative min-w-[180px] flex-1 sm:max-w-xs">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search requirements..."
                            className="h-8 pl-8 text-xs"
                        />
                    </div>
                    <select value={packFilter} onChange={(e) => setPackFilter(e.target.value)} className="h-8 rounded-md border border-input bg-background px-2 text-xs">
                        <option value="all">All Packs</option>
                        <option value="endorsement">Endorsement Pack</option>
                        <option value="completion">Completion Pack</option>
                        <option value="industry_proposed">Industry-Specific</option>
                    </select>
                    <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="h-8 rounded-md border border-input bg-background px-2 text-xs">
                        <option value="all">All Statuses</option>
                        <option value="missing">Missing</option>
                        <option value="for_review">For Review</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected / Resubmission</option>
                        <option value="required_for_approval">Required for Approval</option>
                    </select>
                </div>
                <div className="flex items-center gap-1.5">
                    <Button type="button" size="sm" variant="ghost" className="h-7 text-xs" onClick={() => toggleAll(true)}>Expand All</Button>
                    <Button type="button" size="sm" variant="ghost" className="h-7 text-xs" onClick={() => toggleAll(false)}>Collapse All</Button>
                    <div className="flex items-center rounded-lg border border-border p-0.5">
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'grid' ? 'secondary' : 'ghost'}
                            className="h-6 px-2"
                            aria-label="Grid view"
                            onClick={() => setViewMode('grid')}
                        >
                            <LayoutGrid className="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'list' ? 'secondary' : 'ghost'}
                            className="h-6 px-2"
                            aria-label="List view"
                            onClick={() => setViewMode('list')}
                        >
                            <List className="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </div>
            </div>

            {/* Collapsible Checklist Groups */}
            <div className="space-y-3">
                {PACK_GROUPS.map((group) => {
                    const items = filteredChecklist.filter((c) => (c.catalog_item?.pack_group ?? c.pack_group ?? 'completion') === group.key);
                    if (packFilter !== 'all' && packFilter !== group.key) return null;

                    const summary = checklistGroupSummary?.[group.key] ?? { collected: 0, total: items.length };
                    const isOpen = expandedGroups[group.key] ?? true;
                    const verifiedCount = items.filter((i) => i.status === 'verified').length;
                    const missingCount = items.filter((i) => ['pending', 'missing', 'rejected'].includes(i.status)).length;
                    const packPct = summary.total > 0 ? Math.round((summary.collected / summary.total) * 100) : 0;

                    return (
                        <div key={group.key} className="overflow-hidden rounded-xl border border-border bg-card">
                            <button
                                type="button"
                                onClick={() => setExpandedGroups((p) => ({ ...p, [group.key]: !isOpen }))}
                                className="flex w-full flex-wrap items-center justify-between gap-2 bg-muted/40 px-4 py-3 text-left text-sm font-semibold hover:bg-muted/60"
                            >
                                <span className="flex items-center gap-2 text-xs tracking-wide uppercase">
                                    {isOpen ? <ChevronDown className="h-4 w-4 text-muted-foreground" /> : <ChevronRight className="h-4 w-4 text-muted-foreground" />}
                                    <span>{group.label}</span>
                                </span>
                                <div className="flex flex-wrap items-center gap-2 text-[11px] font-normal">
                                    <Badge variant="secondary" className="text-[10px]">
                                        {items.length} total
                                    </Badge>
                                    <span className="text-muted-foreground">
                                        {summary.collected} collected • {verifiedCount} verified • {missingCount} missing
                                    </span>
                                    <div className="hidden h-1.5 w-20 overflow-hidden rounded-full bg-muted sm:block">
                                        <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${packPct}%` }} />
                                    </div>
                                </div>
                            </button>

                            {isOpen && (
                                items.length === 0 ? (
                                    <p className="px-4 py-3 text-xs text-muted-foreground">No matching requirements in this pack.</p>
                                ) : viewMode === 'grid' ? (
                                    <div className="@container border-t border-border p-3 sm:p-4">
                                        <div className="grid grid-cols-1 gap-3 @[560px]:grid-cols-2 @[840px]:grid-cols-3">
                                            {items.map((c) => (
                                                <DocumentRequirementCard
                                                    key={c.id}
                                                    item={toCardModel(c)}
                                                    canUpload={false}
                                                    canReview={canReview}
                                                    canToggleApprovalRequired={canSelectApprovalRequirements}
                                                    onToggleApprovalRequired={(req) => handleToggleApprovalRequired(c, req)}
                                                    onPreview={() => c.document && onOpenPreview(c.document.id)}
                                                    onSaveRemarks={canReview ? (r) => handleReviewDecision(c, c.status, r) : undefined}
                                                    onReviewStatus={(st, rem) => handleReviewDecision(c, st, rem)}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                ) : (
                                    <div className="divide-y divide-border border-t border-border">
                                        {items.map((c) => (
                                            <div key={c.id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-xs hover:bg-muted/20">
                                                <div className="flex min-w-0 flex-1 items-start gap-2.5">
                                                    <FileText className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                                                    <div className="min-w-0">
                                                        <p className="truncate font-medium text-foreground">
                                                            <span className="mr-1.5 font-mono text-[11px] text-primary">
                                                                {c.catalog_item?.item_code ?? c.item_code}
                                                            </span>
                                                            {c.catalog_item?.title ?? c.title}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    {c.is_required_for_approval && (
                                                        <Badge variant="outline" className="border-amber-500/40 bg-amber-500/15 text-[10px] text-amber-700 dark:text-amber-300">
                                                            Required for Approval
                                                        </Badge>
                                                    )}
                                                    <Badge variant={c.status === 'verified' ? 'default' : 'secondary'} className="text-[10px]">
                                                        {formatStatusLabel(c.status)}
                                                    </Badge>
                                                    {canSelectApprovalRequirements && (
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant={c.is_required_for_approval ? 'secondary' : 'outline'}
                                                            className="h-7 gap-1 px-2 text-[11px]"
                                                            onClick={() => handleToggleApprovalRequired(c, !c.is_required_for_approval)}
                                                        >
                                                            <CheckCircle2 className="h-3 w-3" />
                                                            {c.is_required_for_approval ? 'Approval Req' : 'Require'}
                                                        </Button>
                                                    )}
                                                    {c.document && (
                                                        <>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 gap-1 px-2 text-[11px]"
                                                                onClick={() => onOpenPreview(c.document.id)}
                                                            >
                                                                <Eye className="h-3 w-3" />
                                                                Preview
                                                            </Button>
                                                            <a
                                                                href={`/workflows/documents/${c.document.id}/download`}
                                                                className="inline-flex h-7 items-center gap-1 rounded-md border border-border bg-background px-2 text-[11px] font-medium hover:bg-muted"
                                                            >
                                                                <Download className="h-3 w-3" />
                                                                Download
                                                            </a>
                                                        </>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )
                            )}
                        </div>
                    );
                })}
            </div>

            <Dialog open={returnOpen} onOpenChange={setReturnOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Return Opportunity to Leads</DialogTitle>
                        <DialogDescription>
                            This returns the linked Lead back to Collect Requirements so the CRO can upload missing files before Approval.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-2 py-2">
                        <Label htmlFor="return-leads-reason" className="text-xs font-medium">
                            Reason / Missing Requirements
                        </Label>
                        <textarea
                            id="return-leads-reason"
                            rows={4}
                            value={returnReason}
                            onChange={(e) => setReturnReason(e.target.value)}
                            placeholder="Specify the incomplete or missing documents required from the client..."
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-xs focus:ring-2 focus:ring-primary/30 focus:outline-none"
                        />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" size="sm" onClick={() => setReturnOpen(false)}>
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            disabled={returnSubmitting || returnReason.trim().length < 5}
                            onClick={submitReturnToLeads}
                        >
                            {returnSubmitting ? 'Returning...' : 'Confirm Return to Leads'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
