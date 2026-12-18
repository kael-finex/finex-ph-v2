import { Link } from '@inertiajs/react';
import {
    CheckCircle2,
    Download,
    ExternalLink,
    Eye,
    FileSpreadsheet,
    FileText,
    FolderOpen,
    Image as ImageIcon,
    MessageSquare,
    MoreVertical,
    RefreshCw,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

export interface RequirementCardModel {
    id: number;
    code: string;
    title: string;
    status: string;
    isDraft?: boolean;
    isOptional?: boolean;
    isRequiredForApproval?: boolean;
    isSuperseded?: boolean;
    remarks?: string | null;
    documentId?: number | null;
    referenceNo?: string | null;
    originalFilename?: string | null;
    mimeType?: string | null;
    versionNo?: number | null;
    attachmentCount?: number;
    uploadedAt?: string | null;
    uploaderName?: string | null;
    scanStatus?: string | null;
    downloadUrl?: string | null;
    fileExplorerUrl?: string | null;
    previewTestId?: string;
}

function getSemanticStatusMeta(status: string): { label: string; className: string } {
    switch (status) {
        case 'verified':
            return {
                label: 'Verified',
                className: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
            };
        case 'collected':
        case 'submitted':
        case 'received':
            return {
                label: status === 'collected' ? 'Collected' : 'Received / Not Verified',
                className: 'border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300',
            };
        case 'rejected':
            return {
                label: 'Rejected',
                className: 'border-destructive/40 bg-destructive/10 text-destructive',
            };
        case 'resubmission_required':
            return {
                label: 'Resubmission Required',
                className: 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
            };
        case 'not_applicable':
            return {
                label: 'Not Applicable',
                className: 'border-border bg-muted text-muted-foreground',
            };
        default:
            return {
                label: 'Pending',
                className: 'border-border bg-muted/70 text-muted-foreground',
            };
    }
}

function CardFileIcon({ mime }: { mime?: string | null }) {
    if (mime?.startsWith('image/')) {
        return <ImageIcon className="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />;
    }
    if (mime?.includes('spreadsheet') || mime === 'text/csv') {
        return <FileSpreadsheet className="h-4 w-4 shrink-0 text-teal-600 dark:text-teal-400" />;
    }
    return <FileText className="h-4 w-4 shrink-0 text-primary" />;
}

export function DocumentRequirementCard({
    item,
    canUpload = false,
    canReview = false,
    isUploading = false,
    uploadError = null,
    onUpload,
    onPreview,
    onSaveRemarks,
    onReviewStatus,
    canToggleApprovalRequired = false,
    onToggleApprovalRequired,
}: {
    item: RequirementCardModel;
    canUpload?: boolean;
    canReview?: boolean;
    isUploading?: boolean;
    uploadError?: string | null;
    onUpload?: (file: File) => void;
    onPreview?: () => void;
    onSaveRemarks?: (remarks: string) => void;
    onReviewStatus?: (status: string, remarks?: string) => void;
    canToggleApprovalRequired?: boolean;
    onToggleApprovalRequired?: (required: boolean) => void;
}) {
    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const [dragOver, setDragOver] = useState(false);
    const [remarksDialogOpen, setRemarksDialogOpen] = useState(false);
    const [remarksDraft, setRemarksDraft] = useState(item.remarks ?? '');
    const [pendingReviewDecision, setPendingReviewDecision] = useState<string | null>(null);
    const [remarksValidationError, setRemarksValidationError] = useState<string | null>(null);

    const hasDocument = Boolean(item.documentId);
    const statusMeta = getSemanticStatusMeta(item.status);
    const hasRemarks = Boolean(item.remarks && item.remarks.trim().length > 0);

    const handleFilePicked = (file: File | undefined) => {
        if (!file || !onUpload || item.isSuperseded) return;
        onUpload(file);
    };

    const openRemarksFor = (decision: string | null = null) => {
        setRemarksDraft(item.remarks ?? '');
        setPendingReviewDecision(decision);
        setRemarksValidationError(null);
        setRemarksDialogOpen(true);
    };

    const handleConfirmRemarks = () => {
        const trimmed = remarksDraft.trim();
        if ((pendingReviewDecision === 'rejected' || pendingReviewDecision === 'resubmission_required') && !trimmed) {
            setRemarksValidationError('Remarks are required when rejecting or requesting resubmission.');
            return;
        }
        if (pendingReviewDecision && onReviewStatus) {
            onReviewStatus(pendingReviewDecision, trimmed);
        } else if (onSaveRemarks) {
            onSaveRemarks(trimmed);
        }
        setRemarksDialogOpen(false);
        setPendingReviewDecision(null);
    };

    return (
        <>
            <div
                onDragOver={(e) => {
                    if (!canUpload || item.isSuperseded) return;
                    e.preventDefault();
                    setDragOver(true);
                }}
                onDragLeave={() => setDragOver(false)}
                onDrop={(e) => {
                    if (!canUpload || item.isSuperseded) return;
                    e.preventDefault();
                    setDragOver(false);
                    handleFilePicked(e.dataTransfer.files?.[0]);
                }}
                className={`flex h-full flex-col justify-between rounded-xl border bg-card p-3.5 transition ${
                    dragOver ? 'border-primary bg-primary-subtle/30 ring-1 ring-primary/40' : 'border-border hover:border-primary/40'
                }`}
            >
                {/* Header */}
                <div className="space-y-2">
                    <div className="flex items-start justify-between gap-2">
                        <div className="flex min-w-0 items-start gap-2">
                            <div className="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-muted">
                                <CardFileIcon mime={item.mimeType} />
                            </div>
                            <div className="min-w-0">
                                <div className="flex flex-wrap items-center gap-1.5">
                                    {item.code && (
                                        <span className="font-mono text-[11px] font-semibold text-primary">{item.code}</span>
                                    )}
                                    {item.isDraft && (
                                        <Badge variant="outline" className="h-4 px-1.5 text-[9px]">
                                            Draft
                                        </Badge>
                                    )}
                                    {item.isOptional && (
                                        <Badge variant="outline" className="h-4 px-1.5 text-[9px]">
                                            Optional
                                        </Badge>
                                    )}
                                    {item.isRequiredForApproval && (
                                        <Badge className="h-4 border-amber-500/40 bg-amber-500/15 px-1.5 text-[9px] text-amber-700 dark:text-amber-300" variant="outline">
                                            Required for Approval
                                        </Badge>
                                    )}
                                </div>
                                <h4 className="line-clamp-2 text-xs font-semibold leading-snug text-foreground" title={item.title}>
                                    {item.title}
                                </h4>
                            </div>
                        </div>

                        <span className={`shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-medium ${statusMeta.className}`}>
                            {statusMeta.label}
                        </span>
                    </div>

                    {/* Document Info or Compact Upload Area */}
                    {hasDocument ? (
                        <div className="space-y-1.5 rounded-lg border border-border/70 bg-muted/30 p-2.5 text-[11px]">
                            <button
                                type="button"
                                onClick={onPreview}
                                className="block w-full truncate text-left font-medium text-foreground hover:text-primary hover:underline"
                                title={item.originalFilename ?? item.title}
                            >
                                {item.originalFilename ?? item.referenceNo ?? 'Uploaded Document'}
                            </button>
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10px] text-muted-foreground">
                                {item.versionNo && <span>v{item.versionNo}</span>}
                                {typeof item.attachmentCount === 'number' && (
                                    <span>• {item.attachmentCount} {item.attachmentCount === 1 ? 'file' : 'files'}</span>
                                )}
                                {item.uploadedAt && <span>• {formatDateTimeManila(item.uploadedAt)}</span>}
                            </div>
                            {item.uploaderName && (
                                <p className="truncate text-[10px] text-muted-foreground">By {item.uploaderName}</p>
                            )}
                            {item.scanStatus && (
                                <div className="pt-0.5">
                                    <Badge
                                        variant={
                                            item.scanStatus === 'clean'
                                                ? 'outline'
                                                : item.scanStatus === 'infected' || item.scanStatus === 'failed'
                                                  ? 'destructive'
                                                  : 'secondary'
                                        }
                                        className="h-4 px-1.5 text-[9px]"
                                    >
                                        Scan: {formatStatusLabel(item.scanStatus)}
                                    </Badge>
                                </div>
                            )}
                        </div>
                    ) : canUpload && !item.isSuperseded ? (
                        <button
                            type="button"
                            onClick={() => fileInputRef.current?.click()}
                            className="flex w-full flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 px-3 py-3 text-center transition hover:border-primary/60 hover:bg-muted/40"
                        >
                            <Upload className="mb-1 h-4 w-4 text-muted-foreground" />
                            <span className="text-[11px] font-medium text-foreground">
                                {isUploading ? 'Uploading...' : 'Click or drop file to upload'}
                            </span>
                            <span className="text-[10px] text-muted-foreground">PDF, JPG, PNG, DOCX, XLSX (max 10 MB)</span>
                        </button>
                    ) : (
                        <div className="rounded-lg border border-dashed border-border bg-muted/15 px-3 py-2.5 text-[11px] text-muted-foreground">
                            No document uploaded
                        </div>
                    )}

                    {uploadError && (
                        <div className="flex items-center justify-between gap-2 rounded-md border border-destructive/30 bg-destructive/10 px-2.5 py-1.5 text-[10px] text-destructive">
                            <span className="truncate">{uploadError}</span>
                            {canUpload && (
                                <button
                                    type="button"
                                    onClick={() => fileInputRef.current?.click()}
                                    className="inline-flex shrink-0 items-center gap-1 font-semibold underline"
                                >
                                    <RefreshCw className="h-2.5 w-2.5" />
                                    Retry
                                </button>
                            )}
                        </div>
                    )}
                </div>

                {/* Footer Actions */}
                <div className="mt-3 flex flex-wrap items-center justify-between gap-1.5 border-t border-border/70 pt-2.5">
                    <div className="flex flex-wrap items-center gap-1">
                        {hasDocument && onPreview && (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                className="h-7 gap-1 px-2 text-[11px]"
                                data-testid={item.previewTestId}
                                onClick={onPreview}
                            >
                                <Eye className="h-3 w-3" />
                                Preview
                            </Button>
                        )}
                        {hasDocument && item.downloadUrl && (
                            <a
                                href={item.downloadUrl}
                                className="inline-flex h-7 items-center gap-1 rounded-md border border-border bg-background px-2 text-[11px] font-medium hover:bg-muted"
                            >
                                <Download className="h-3 w-3" />
                                Download
                            </a>
                        )}
                        {canUpload && !item.isSuperseded && (
                            <Button
                                type="button"
                                size="sm"
                                variant={hasDocument ? 'ghost' : 'outline'}
                                className="h-7 gap-1 px-2 text-[11px]"
                                disabled={isUploading}
                                onClick={() => fileInputRef.current?.click()}
                            >
                                <Upload className="h-3 w-3" />
                                {isUploading ? '...' : hasDocument ? 'Replace' : 'Upload'}
                            </Button>
                        )}
                    </div>

                    <div className="flex items-center gap-1">
                        {canToggleApprovalRequired && onToggleApprovalRequired && !item.isSuperseded && (
                            <Button
                                type="button"
                                size="sm"
                                variant={item.isRequiredForApproval ? 'secondary' : 'outline'}
                                className={`h-7 gap-1 px-2 text-[10px] ${
                                    item.isRequiredForApproval
                                        ? 'border-amber-500/40 bg-amber-500/15 text-amber-800 hover:bg-amber-500/25 dark:text-amber-200'
                                        : ''
                                }`}
                                data-testid={`toggle-approval-req-${item.id}`}
                                onClick={() => onToggleApprovalRequired(!item.isRequiredForApproval)}
                            >
                                <CheckCircle2 className="h-3 w-3" />
                                {item.isRequiredForApproval ? 'Approval Req' : 'Require'}
                            </Button>
                        )}
                        {(hasRemarks || onSaveRemarks) && (
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                className="relative h-7 w-7 p-0"
                                title={hasRemarks ? `Remarks: ${item.remarks}` : 'Add remarks'}
                                aria-label="Remarks"
                                onClick={() => openRemarksFor(null)}
                            >
                                <MessageSquare className={`h-3.5 w-3.5 ${hasRemarks ? 'text-primary' : 'text-muted-foreground'}`} />
                                {hasRemarks && <span className="absolute top-1 right-1 h-1.5 w-1.5 rounded-full bg-primary" />}
                            </Button>
                        )}

                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button type="button" size="sm" variant="ghost" className="h-7 w-7 p-0" aria-label="More actions">
                                    <MoreVertical className="h-3.5 w-3.5" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-48 text-xs">
                                {canUpload && !item.isSuperseded && (
                                    <DropdownMenuItem onClick={() => fileInputRef.current?.click()}>
                                        <Upload className="mr-2 h-3.5 w-3.5" />
                                        {hasDocument ? 'Upload Replacement' : 'Upload Document'}
                                    </DropdownMenuItem>
                                )}
                                {hasDocument && onPreview && (
                                    <DropdownMenuItem onClick={onPreview}>
                                        <Eye className="mr-2 h-3.5 w-3.5" />
                                        View Version History
                                    </DropdownMenuItem>
                                )}
                                {(hasRemarks || onSaveRemarks) && (
                                    <DropdownMenuItem onClick={() => openRemarksFor(null)}>
                                        <MessageSquare className="mr-2 h-3.5 w-3.5" />
                                        {hasRemarks ? 'Edit Remarks' : 'Add Remarks'}
                                    </DropdownMenuItem>
                                )}
                                {item.fileExplorerUrl && (
                                    <DropdownMenuItem asChild>
                                        <Link href={item.fileExplorerUrl}>
                                            <FolderOpen className="mr-2 h-3.5 w-3.5" />
                                            Open in File Explorer
                                            <ExternalLink className="ml-auto h-3 w-3" />
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {canReview && !item.isSuperseded && onReviewStatus && (
                                    <>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem onClick={() => onReviewStatus('verified', item.remarks ?? '')}>
                                            <CheckCircle2 className="mr-2 h-3.5 w-3.5 text-emerald-600" />
                                            Verify
                                        </DropdownMenuItem>
                                        <DropdownMenuItem onClick={() => openRemarksFor('rejected')}>
                                            Reject
                                        </DropdownMenuItem>
                                        <DropdownMenuItem onClick={() => openRemarksFor('resubmission_required')}>
                                            Request Resubmission
                                        </DropdownMenuItem>
                                        <DropdownMenuItem onClick={() => onReviewStatus('not_applicable', item.remarks ?? '')}>
                                            Mark Not Applicable
                                        </DropdownMenuItem>
                                    </>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                <input
                    ref={fileInputRef}
                    type="file"
                    className="sr-only"
                    onChange={(e) => {
                        handleFilePicked(e.target.files?.[0]);
                        e.target.value = '';
                    }}
                />
            </div>

            {/* Compact Remarks Dialog */}
            <Dialog open={remarksDialogOpen} onOpenChange={setRemarksDialogOpen}>
                <DialogContent className="w-[95vw] max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {pendingReviewDecision
                                ? `${formatStatusLabel(pendingReviewDecision)} — ${item.code || item.title}`
                                : `Remarks — ${item.code || item.title}`}
                        </DialogTitle>
                        <DialogDescription>
                            {pendingReviewDecision
                                ? 'Provide review remarks explaining this decision.'
                                : 'View or update remarks for this document requirement.'}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-2">
                        <textarea
                            rows={3}
                            value={remarksDraft}
                            onChange={(e) => {
                                setRemarksDraft(e.target.value);
                                setRemarksValidationError(null);
                            }}
                            readOnly={!onSaveRemarks && !pendingReviewDecision}
                            placeholder="Enter remarks..."
                            className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                        />
                        {remarksValidationError && <p className="text-xs text-destructive">{remarksValidationError}</p>}
                    </div>
                    <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setRemarksDialogOpen(false)}>
                            Cancel
                        </Button>
                        {(onSaveRemarks || pendingReviewDecision) && (
                            <Button type="button" onClick={handleConfirmRemarks}>
                                Save
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
