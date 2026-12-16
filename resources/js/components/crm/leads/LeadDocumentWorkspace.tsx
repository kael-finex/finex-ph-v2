import { router } from '@inertiajs/react';
import {
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Download,
    Eye,
    FolderOpen,
    Search,
    Upload,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatStatusLabel } from '@/lib/format';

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
}: {
    lead: any;
    checklistItems: Array<any>;
    checklistSummary: any;
    canVerifyChecklist: boolean;
    onPreviewItem: (item: any) => void;
    onOpenGallery: () => void;
}) {
    const [search, setSearch] = useState('');
    const [packFilter, setPackFilter] = useState('all');
    const [statusFilter, setStatusFilter] = useState('all');
    const [remarksById, setRemarksById] = useState<Record<number, string>>({});
    const [uploadingId, setUploadingId] = useState<number | null>(null);
    const [collapsed, setCollapsed] = useState<Record<string, boolean>>({
        superseded: true,
    });

    const overall = checklistSummary?.overall ?? { collected: 0, verified: 0, total: 0, percent: 0 };
    const collectedPct = overall.total > 0 ? Math.round((overall.collected / overall.total) * 100) : 0;
    const verifiedPct = overall.total > 0 ? Math.round((overall.verified / overall.total) * 100) : 0;

    const filteredItems = useMemo(() => {
        const q = search.trim().toLowerCase();
        return checklistItems.filter((item) => {
            const isSuperseded = Boolean(item.superseded_at);
            const itemPack = isSuperseded ? 'superseded' : (item.pack_group || 'endorsement');
            if (packFilter !== 'all' && itemPack !== packFilter) return false;
            if (statusFilter !== 'all' && item.status !== statusFilter) return false;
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

    const handleStatusChange = (item: any, nextStatus: string) => {
        router.post(
            `/crm/leads/${lead.id}/checklist-items/${item.id}/status`,
            {
                status: nextStatus,
                remarks: remarksById[item.id] ?? item.remarks ?? '',
            },
            { preserveScroll: true },
        );
    };

    const handleUpload = (item: any, file: File | undefined) => {
        if (!file) return;
        setUploadingId(item.id);
        router.post(
            `/crm/leads/${lead.id}/checklist-items/${item.id}/upload`,
            {
                file,
                remarks: remarksById[item.id] ?? item.remarks ?? '',
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setUploadingId(null),
            },
        );
    };

    return (
        <div data-testid="lead-requirements-workspace" className="space-y-4">
            {/* Dual Progress Cards */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-muted-foreground">Documents Collected</span>
                        <span className="text-xs font-semibold text-primary">{collectedPct}%</span>
                    </div>
                    <p className="mt-1 text-xl font-bold">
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
                    <p className="mt-1 text-xl font-bold">
                        {overall.verified} <span className="text-sm font-normal text-muted-foreground">/ {overall.total}</span>
                    </p>
                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                        <div className="h-full rounded-full bg-emerald-500 transition-all" style={{ width: `${verifiedPct}%` }} />
                    </div>
                </div>
            </div>

            {/* Filter & Gallery Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card p-3">
                <div className="flex min-w-[220px] flex-1 items-center gap-2">
                    <div className="relative flex-1">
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
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                    <Button type="button" size="sm" variant="ghost" className="h-8 text-xs" onClick={() => toggleAll(false)}>
                        Expand All
                    </Button>
                    <Button type="button" size="sm" variant="ghost" className="h-8 text-xs" onClick={() => toggleAll(true)}>
                        Collapse All
                    </Button>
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

                    return (
                        <div key={group.key} className="overflow-hidden rounded-xl border border-border bg-card">
                            <button
                                type="button"
                                onClick={() => setCollapsed((prev) => ({ ...prev, [group.key]: !prev[group.key] }))}
                                className="flex w-full items-center justify-between bg-muted/40 px-4 py-2.5 text-left"
                            >
                                <span className="flex items-center gap-2 text-xs font-semibold tracking-wide uppercase">
                                    {isCollapsed ? <ChevronRight className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}
                                    {group.label}
                                </span>
                                <Badge variant="secondary" className="text-[11px]">
                                    {items.length} items
                                </Badge>
                            </button>

                            {!isCollapsed && (
                                <div className="divide-y divide-border">
                                    {items.length === 0 ? (
                                        <p className="p-4 text-xs text-muted-foreground">No matching items in this pack.</p>
                                    ) : (
                                        items.map((item) => {
                                            const hasDoc = Boolean(item.document_id || item.document);
                                            const statusVariant =
                                                item.status === 'verified'
                                                    ? 'default'
                                                    : item.status === 'rejected'
                                                      ? 'destructive'
                                                      : 'secondary';

                                            return (
                                                <div
                                                    key={item.id}
                                                    className="flex flex-col gap-2.5 p-3 sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div className="min-w-0 flex-1 space-y-1">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            {item.requirement_code && (
                                                                <span className="font-mono text-[11px] font-semibold text-primary">
                                                                    {item.requirement_code}
                                                                </span>
                                                            )}
                                                            <span className="text-sm font-medium text-foreground">{item.title}</span>
                                                            <Badge variant={statusVariant} className="text-[10px]">
                                                                {item.status === 'verified' && <CheckCircle2 className="mr-1 h-3 w-3" />}
                                                                {formatStatusLabel(item.status)}
                                                            </Badge>
                                                            {item.is_draft && (
                                                                <Badge variant="outline" className="text-[10px]">
                                                                    Draft
                                                                </Badge>
                                                            )}
                                                        </div>
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <Input
                                                                value={remarksById[item.id] ?? item.remarks ?? ''}
                                                                onChange={(e) =>
                                                                    setRemarksById((prev) => ({ ...prev, [item.id]: e.target.value }))
                                                                }
                                                                placeholder="Remarks..."
                                                                className="h-7 max-w-xs text-xs"
                                                            />
                                                            {item.document?.original_filename && (
                                                                <span className="truncate text-[11px] text-muted-foreground">
                                                                    File: {item.document.original_filename}
                                                                </span>
                                                            )}
                                                        </div>
                                                    </div>

                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        {canVerifyChecklist && !item.superseded_at && (
                                                            <select
                                                                aria-label={`Status for ${item.title}`}
                                                                value={item.status}
                                                                onChange={(e) => handleStatusChange(item, e.target.value)}
                                                                className="h-7 rounded-md border border-border bg-background px-2 text-xs"
                                                            >
                                                                <option value="missing">Missing</option>
                                                                <option value="collected">Collected</option>
                                                                <option value="verified">Verified</option>
                                                                <option value="rejected">Rejected</option>
                                                            </select>
                                                        )}

                                                        {!item.superseded_at && (
                                                            <label className="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-border bg-background px-2.5 text-xs font-medium hover:bg-muted">
                                                                <Upload className="h-3 w-3" />
                                                                <span>{uploadingId === item.id ? 'Uploading...' : 'Upload'}</span>
                                                                <input
                                                                    type="file"
                                                                    className="sr-only"
                                                                    onChange={(e) => handleUpload(item, e.target.files?.[0])}
                                                                />
                                                            </label>
                                                        )}

                                                        {hasDoc && (
                                                            <>
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    className="h-7 gap-1 px-2.5 text-xs"
                                                                    data-testid={`preview-checklist-item-${item.id}`}
                                                                    onClick={() => onPreviewItem(item)}
                                                                >
                                                                    <Eye className="h-3 w-3" />
                                                                    Preview
                                                                </Button>
                                                                <a
                                                                    href={`/crm/leads/${lead.id}/checklist-items/${item.id}/download`}
                                                                    className="inline-flex h-7 items-center gap-1 rounded-md border border-border bg-background px-2.5 text-xs font-medium hover:bg-muted"
                                                                >
                                                                    <Download className="h-3 w-3" />
                                                                    Download
                                                                </a>
                                                            </>
                                                        )}
                                                    </div>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
