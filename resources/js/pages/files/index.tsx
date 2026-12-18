import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ChevronRight,
    Download,
    ExternalLink,
    Eye,
    FileSpreadsheet,
    FileText,
    Filter,
    Folder,
    Image as ImageIcon,
    LayoutGrid,
    List,
    Pencil,
    Search,
    Share2,
    Star,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { FileDetailsPanel } from '@/components/files/FileDetailsPanel';
import { FileExplorerSidebar } from '@/components/files/FileExplorerSidebar';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRealtimeSync } from '@/hooks/use-realtime-sync';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

const VIEW_STORAGE_KEY = 'finex.files.view';

function formatBytes(bytes: number): string {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function FileIcon({ mime }: { mime: string }) {
    if (mime.startsWith('image/')) return <ImageIcon className="h-5 w-5 text-emerald-600 dark:text-emerald-400" />;
    if (mime.includes('spreadsheet') || mime === 'text/csv') return <FileSpreadsheet className="h-5 w-5 text-teal-600 dark:text-teal-400" />;
    return <FileText className="h-5 w-5 text-primary" />;
}

export default function CompanyFileExplorer({
    files,
    folders = [],
    breadcrumbs = [],
    recentFiles = [],
    filters,
    filterOptions,
    uploadTargets,
    shareRecipients = [],
    capabilities,
}: {
    files: {
        data: Array<any>;
        current_page: number;
        last_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    folders: Array<any>;
    breadcrumbs: Array<{ label: string; folder: string }>;
    recentFiles: Array<any>;
    filters: Record<string, any>;
    filterOptions: {
        departments: Array<any>;
        uploaders: Array<any>;
        documentTypes: Array<any>;
        categories: Array<string>;
    };
    uploadTargets: {
        leads: Array<{ id: number; label: string }>;
        opportunities: Array<{ id: number; label: string }>;
    };
    shareRecipients: Array<{ id: number; name: string; email: string }>;
    capabilities: {
        canUpload: boolean;
        canReview: boolean;
        canDownload: boolean;
        canArchive: boolean;
        canRename: boolean;
        canShare: boolean;
    };
}) {
    useRealtimeSync();

    const [viewMode, setViewMode] = useState<'grid' | 'list'>(() => {
        if (typeof window === 'undefined') return 'grid';
        return window.localStorage.getItem(VIEW_STORAGE_KEY) === 'list' ? 'list' : 'grid';
    });
    const [searchInput, setSearchInput] = useState<string>(filters.search ?? '');
    const [showFilters, setShowFilters] = useState<boolean>(false);
    const [selectedFile, setSelectedFile] = useState<any | null>(null);
    const [previewOpen, setPreviewOpen] = useState<boolean>(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const [uploadModalOpen, setUploadModalOpen] = useState<boolean>(false);
    const [folderModalOpen, setFolderModalOpen] = useState<boolean>(false);
    const [renameTarget, setRenameTarget] = useState<any | null>(null);
    const [renameValue, setRenameValue] = useState<string>('');
    const [shareTarget, setShareTarget] = useState<any | null>(null);
    const [shareRecipientId, setShareRecipientId] = useState<string>('');

    const uploadForm = useForm({
        subject_type: 'loan_application',
        subject_id: uploadTargets.opportunities[0]?.id ? String(uploadTargets.opportunities[0].id) : '',
        document_type_id: filterOptions.documentTypes[0]?.id ? String(filterOptions.documentTypes[0].id) : '',
        title: '',
        file: null as File | null,
    });

    const folderForm = useForm({
        name: '',
    });

    useEffect(() => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(VIEW_STORAGE_KEY, viewMode);
        }
    }, [viewMode]);

    // Debounced server-side search
    useEffect(() => {
        if (searchInput === (filters.search ?? '')) return;
        const timer = window.setTimeout(() => {
            navigateWithParams({ search: searchInput, page: 1 });
        }, 350);
        return () => window.clearTimeout(timer);
    }, [searchInput]);

    const navigateWithParams = (overrides: Record<string, any>) => {
        const merged: Record<string, any> = {
            ...filters,
            ...overrides,
        };
        const clean: Record<string, any> = {};
        for (const [k, v] of Object.entries(merged)) {
            if (v !== '' && v !== null && v !== undefined) {
                clean[k] = v;
            }
        }
        router.get('/files', clean, { preserveState: true, preserveScroll: true });
    };

    const galleryItems = useMemo<GalleryDocumentItem[]>(() => {
        return files.data.map((f) => ({
            documentId: f.id,
            referenceNo: f.reference_no,
            title: f.title,
            requirementName: f.document_type ?? f.category,
            packGroup: f.category,
            status: f.status,
            currentVersionNo: f.current_version_no ?? 1,
            versions: f.versions ?? [],
            reviews: f.reviews ?? [],
        }));
    }, [files.data]);

    const openPreview = (file: any) => {
        setPreviewDocId(file.id);
        setPreviewOpen(true);
    };

    const activeFilterCount = [
        filters.file_type,
        filters.department_id,
        filters.uploaded_by,
        filters.category,
        filters.status,
        filters.scan_status,
        filters.date_from,
        filters.date_to,
    ].filter(Boolean).length;

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Company File Explorer | FINEX.PH" />

            {/* Top Header & Search Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div>
                    <h1 className="text-lg font-bold tracking-tight sm:text-xl">Company File Explorer</h1>
                    <p className="text-xs text-muted-foreground">
                        Centralized permission-scoped document workspace backed by private MinIO storage ({files.total} files)
                    </p>
                </div>

                <div className="flex w-full flex-wrap items-center gap-2 lg:w-auto">
                    <div className="relative min-w-[200px] flex-1 sm:w-72">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={searchInput}
                            onChange={(e) => setSearchInput(e.target.value)}
                            placeholder="Search files, clients, refs..."
                            className="h-9 pl-8 text-xs"
                        />
                    </div>

                    <Button
                        type="button"
                        size="sm"
                        variant={showFilters || activeFilterCount > 0 ? 'secondary' : 'outline'}
                        className="h-9 gap-1.5 text-xs"
                        onClick={() => setShowFilters((v) => !v)}
                    >
                        <Filter className="h-3.5 w-3.5" />
                        Filters
                        {activeFilterCount > 0 && <Badge className="ml-0.5 h-4 px-1 text-[10px]">{activeFilterCount}</Badge>}
                    </Button>

                    <select
                        aria-label="Sort files"
                        value={`${filters.sort ?? 'updated_at'}:${filters.dir ?? 'desc'}`}
                        onChange={(e) => {
                            const [sort, dir] = e.target.value.split(':');
                            navigateWithParams({ sort, dir });
                        }}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="updated_at:desc">Modified (Newest)</option>
                        <option value="created_at:desc">Uploaded (Newest)</option>
                        <option value="name:asc">Name (A–Z)</option>
                        <option value="name:desc">Name (Z–A)</option>
                    </select>

                    <div className="flex items-center rounded-lg border border-border p-0.5">
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'grid' ? 'secondary' : 'ghost'}
                            className="h-7 px-2"
                            onClick={() => setViewMode('grid')}
                            aria-label="Grid view"
                        >
                            <LayoutGrid className="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'list' ? 'secondary' : 'ghost'}
                            className="h-7 px-2"
                            onClick={() => setViewMode('list')}
                            aria-label="List view"
                        >
                            <List className="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </div>
            </div>

            {/* Advanced Filters Bar */}
            {showFilters && (
                <div className="grid grid-cols-1 gap-3 rounded-xl border border-border bg-card p-4 sm:grid-cols-2 lg:grid-cols-4">
                    <select
                        aria-label="Filter by file type"
                        value={filters.file_type ?? ''}
                        onChange={(e) => navigateWithParams({ file_type: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All File Types</option>
                        <option value="pdf">PDF</option>
                        <option value="image">Images</option>
                        <option value="docx">Word (DOCX)</option>
                        <option value="spreadsheet">Spreadsheets / CSV</option>
                    </select>

                    <select
                        aria-label="Filter by category"
                        value={filters.category ?? ''}
                        onChange={(e) => navigateWithParams({ category: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Categories</option>
                        {filterOptions.categories.map((cat) => (
                            <option key={cat} value={cat}>
                                {cat}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by department"
                        value={filters.department_id ?? ''}
                        onChange={(e) => navigateWithParams({ department_id: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Departments</option>
                        {filterOptions.departments.map((d) => (
                            <option key={d.id} value={String(d.id)}>
                                {d.name}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by verification status"
                        value={filters.status ?? ''}
                        onChange={(e) => navigateWithParams({ status: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Verification Statuses</option>
                        <option value="submitted">Submitted</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected</option>
                    </select>

                    <select
                        aria-label="Filter by scan status"
                        value={filters.scan_status ?? ''}
                        onChange={(e) => navigateWithParams({ scan_status: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Scan Statuses</option>
                        <option value="clean">Clean</option>
                        <option value="scanner_unavailable">Scanner Unavailable</option>
                        <option value="quarantined">Quarantined</option>
                    </select>

                    <Input
                        type="date"
                        aria-label="Upload date from"
                        value={filters.date_from ?? ''}
                        onChange={(e) => navigateWithParams({ date_from: e.target.value, page: 1 })}
                        className="h-9 text-xs"
                    />

                    <Input
                        type="date"
                        aria-label="Upload date to"
                        value={filters.date_to ?? ''}
                        onChange={(e) => navigateWithParams({ date_to: e.target.value, page: 1 })}
                        className="h-9 text-xs"
                    />

                    <div className="flex items-center justify-end">
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            className="h-9 gap-1.5 text-xs"
                            onClick={() => {
                                setSearchInput('');
                                router.get('/files', { section: filters.section ?? 'company-files' });
                            }}
                        >
                            <X className="h-3.5 w-3.5" />
                            Clear Filters
                        </Button>
                    </div>
                </div>
            )}

            {/* Main 3-Column Drive Workspace */}
            <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
                <div className="flex min-w-0 flex-1 flex-col gap-4 lg:flex-row lg:items-start">
                    <FileExplorerSidebar
                        activeSection={filters.section ?? 'company-files'}
                        onSelectSection={(sec) => navigateWithParams({ section: sec, folder: '', page: 1 })}
                        canUpload={capabilities.canUpload}
                        onOpenUpload={() => setUploadModalOpen(true)}
                        onOpenNewFolder={() => setFolderModalOpen(true)}
                    />

                    <main className="min-w-0 flex-1 space-y-4">
                        {/* Breadcrumbs */}
                        <div className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                            {breadcrumbs.map((crumb, idx) => (
                                <span key={idx} className="inline-flex items-center gap-1.5">
                                    {idx > 0 && <ChevronRight className="h-3.5 w-3.5" />}
                                    <button
                                        type="button"
                                        onClick={() => navigateWithParams({ folder: crumb.folder, page: 1 })}
                                        className="font-medium text-foreground hover:text-primary"
                                    >
                                        {crumb.label}
                                    </button>
                                </span>
                            ))}
                        </div>

                        {/* Home Recent Strip */}
                        {filters.section === 'home' && recentFiles.length > 0 && (
                            <div className="space-y-2">
                                <h2 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                    Recent Authorized Files
                                </h2>
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-4">
                                    {recentFiles.slice(0, 4).map((file) => (
                                        <button
                                            key={file.id}
                                            type="button"
                                            onClick={() => openPreview(file)}
                                            className="flex items-center gap-2.5 rounded-xl border border-border bg-card p-3 text-left transition hover:border-primary/60"
                                        >
                                            <FileIcon mime={file.mime_type} />
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-xs font-semibold text-foreground">{file.title}</p>
                                                <p className="truncate text-[11px] text-muted-foreground">{file.source_record_label}</p>
                                            </div>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* Virtual Folders */}
                        {folders.length > 0 && (
                            <div className="space-y-2">
                                <h2 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">Folders</h2>
                                <div className={`grid gap-3 ${selectedFile ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4'}`}>
                                    {folders.map((folderItem) => (
                                        <div
                                            key={folderItem.key}
                                            className="flex items-center justify-between gap-2 rounded-xl border border-border bg-card p-3 transition hover:border-primary/60"
                                        >
                                            <button
                                                type="button"
                                                onClick={() => navigateWithParams({ folder: folderItem.key, page: 1 })}
                                                className="flex min-w-0 flex-1 items-center gap-2.5 text-left"
                                            >
                                                <Folder className="h-5 w-5 shrink-0 text-primary" />
                                                <div className="min-w-0">
                                                    <p className="truncate text-xs font-semibold text-foreground">{folderItem.name}</p>
                                                    <p className="truncate text-[11px] text-muted-foreground">{folderItem.subtitle}</p>
                                                </div>
                                            </button>
                                            <button
                                                type="button"
                                                aria-label={`Star folder ${folderItem.name}`}
                                                onClick={() => router.post('/files/star', { folder_key: folderItem.key }, { preserveScroll: true })}
                                                className="shrink-0 rounded p-1 text-muted-foreground hover:text-amber-500"
                                            >
                                                <Star className={`h-3.5 w-3.5 ${folderItem.is_starred ? 'fill-amber-400 text-amber-500' : ''}`} />
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* Files Grid or List */}
                        {files.data.length === 0 ? (
                            <div className="rounded-xl border border-dashed border-border bg-card p-8 text-center">
                                <p className="text-sm font-medium text-foreground">No authorized files match this view.</p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Try clearing filters or selecting another folder.
                                </p>
                            </div>
                        ) : viewMode === 'grid' ? (
                            <div className={`grid gap-3 ${selectedFile ? 'grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4'}`}>
                                {files.data.map((file) => (
                                    <div
                                        key={file.id}
                                        onClick={() => setSelectedFile(file)}
                                        onDoubleClick={() => openPreview(file)}
                                        className={`group flex cursor-pointer flex-col overflow-hidden rounded-xl border bg-card transition hover:border-primary/60 ${
                                            selectedFile?.id === file.id ? 'border-primary ring-1 ring-primary/30' : 'border-border'
                                        }`}
                                    >
                                        {/* Thumbnail / Icon Header */}
                                        <div className="relative flex h-28 items-center justify-center bg-muted/40">
                                            {file.is_image ? (
                                                <img
                                                    src={file.preview_url}
                                                    alt={file.title}
                                                    loading="lazy"
                                                    className="h-full w-full object-cover"
                                                />
                                            ) : (
                                                <FileIcon mime={file.mime_type} />
                                            )}
                                            <button
                                                type="button"
                                                aria-label={`Star ${file.title}`}
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    router.post('/files/star', { document_id: file.id }, { preserveScroll: true });
                                                }}
                                                className="absolute top-2 right-2 rounded-full bg-background/85 p-1 text-muted-foreground shadow-xs hover:text-amber-500"
                                            >
                                                <Star className={`h-3.5 w-3.5 ${file.is_starred ? 'fill-amber-400 text-amber-500' : ''}`} />
                                            </button>
                                        </div>

                                        <div className="flex flex-1 flex-col justify-between p-3">
                                            <div className="space-y-1">
                                                <p className="truncate text-xs font-semibold text-foreground" title={file.title}>
                                                    {file.title}
                                                </p>
                                                <p className="truncate text-[11px] text-muted-foreground">
                                                    {file.source_record_label}
                                                </p>
                                            </div>

                                            <div className="mt-2.5 flex flex-wrap items-center justify-between gap-1.5 border-t border-border/60 pt-2">
                                                <div className="flex items-center gap-1">
                                                    <Badge variant="secondary" className="text-[10px]">
                                                        v{file.current_version_no}
                                                    </Badge>
                                                    <Badge variant={file.status === 'verified' ? 'default' : 'outline'} className="text-[10px]">
                                                        {formatStatusLabel(file.status)}
                                                    </Badge>
                                                </div>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    className="h-6 px-2 text-[11px]"
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        openPreview(file);
                                                    }}
                                                >
                                                    <Eye className="mr-1 h-3 w-3" />
                                                    Preview
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="overflow-x-auto rounded-xl border border-border bg-card">
                                <table className="w-full text-left text-xs">
                                    <thead className="sticky top-0 border-b border-border bg-muted/60 text-[11px] font-semibold text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-3 py-2.5">Name</th>
                                            <th className="px-3 py-2.5">Department</th>
                                            <th className="px-3 py-2.5">Source Record</th>
                                            <th className="px-3 py-2.5">Uploader</th>
                                            <th className="px-3 py-2.5">Size</th>
                                            <th className="px-3 py-2.5">Status</th>
                                            <th className="px-3 py-2.5">Modified</th>
                                            <th className="px-3 py-2.5 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {files.data.map((file) => (
                                            <tr
                                                key={file.id}
                                                onClick={() => setSelectedFile(file)}
                                                className={`cursor-pointer hover:bg-muted/40 ${
                                                    selectedFile?.id === file.id ? 'bg-primary-subtle/40' : ''
                                                }`}
                                            >
                                                <td className="px-3 py-2.5">
                                                    <div className="flex items-center gap-2">
                                                        <FileIcon mime={file.mime_type} />
                                                        <div className="min-w-0">
                                                            <p className="max-w-[200px] truncate font-medium text-foreground">{file.title}</p>
                                                            <p className="font-mono text-[10px] text-muted-foreground">{file.reference_no}</p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-3 py-2.5 text-muted-foreground">{file.department_name}</td>
                                                <td className="px-3 py-2.5">
                                                    {file.source_url ? (
                                                        <Link href={file.source_url} className="inline-flex items-center gap-1 text-primary hover:underline">
                                                            {file.source_record_label}
                                                            <ExternalLink className="h-3 w-3" />
                                                        </Link>
                                                    ) : (
                                                        file.source_record_label
                                                    )}
                                                </td>
                                                <td className="px-3 py-2.5 text-muted-foreground">{file.uploader_name}</td>
                                                <td className="px-3 py-2.5 text-muted-foreground">{formatBytes(file.size_bytes)}</td>
                                                <td className="px-3 py-2.5">
                                                    <Badge variant={file.status === 'verified' ? 'default' : 'secondary'} className="text-[10px]">
                                                        {formatStatusLabel(file.status)}
                                                    </Badge>
                                                </td>
                                                <td className="px-3 py-2.5 text-muted-foreground">
                                                    {file.updated_at ? formatDateTimeManila(file.updated_at) : '—'}
                                                </td>
                                                <td className="px-3 py-2.5 text-right">
                                                    <div className="inline-flex items-center gap-1">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="ghost"
                                                            className="h-7 px-2"
                                                            onClick={(e) => {
                                                                e.stopPropagation();
                                                                openPreview(file);
                                                            }}
                                                        >
                                                            <Eye className="h-3.5 w-3.5" />
                                                        </Button>
                                                        {capabilities.canDownload && (
                                                            <a
                                                                href={file.download_url}
                                                                onClick={(e) => e.stopPropagation()}
                                                                className="inline-flex h-7 items-center rounded px-2 hover:bg-muted"
                                                            >
                                                                <Download className="h-3.5 w-3.5" />
                                                            </a>
                                                        )}
                                                        {capabilities.canRename && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="ghost"
                                                                className="h-7 px-2"
                                                                onClick={(e) => {
                                                                    e.stopPropagation();
                                                                    setRenameTarget(file);
                                                                    setRenameValue(file.title);
                                                                }}
                                                            >
                                                                <Pencil className="h-3.5 w-3.5" />
                                                            </Button>
                                                        )}
                                                        {capabilities.canShare && (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="ghost"
                                                                className="h-7 px-2"
                                                                onClick={(e) => {
                                                                    e.stopPropagation();
                                                                    setShareTarget(file);
                                                                }}
                                                            >
                                                                <Share2 className="h-3.5 w-3.5" />
                                                            </Button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {/* Server Pagination */}
                        {files.last_page > 1 && (
                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span className="text-muted-foreground">
                                    Page {files.current_page} of {files.last_page} ({files.total} total files)
                                </span>
                                <div className="flex flex-wrap gap-1">
                                    {files.links.map((link, idx) => (
                                        <Button
                                            key={idx}
                                            type="button"
                                            size="sm"
                                            variant={link.active ? 'default' : 'outline'}
                                            disabled={!link.url}
                                            className="h-7 px-2.5 text-xs"
                                            onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        >
                                            {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                        </Button>
                                    ))}
                                </div>
                            </div>
                        )}
                    </main>
                </div>

                {selectedFile && (
                    <FileDetailsPanel
                        file={selectedFile}
                        capabilities={capabilities}
                        onClose={() => setSelectedFile(null)}
                        onPreview={openPreview}
                        onToggleStar={(f) => router.post('/files/star', { document_id: f.id }, { preserveScroll: true })}
                        onRename={(f) => {
                            setRenameTarget(f);
                            setRenameValue(f.title);
                        }}
                        onShare={(f) => setShareTarget(f)}
                        onArchiveToggle={(f) =>
                            router.post(
                                f.is_archived ? `/files/${f.id}/restore` : `/files/${f.id}/archive`,
                                {},
                                { preserveScroll: true, onSuccess: () => setSelectedFile(null) },
                            )
                        }
                    />
                )}
            </div>

            {/* Upload Modal */}
            <Dialog open={uploadModalOpen} onOpenChange={setUploadModalOpen}>
                <DialogContent className="w-[95vw] max-w-md">
                    <DialogHeader>
                        <DialogTitle>Upload File to Private Storage</DialogTitle>
                        <DialogDescription>
                            Files uploaded here use the canonical validation, MinIO storage, and authorization pipeline.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            uploadForm.post('/files/upload', {
                                forceFormData: true,
                                onSuccess: () => {
                                    setUploadModalOpen(false);
                                    uploadForm.reset();
                                },
                            });
                        }}
                        className="space-y-3"
                    >
                        <div className="space-y-1">
                            <Label>Record Type</Label>
                            <select
                                value={uploadForm.data.subject_type}
                                onChange={(e) => {
                                    const nextType = e.target.value;
                                    const firstId =
                                        nextType === 'lead'
                                            ? uploadTargets.leads[0]?.id
                                            : uploadTargets.opportunities[0]?.id;
                                    uploadForm.setData({
                                        ...uploadForm.data,
                                        subject_type: nextType,
                                        subject_id: firstId ? String(firstId) : '',
                                    });
                                }}
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="loan_application">Opportunity</option>
                                <option value="lead">Lead</option>
                            </select>
                        </div>

                        <div className="space-y-1">
                            <Label>Source Record</Label>
                            <select
                                value={uploadForm.data.subject_id}
                                onChange={(e) => uploadForm.setData('subject_id', e.target.value)}
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                {(uploadForm.data.subject_type === 'lead' ? uploadTargets.leads : uploadTargets.opportunities).map((t) => (
                                    <option key={t.id} value={String(t.id)}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="space-y-1">
                            <Label>Document Category / Type</Label>
                            <select
                                value={uploadForm.data.document_type_id}
                                onChange={(e) => uploadForm.setData('document_type_id', e.target.value)}
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                {filterOptions.documentTypes.map((dt) => (
                                    <option key={dt.id} value={String(dt.id)}>
                                        {dt.code} — {dt.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="upload-title">Document Title</Label>
                            <Input
                                id="upload-title"
                                value={uploadForm.data.title}
                                onChange={(e) => uploadForm.setData('title', e.target.value)}
                                required
                            />
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="upload-file">File (max 10 MB)</Label>
                            <Input
                                id="upload-file"
                                type="file"
                                onChange={(e) => uploadForm.setData('file', e.target.files?.[0] ?? null)}
                                required
                            />
                            {uploadForm.errors.file && <p className="text-xs text-destructive">{uploadForm.errors.file}</p>}
                        </div>

                        <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <Button type="button" variant="outline" onClick={() => setUploadModalOpen(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" disabled={uploadForm.processing}>
                                {uploadForm.processing ? 'Uploading...' : 'Upload'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* New Folder Modal */}
            <Dialog open={folderModalOpen} onOpenChange={setFolderModalOpen}>
                <DialogContent className="w-[95vw] max-w-sm">
                    <DialogHeader>
                        <DialogTitle>New General Folder</DialogTitle>
                        <DialogDescription>Create a virtual folder under General Documents.</DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            folderForm.post('/files/folders', {
                                onSuccess: () => {
                                    setFolderModalOpen(false);
                                    folderForm.reset();
                                },
                            });
                        }}
                        className="space-y-3"
                    >
                        <Input
                            value={folderForm.data.name}
                            onChange={(e) => folderForm.setData('name', e.target.value)}
                            placeholder="Folder name..."
                            required
                        />
                        <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <Button type="button" variant="outline" onClick={() => setFolderModalOpen(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" disabled={folderForm.processing}>
                                Create Folder
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Rename Modal */}
            <Dialog open={Boolean(renameTarget)} onOpenChange={(open) => !open && setRenameTarget(null)}>
                <DialogContent className="w-[95vw] max-w-sm">
                    <DialogHeader>
                        <DialogTitle>Rename Display Name</DialogTitle>
                        <DialogDescription>
                            Original filename and immutable MinIO object identity remain preserved.
                        </DialogDescription>
                    </DialogHeader>
                    <Input value={renameValue} onChange={(e) => setRenameValue(e.target.value)} />
                    <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setRenameTarget(null)}>
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            disabled={!renameValue.trim()}
                            onClick={() => {
                                if (!renameTarget) return;
                                router.patch(
                                    `/files/${renameTarget.id}/rename`,
                                    { display_name: renameValue.trim() },
                                    { onSuccess: () => setRenameTarget(null) },
                                );
                            }}
                        >
                            Save Name
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Share Modal */}
            <Dialog open={Boolean(shareTarget)} onOpenChange={(open) => !open && setShareTarget(null)}>
                <DialogContent className="w-[95vw] max-w-sm">
                    <DialogHeader>
                        <DialogTitle>Internal Share</DialogTitle>
                        <DialogDescription>
                            Share this document internally with an authorized employee (subject to record-level policies).
                        </DialogDescription>
                    </DialogHeader>
                    <select
                        value={shareRecipientId}
                        onChange={(e) => setShareRecipientId(e.target.value)}
                        className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">Select recipient...</option>
                        {shareRecipients.map((u) => (
                            <option key={u.id} value={String(u.id)}>
                                {u.name} ({u.email})
                            </option>
                        ))}
                    </select>
                    <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setShareTarget(null)}>
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            disabled={!shareRecipientId}
                            onClick={() => {
                                if (!shareTarget || !shareRecipientId) return;
                                router.post(
                                    `/files/${shareTarget.id}/share`,
                                    { recipient_id: Number(shareRecipientId) },
                                    {
                                        onSuccess: () => {
                                            setShareTarget(null);
                                            setShareRecipientId('');
                                        },
                                    },
                                );
                            }}
                        >
                            Share
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <DocumentPreviewModal
                open={previewOpen}
                onOpenChange={setPreviewOpen}
                initialDocumentId={previewDocId}
                items={galleryItems}
                canDownload={capabilities.canDownload}
            />
        </PageContainer>
    );
}
