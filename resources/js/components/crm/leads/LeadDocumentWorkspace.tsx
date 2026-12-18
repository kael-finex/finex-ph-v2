import { router } from '@inertiajs/react';
import {
    ChevronDown,
    ChevronRight,
    Download,
    Eye,
    FolderOpen,
    LayoutGrid,
    List,
    Search,
    Upload,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { DocumentRequirementCard, type RequirementCardModel } from '@/components/documents/DocumentRequirementCard';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/hooks/use-permissions';
import { formatStatusLabel } from '@/lib/format';

const VIEW_STORAGE_KEY = 'finex.checklist.view';

const PACK_GROUPS = [
    { key: 'endorsement', label: 'Endorsement Pack' },
    { key: 'completion', label: 'Completion Pack' },
    { key: 'industry_proposed', label: 'Industry-Specific Requirements' },
    { key: 'superseded', label: 'Superseded Items' },
] as const;

export function LeadDocumentWorkspace({
    lead,
    checklistItems,
    checklistSummary,
    canVerifyChecklist,
    onPreviewItem,
    onOpenGallery,
    approvalRequiredCatalogItemIds = [],
}: {
    lead: any;
    checklistItems: Array<any>;
    checklistSummary: any;
    canVerifyChecklist: boolean;
    onPreviewItem: (item: any) => void;
    onOpenGallery: () => void;
    approvalRequiredCatalogItemIds?: number[];
}) {
    const { can } = usePermissions();
    const canUpload = can('documents.upload') || can('crm.update');

    const [viewMode, setViewMode] = useState<'grid' | 'list'>(() => {
        if (typeof window === 'undefined') return 'grid';
        return window.localStorage.getItem(VIEW_STORAGE_KEY) === 'list' ? 'list' : 'grid';
    });
    const [search, setSearch] = useState('');
    const [packFilter, setPackFilter] = useState('all');
    const [statusFilter, setStatusFilter] = useState('all');
    const [uploadingId, setUploadingId] = useState<number | null>(null);
    const [uploadErrors, setUploadErrors] = useState<Record<number, string>>({});
    const [collapsed, setCollapsed] = useState<Record<string, boolean>>({
        superseded: true,
    });

    useEffect(() => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(VIEW_STORAGE_KEY, viewMode);
        }
    }, [viewMode]);

    const overall = checklistSummary?.overall ?? { collected: 0, verified: 0, total: 0, percent: 0 };
    const collectedPct = overall.total > 0 ? Math.round((overall.collected / overall.total) * 100) : 0;
    const verifiedPct = overall.total > 0 ? Math.round((overall.verified / overall.total) * 100) : 0;

    const filteredItems = useMemo(() => {
        const q = search.trim().toLowerCase();
        return checklistItems.filter((item) => {
            const isSuperseded = Boolean(item.superseded_at);
            const itemPack = isSuperseded ? 'superseded' : (item.pack_group || 'endorsement');
            if (packFilter !== 'all' && itemPack !== packFilter) return false;
            if (statusFilter === 'missing' && !['pending', 'missing'].includes(item.status)) return false;
            if (statusFilter === 'collected' && !['received', 'collected'].includes(item.status)) return false;
            if (statusFilter === 'verified' && item.status !== 'verified') return false;
            if (statusFilter === 'rejected' && !['rejected', 'resubmission_required'].includes(item.status)) return false;
            if (statusFilter === 'not_applicable' && item.status !== 'not_applicable') return false;
            if (statusFilter === 'required_for_approval' && !approvalRequiredCatalogItemIds.includes(item.requirement_catalog_item_id)) return false;
            if (!q) return true;
            const hay = `${item.requirement_code ?? ''} ${item.title ?? ''} ${item.category ?? ''}`.toLowerCase();
            return hay.includes(q);
        });
    }, [checklistItems, search, packFilter, statusFilter]);

    const grouped = useMemo(() => {
        const map: Record<string, Array<any>> = {
            endorsement: [],
            completion: [],
            industry_proposed: [],
            superseded: [],
        };
        for (const item of filteredItems) {
            const key = item.superseded_at ? 'superseded' : (item.pack_group || 'endorsement');
            if (!map[key]) map[key] = [];
            map[key].push(item);
        }
        return map;
    }, [filteredItems]);

    const toggleAll = (collapse: boolean) => {
        const next: Record<string, boolean> = {};
        for (const g of PACK_GROUPS) {
            next[g.key] = collapse;
        }
        setCollapsed(next);
    };

    const handleStatusChange = (item: any, nextStatus: string, remarks?: string) => {
        router.post(
            `/crm/leads/${lead.id}/checklist-items/${item.id}/status`,
            {
                status: nextStatus,
                remarks: remarks ?? item.remarks ?? '',
            },
            { preserveScroll: true },
        );
    };

    const handleSaveRemarks = (item: any, remarks: string) => {
        router.post(
            `/crm/leads/${lead.id}/checklist-items/${item.id}/status`,
            {
                status: item.status,
                remarks,
            },
            { preserveScroll: true },
        );
    };

    const handleUpload = (item: any, file: File) => {
        setUploadingId(item.id);
        setUploadErrors((prev) => {
            const copy = { ...prev };
            delete copy[item.id];
            return copy;
        });
        router.post(
            `/crm/leads/${lead.id}/checklist-items/${item.id}/upload`,
            {
                file,
                remarks: item.remarks ?? '',
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (errors) => {
                    const msg = Object.values(errors)[0];
                    setUploadErrors((prev) => ({
                        ...prev,
                        [item.id]: typeof msg === 'string' ? msg : 'Upload failed. Please retry.',
                    }));
                },
                onFinish: () => setUploadingId(null),
            },
        );
    };

    const toCardModel = (item: any): RequirementCardModel => {
        const latestVersion = item.document?.versions?.[0];
        return {
            id: item.id,
            code: item.requirement_code ?? '',
            title: item.title,
            status: item.status,
            isDraft: Boolean(item.is_draft),
            isOptional: item.requirement_level === 'optional' || item.requirement_level === 'if_applicable',
            isRequiredForApproval: approvalRequiredCatalogItemIds.includes(item.requirement_catalog_item_id),
            isSuperseded: Boolean(item.superseded_at),
            remarks: item.remarks,
            documentId: item.document?.id ?? item.document_id ?? null,
            referenceNo: item.document?.reference_no ?? null,
            originalFilename: latestVersion?.original_filename ?? item.document?.original_filename ?? null,
            mimeType: latestVersion?.mime_type ?? null,
            versionNo: item.document?.current_version_no ?? latestVersion?.version_no ?? null,
            attachmentCount: item.document?.versions?.length ?? (item.document ? 1 : 0),
            uploadedAt: latestVersion?.created_at ?? item.document?.updated_at ?? null,
            uploaderName: latestVersion?.uploader?.name ?? item.receiver?.name ?? null,
            scanStatus: latestVersion?.scan_status ?? null,
            downloadUrl: item.document ? `/crm/leads/${lead.id}/checklist-items/${item.id}/download` : null,
            fileExplorerUrl: item.document?.reference_no ? `/files?search=${encodeURIComponent(item.document.reference_no)}` : null,
            previewTestId: `preview-checklist-item-${item.id}`,
        };
    };

    const actionRequiredItems = useMemo(
        () => checklistItems.filter((item) => !item.superseded_at && ['rejected', 'resubmission_required'].includes(item.status)),
        [checklistItems],
    );

    return (
        <div data-testid="lead-requirements-workspace" className="space-y-4">
            {actionRequiredItems.length > 0 && (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 p-3.5 text-xs">
                    <div className="space-y-0.5">
                        <p className="font-semibold text-foreground">
                            Action Required: {actionRequiredItems.length} requirement(s) flagged as Rejected or Resubmission Required
                        </p>
                        <p className="text-muted-foreground">
                            Review the CAD remarks on each flagged card below and upload replacement documents before re-submitting.
                        </p>
                    </div>
                    <Button type="button" size="sm" variant="outline" className="h-7 text-xs" onClick={() => setStatusFilter('rejected')}>
                        Filter Flagged ({actionRequiredItems.length})
                    </Button>
                </div>
            )}
            {/* Dual Progress Cards */}
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-muted-foreground">Documents Collected</span>
                        <span className="text-xs font-semibold text-primary">{collectedPct}%</span>
                    </div>
                    <p className="mt-1 text-xl font-bold tabular-nums">
                        {overall.collected} <span className="text-sm font-normal text-muted-foreground">/ {overall.total}</span>
                    </p>
                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                        <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${collectedPct}%` }} />
                    </div>
                </div>
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-muted-foreground">Documents Verified</span>
                        <span className="text-xs font-semibold text-emerald-600 dark:text-emerald-400">{verifiedPct}%</span>
                    </div>
                    <p className="mt-1 text-xl font-bold tabular-nums">
                        {overall.verified} <span className="text-sm font-normal text-muted-foreground">/ {overall.total}</span>
                    </p>
                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                        <div className="h-full rounded-full bg-emerald-500 transition-all" style={{ width: `${verifiedPct}%` }} />
                    </div>
                </div>
            </div>

            {/* Sticky Filter, View Switcher & Gallery Toolbar */}
            <div className="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card/95 p-3 backdrop-blur-xs">
                <div className="flex min-w-[200px] flex-1 flex-wrap items-center gap-2">
                    <div className="relative min-w-[180px] flex-1">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search requirements..."
                            className="h-8 pl-8 text-xs"
                        />
                    </div>
                    <select
                        aria-label="Filter by pack"
                        value={packFilter}
                        onChange={(e) => setPackFilter(e.target.value)}
                        className="h-8 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="all">All Packs</option>
                        <option value="endorsement">Endorsement Pack</option>
                        <option value="completion">Completion Pack</option>
                        <option value="industry_proposed">Industry-Specific</option>
                        <option value="superseded">Superseded</option>
                    </select>
                    <select
                        aria-label="Filter by status"
                        value={statusFilter}
                        onChange={(e) => setStatusFilter(e.target.value)}
                        className="h-8 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="all">All Statuses</option>
                        <option value="missing">Missing</option>
                        <option value="collected">Collected</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected / Resubmission</option>
                        <option value="not_applicable">Not Applicable</option>
                        {approvalRequiredCatalogItemIds.length > 0 && (
                            <option value="required_for_approval">Required for Approval</option>
                        )}
                    </select>
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                    <Button type="button" size="sm" variant="ghost" className="h-8 text-xs" onClick={() => toggleAll(false)}>
                        Expand All
                    </Button>
                    <Button type="button" size="sm" variant="ghost" className="h-8 text-xs" onClick={() => toggleAll(true)}>
                        Collapse All
                    </Button>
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
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="h-8 gap-1.5 text-xs"
                        data-testid="open-lead-gallery-btn"
                        onClick={onOpenGallery}
                    >
                        <FolderOpen className="h-3.5 w-3.5" />
                        Open Gallery
                    </Button>
                </div>
            </div>

            {/* Collapsible Requirement Packs */}
            <div className="space-y-3">
                {PACK_GROUPS.map((group) => {
                    const items = grouped[group.key] ?? [];
                    if (group.key === 'superseded' && items.length === 0) return null;
                    if (packFilter !== 'all' && packFilter !== group.key) return null;

                    const isCollapsed = Boolean(collapsed[group.key]);
                    const collectedCount = items.filter((i) => ['collected', 'received', 'verified'].includes(i.status)).length;
                    const verifiedCount = items.filter((i) => i.status === 'verified').length;
                    const missingCount = items.filter((i) => ['missing', 'pending', 'rejected'].includes(i.status)).length;
                    const packPct = items.length > 0 ? Math.round((collectedCount / items.length) * 100) : 0;

                    return (
                        <div key={group.key} className="overflow-hidden rounded-xl border border-border bg-card">
                            <button
                                type="button"
                                onClick={() => setCollapsed((prev) => ({ ...prev, [group.key]: !prev[group.key] }))}
                                className="flex w-full flex-wrap items-center justify-between gap-2 bg-muted/40 px-4 py-3 text-left hover:bg-muted/60"
                            >
                                <span className="flex items-center gap-2 text-xs font-semibold tracking-wide uppercase">
                                    {isCollapsed ? <ChevronRight className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}
                                    {group.label}
                                </span>
                                <div className="flex flex-wrap items-center gap-2 text-[11px]">
                                    <Badge variant="secondary" className="text-[10px]">
                                        {items.length} total
                                    </Badge>
                                    <span className="text-muted-foreground">
                                        {collectedCount} collected • {verifiedCount} verified • {missingCount} missing
                                    </span>
                                    <div className="hidden h-1.5 w-20 overflow-hidden rounded-full bg-muted sm:block">
                                        <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${packPct}%` }} />
                                    </div>
                                </div>
                            </button>

                            {!isCollapsed && (
                                items.length === 0 ? (
                                    <p className="p-4 text-xs text-muted-foreground">No matching items in this pack.</p>
                                ) : viewMode === 'grid' ? (
                                    <div className="@container p-3 sm:p-4">
                                        <div className="grid grid-cols-1 gap-3 @[560px]:grid-cols-2 @[840px]:grid-cols-3">
                                            {items.map((item) => (
                                                <DocumentRequirementCard
                                                    key={item.id}
                                                    item={toCardModel(item)}
                                                    canUpload={canUpload}
                                                    canReview={canVerifyChecklist}
                                                    isUploading={uploadingId === item.id}
                                                    uploadError={uploadErrors[item.id] ?? null}
                                                    onUpload={(file) => handleUpload(item, file)}
                                                    onPreview={() => onPreviewItem(item)}
                                                    onSaveRemarks={canUpload || canVerifyChecklist ? (r) => handleSaveRemarks(item, r) : undefined}
                                                    onReviewStatus={(st, rem) => handleStatusChange(item, st, rem)}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                ) : (
                                    <div className="overflow-x-auto divide-y divide-border">
                                        {items.map((item) => {
                                            const hasDoc = Boolean(item.document_id || item.document);
                                            return (
                                                <div
                                                    key={item.id}
                                                    className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-xs hover:bg-muted/20"
                                                >
                                                    <div className="min-w-0 flex-1">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            {item.requirement_code && (
                                                                <span className="font-mono text-[11px] font-semibold text-primary">
                                                                    {item.requirement_code}
                                                                </span>
                                                            )}
                                                            <span className="font-medium text-foreground">{item.title}</span>
                                                            <Badge variant={item.status === 'verified' ? 'default' : 'secondary'} className="text-[10px]">
                                                                {formatStatusLabel(item.status)}
                                                            </Badge>
                                                        </div>
                                                    </div>
                                                    <div className="flex items-center gap-1.5">
                                                        {canUpload && !item.superseded_at && (
                                                            <label className="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-border bg-background px-2 text-[11px] font-medium hover:bg-muted">
                                                                <Upload className="h-3 w-3" />
                                                                <span>{uploadingId === item.id ? '...' : 'Upload'}</span>
                                                                <input
                                                                    type="file"
                                                                    className="sr-only"
                                                                    onChange={(e) => {
                                                                        const f = e.target.files?.[0];
                                                                        if (f) handleUpload(item, f);
                                                                    }}
                                                                />
                                                            </label>
                                                        )}
                                                        {hasDoc && (
                                                            <>
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    className="h-7 gap-1 px-2 text-[11px]"
                                                                    data-testid={`preview-checklist-item-${item.id}`}
                                                                    onClick={() => onPreviewItem(item)}
                                                                >
                                                                    <Eye className="h-3 w-3" />
                                                                    Preview
                                                                </Button>
                                                                <a
                                                                    href={`/crm/leads/${lead.id}/checklist-items/${item.id}/download`}
                                                                    className="inline-flex h-7 items-center gap-1 rounded-md border border-border bg-background px-2 text-[11px] font-medium hover:bg-muted"
                                                                >
                                                                    <Download className="h-3 w-3" />
                                                                    Download
                                                                </a>
                                                            </>
                                                        )}
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                )
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
