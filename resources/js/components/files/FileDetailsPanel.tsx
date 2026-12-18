import { Link } from '@inertiajs/react';
import {
    Archive,
    Download,
    ExternalLink,
    Eye,
    FileText,
    Pencil,
    RotateCcw,
    Share2,
    Star,
    X,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

function formatBytes(bytes: number): string {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export function FileDetailsPanel({
    file,
    capabilities,
    onClose,
    onPreview,
    onToggleStar,
    onRename,
    onShare,
    onArchiveToggle,
}: {
    file: any;
    capabilities: {
        canDownload: boolean;
        canRename: boolean;
        canShare: boolean;
        canArchive: boolean;
    };
    onClose: () => void;
    onPreview: (file: any) => void;
    onToggleStar: (file: any) => void;
    onRename: (file: any) => void;
    onShare: (file: any) => void;
    onArchiveToggle: (file: any) => void;
}) {
    if (!file) return null;

    return (
        <aside className="flex w-full flex-col rounded-xl border border-border bg-card p-4 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:w-80 lg:shrink-0 lg:overflow-y-auto">
            <div className="mb-3 flex items-start justify-between gap-2 border-b border-border pb-3">
                <div className="flex min-w-0 items-center gap-2">
                    <FileText className="h-4 w-4 shrink-0 text-primary" />
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-foreground">{file.title}</p>
                        <p className="truncate font-mono text-[11px] text-muted-foreground">{file.reference_no}</p>
                    </div>
                </div>
                <Button type="button" size="sm" variant="ghost" className="h-7 w-7 p-0" onClick={onClose} aria-label="Close details panel">
                    <X className="h-4 w-4" />
                </Button>
            </div>

            {/* Quick Actions */}
            <div className="mb-4 flex flex-wrap gap-1.5">
                <Button type="button" size="sm" className="h-7 gap-1 text-xs" onClick={() => onPreview(file)}>
                    <Eye className="h-3 w-3" />
                    Preview
                </Button>
                {capabilities.canDownload && (
                    <Button asChild size="sm" variant="outline" className="h-7 gap-1 text-xs">
                        <a href={file.download_url}>
                            <Download className="h-3 w-3" />
                            Download
                        </a>
                    </Button>
                )}
                <Button type="button" size="sm" variant="outline" className="h-7 gap-1 text-xs" onClick={() => onToggleStar(file)}>
                    <Star className={`h-3 w-3 ${file.is_starred ? 'fill-amber-400 text-amber-500' : ''}`} />
                    {file.is_starred ? 'Starred' : 'Star'}
                </Button>
                {capabilities.canRename && (
                    <Button type="button" size="sm" variant="outline" className="h-7 gap-1 text-xs" onClick={() => onRename(file)}>
                        <Pencil className="h-3 w-3" />
                        Rename
                    </Button>
                )}
                {capabilities.canShare && (
                    <Button type="button" size="sm" variant="outline" className="h-7 gap-1 text-xs" onClick={() => onShare(file)}>
                        <Share2 className="h-3 w-3" />
                        Share
                    </Button>
                )}
                {capabilities.canArchive && (
                    <Button type="button" size="sm" variant="outline" className="h-7 gap-1 text-xs" onClick={() => onArchiveToggle(file)}>
                        {file.is_archived ? <RotateCcw className="h-3 w-3" /> : <Archive className="h-3 w-3" />}
                        {file.is_archived ? 'Restore' : 'Archive'}
                    </Button>
                )}
            </div>

            {file.source_url && (
                <Button asChild size="sm" variant="secondary" className="mb-4 w-full justify-between text-xs">
                    <Link href={file.source_url}>
                        <span className="truncate">Open Source Record ({file.source_record_label})</span>
                        <ExternalLink className="ml-2 h-3.5 w-3.5 shrink-0" />
                    </Link>
                </Button>
            )}

            {/* Metadata Grid */}
            <dl className="space-y-2.5 text-xs">
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Verification</dt>
                    <dd>
                        <Badge variant={file.status === 'verified' ? 'default' : 'secondary'} className="text-[10px]">
                            {formatStatusLabel(file.status)}
                        </Badge>
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Malware Scan</dt>
                    <dd>
                        <Badge
                            variant={file.scan_status === 'clean' ? 'outline' : file.scan_status === 'infected' ? 'destructive' : 'secondary'}
                            className="text-[10px]"
                        >
                            {formatStatusLabel(file.scan_status)}
                        </Badge>
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Original Filename</dt>
                    <dd className="max-w-[170px] truncate font-medium text-foreground" title={file.original_filename}>
                        {file.original_filename}
                    </dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">File Size</dt>
                    <dd className="font-medium text-foreground">{formatBytes(file.size_bytes)}</dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Version</dt>
                    <dd className="font-medium text-foreground">v{file.current_version_no}</dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Department</dt>
                    <dd className="font-medium text-foreground">{file.department_name}</dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Category</dt>
                    <dd className="font-medium text-foreground">{file.category}</dd>
                </div>
                {file.client_name && (
                    <div className="flex items-center justify-between gap-2">
                        <dt className="text-muted-foreground">Related Client</dt>
                        <dd className="max-w-[170px] truncate font-medium text-foreground">{file.client_name}</dd>
                    </div>
                )}
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Uploaded By</dt>
                    <dd className="font-medium text-foreground">{file.uploader_name}</dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Uploaded</dt>
                    <dd className="text-foreground">{file.created_at ? formatDateTimeManila(file.created_at) : '—'}</dd>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <dt className="text-muted-foreground">Last Modified</dt>
                    <dd className="text-foreground">{file.updated_at ? formatDateTimeManila(file.updated_at) : '—'}</dd>
                </div>
            </dl>

            {/* Version History */}
            {Array.isArray(file.versions) && file.versions.length > 0 && (
                <div className="mt-4 border-t border-border pt-3">
                    <p className="mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                        Version History ({file.versions.length})
                    </p>
                    <div className="max-h-36 space-y-1.5 overflow-y-auto pr-1">
                        {file.versions.map((v: any) => (
                            <div key={v.id} className="flex items-center justify-between rounded-lg bg-muted/50 px-2.5 py-1.5 text-[11px]">
                                <span className="truncate font-medium">
                                    v{v.version_no} • {v.original_filename}
                                </span>
                                <span className="shrink-0 text-muted-foreground">{formatBytes(v.size_bytes)}</span>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </aside>
    );
}
