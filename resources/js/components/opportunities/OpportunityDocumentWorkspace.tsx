import { Link } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Download, Eye, FileText, FolderOpen, Search, Upload } from 'lucide-react';
import { useMemo, useState } from 'react';
import { type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const PACK_GROUPS = [
    { key: 'endorsement', label: 'Endorsement Pack' },
    { key: 'completion', label: 'Completion Pack' },
    { key: 'industry_proposed', label: 'Industry-Specific Requirements (Draft)' },
] as const;

function getRequirementBadge(status: string, isDraft: boolean): { label: string; variant: 'default' | 'secondary' | 'destructive' | 'outline' } {
    if (status === 'verified') return { label: 'Verified', variant: 'default' };
    if (status === 'submitted' || status === 'received') return { label: 'For Review', variant: 'secondary' };
    if (status === 'rejected') return { label: 'Rejected', variant: 'destructive' };
    if (status === 'resubmission_required') return { label: 'Resubmission Required', variant: 'destructive' };
    if (status === 'not_applicable') return { label: 'Not Applicable', variant: 'outline' };
    if (isDraft) return { label: 'Draft', variant: 'outline' };
    return { label: 'Missing', variant: 'destructive' };
}

export function OpportunityDocumentWorkspace({
    checklist,
    checklistGroupSummary,
    galleryItems,
    onOpenPreview,
}: {
    checklist: Array<any>;
    checklistGroupSummary: Record<string, any>;
    galleryItems: GalleryDocumentItem[];
    onOpenPreview: (documentId: number | null) => void;
}) {
    const [search, setSearch] = useState('');
    const [packFilter, setPackFilter] = useState<string>('all');
    const [statusFilter, setStatusFilter] = useState<string>('all');
    const [expandedGroups, setExpandedGroups] = useState<Record<string, boolean>>({
        endorsement: true,
        completion: true,
        industry_proposed: true,
    });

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
                    <Link href="/workflows/documents">
                        <Button type="button" size="sm" variant="outline" className="gap-1.5">
                            <FolderOpen className="h-3.5 w-3.5" /> Document Vault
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
                        <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${overall.verified_percent}%` }} />
                    </div>
                </div>
            </div>

            {/* Search & Filter Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card p-3">
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-56">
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
                    </select>
                </div>
                <div className="flex items-center gap-1.5">
                    <Button type="button" size="sm" variant="ghost" className="h-7 text-xs" onClick={() => toggleAll(true)}>Expand All</Button>
                    <Button type="button" size="sm" variant="ghost" className="h-7 text-xs" onClick={() => toggleAll(false)}>Collapse All</Button>
                </div>
            </div>

            {/* Collapsible Checklist Groups */}
            <div className="space-y-3">
                {PACK_GROUPS.map((group) => {
                    const items = filteredChecklist.filter((c) => (c.catalog_item?.pack_group ?? c.pack_group ?? 'completion') === group.key);
                    const summary = checklistGroupSummary?.[group.key] ?? { collected: 0, total: items.length };
                    const isOpen = expandedGroups[group.key] ?? true;

                    return (
                        <div key={group.key} className="overflow-hidden rounded-xl border border-border bg-card">
                            <button
                                type="button"
                                onClick={() => setExpandedGroups((p) => ({ ...p, [group.key]: !isOpen }))}
                                className="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold hover:bg-muted/40"
                            >
                                <span className="flex items-center gap-2">
                                    {isOpen ? <ChevronDown className="h-4 w-4 text-muted-foreground" /> : <ChevronRight className="h-4 w-4 text-muted-foreground" />}
                                    <span>{group.label}</span>
                                </span>
                                <span className="font-mono text-xs font-medium text-muted-foreground">
                                    {summary.collected} / {summary.total}
                                </span>
                            </button>

                            {isOpen && (
                                <div className="divide-y divide-border border-t border-border">
                                    {items.length === 0 ? (
                                        <p className="px-4 py-3 text-xs text-muted-foreground">No matching requirements in this pack.</p>
                                    ) : (
                                        items.map((c) => {
                                            const isDraft = c.catalog_item?.cad_review_status === 'provisional_draft';
                                            const badge = getRequirementBadge(c.status, isDraft);
                                            const latestFile = c.document?.versions?.[0];

                                            return (
                                                <div key={c.id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-xs hover:bg-muted/20">
                                                    <div className="flex min-w-0 flex-1 items-start gap-2.5">
                                                        <FileText className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                                                        <div className="min-w-0">
                                                            <p className="truncate font-medium text-foreground">
                                                                <span className="mr-1.5 font-mono text-[11px] text-muted-foreground">
                                                                    {c.catalog_item?.item_code ?? c.item_code}
                                                                </span>
                                                                {c.catalog_item?.title ?? c.title}
                                                            </p>
                                                            {c.document ? (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => onOpenPreview(c.document.id)}
                                                                    className="mt-0.5 text-[11px] text-primary hover:underline"
                                                                >
                                                                    View attachment ({latestFile?.original_filename ?? c.document.reference_no})
                                                                </button>
                                                            ) : (
                                                                <p className="mt-0.5 text-[11px] text-muted-foreground">No attachment</p>
                                                            )}
                                                        </div>
                                                    </div>

                                                    <div className="flex items-center gap-2">
                                                        <Badge variant={badge.variant} className="text-[10px]">
                                                            {badge.label}
                                                        </Badge>
                                                        {c.document ? (
                                                            <>
                                                                <Button
                                                                    type="button"
                                                                    size="icon"
                                                                    variant="ghost"
                                                                    className="h-7 w-7"
                                                                    aria-label="Preview document"
                                                                    onClick={() => onOpenPreview(c.document.id)}
                                                                >
                                                                    <Eye className="h-3.5 w-3.5" />
                                                                </Button>
                                                                <a
                                                                    href={`/workflows/documents/${c.document.id}/download`}
                                                                    className="inline-flex h-7 w-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                                    aria-label="Download document"
                                                                >
                                                                    <Download className="h-3.5 w-3.5" />
                                                                </a>
                                                            </>
                                                        ) : (
                                                            <Link
                                                                href="/workflows/documents"
                                                                className="inline-flex h-7 w-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                                aria-label="Upload document"
                                                            >
                                                                <Upload className="h-3.5 w-3.5" />
                                                            </Link>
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
