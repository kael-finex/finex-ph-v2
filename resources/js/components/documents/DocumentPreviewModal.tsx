import { sanitizeDocumentHtml, assertBoundedOfficeArchive, MAX_PREVIEW_BYTES } from '@/lib/preview-security';
import {
    ChevronLeft,
    ChevronRight,
    Download,
    FileSpreadsheet,
    FileText,
    Image as ImageIcon,
    Info,
    Maximize2,
    Minimize2,
    PanelLeftClose,
    PanelLeftOpen,
    RotateCcw,
    RotateCw,
    Search,
    ShieldAlert,
    Upload,
    X,
    ZoomIn,
    ZoomOut,
} from 'lucide-react';
import * as mammoth from 'mammoth';
import * as pdfjsLib from 'pdfjs-dist';
import readXlsxFile, { type Sheet } from 'read-excel-file/browser';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila } from '@/lib/format';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
    'pdfjs-dist/build/pdf.worker.min.mjs',
    import.meta.url,
).toString();

export interface GalleryVersionItem {
    id: number;
    version_no: number;
    original_filename: string;
    mime_type: string;
    size_bytes: number;
    sha256_hash?: string | null;
    scan_status?: string | null;
    created_at?: string | null;
    uploaded_at?: string | null;
    uploader?: { id: number; name: string } | null;
}

export interface GalleryReviewItem {
    id: number;
    decision: string;
    remarks?: string | null;
    reviewed_at?: string | null;
    reviewer?: { id: number; name: string } | null;
}

export interface GalleryDocumentItem {
    documentId: number;
    checklistItemId?: number | null;
    referenceNo: string;
    title: string;
    requirementCode?: string | null;
    requirementName?: string | null;
    packGroup?: string | null;
    status: string;
    currentVersionNo: number;
    remarks?: string | null;
    versions: GalleryVersionItem[];
    reviews?: GalleryReviewItem[];
}

interface DocumentPreviewModalProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    items: GalleryDocumentItem[];
    initialDocumentId?: number | null;
    canReview?: boolean;
    canDownload?: boolean;
    onReviewDecision?: (item: GalleryDocumentItem, decision: 'verified' | 'rejected' | 'resubmission_required', remarks: string) => void;
    onUploadReplacement?: (item: GalleryDocumentItem, file: File, remarks: string) => void;
}

type FileCategory = 'image' | 'pdf' | 'docx' | 'spreadsheet' | 'text' | 'unsupported';

function detectCategory(mime: string, filename: string): FileCategory {
    const ext = filename.split('.').pop()?.toLowerCase() ?? '';
    if (mime.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'].includes(ext)) {
        return 'image';
    }
    if (mime === 'application/pdf' || ext === 'pdf') {
        return 'pdf';
    }
    if (
        mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        || ext === 'docx'
    ) {
        return 'docx';
    }
    if (
        mime === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        || mime === 'text/csv'
        || mime === 'application/csv'
        || ['xlsx', 'csv'].includes(ext)
    ) {
        return 'spreadsheet';
    }
    if (mime === 'text/plain' || ext === 'txt') {
        return 'text';
    }
    return 'unsupported';
}

function formatBytes(bytes: number): string {
    if (!bytes || bytes <= 0) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function parseCsvRows(text: string): string[][] {
    const rows: string[][] = [];
    let row: string[] = [];
    let cell = '';
    let inQuotes = false;
    let cells = 0;

    for (let i = 0; i < text.length; i++) {
        const ch = text[i];
        const next = text[i + 1];
        if (inQuotes) {
            if (ch === '"' && next === '"') {
                cell += '"';
                i++;
            } else if (ch === '"') {
                inQuotes = false;
            } else {
                cell += ch;
            }
        } else if (ch === '"') {
            inQuotes = true;
        } else if (ch === ',') {
            row.push(cell);
            if (++cells > 100000 || row.length > 256) throw new Error('CSV exceeds preview limits.');
            cell = '';
        } else if (ch === '\r' && next === '\n') {
            row.push(cell);
            if (++cells > 100000 || row.length > 256) throw new Error('CSV exceeds preview limits.');
            rows.push(row);
            if (rows.length > 10000) throw new Error('CSV exceeds preview row limit.');
            row = [];
            cell = '';
            i++;
        } else if (ch === '\n') {
            row.push(cell);
            if (++cells > 100000 || row.length > 256) throw new Error('CSV exceeds preview limits.');
            rows.push(row);
            if (rows.length > 10000) throw new Error('CSV exceeds preview row limit.');
            row = [];
            cell = '';
        } else {
            cell += ch;
        }
    }
    if (cell.length > 0 || row.length > 0) {
        row.push(cell);
            if (++cells > 100000 || row.length > 256) throw new Error('CSV exceeds preview limits.');
        rows.push(row);
            if (rows.length > 10000) throw new Error('CSV exceeds preview row limit.');
    }
    return rows;
}

function colLetter(idx: number): string {
    let s = '';
    let n = idx;
    while (n >= 0) {
        s = String.fromCharCode((n % 26) + 65) + s;
        n = Math.floor(n / 26) - 1;
    }
    return s;
}

export function DocumentPreviewModal({
    open,
    onOpenChange,
    items,
    initialDocumentId,
    canReview = false,
    canDownload = true,
    onReviewDecision,
    onUploadReplacement,
}: DocumentPreviewModalProps) {
    const [selectedDocId, setSelectedDocId] = useState<number | null>(initialDocumentId ?? items[0]?.documentId ?? null);
    const [selectedVersionId, setSelectedVersionId] = useState<number | null>(null);
    const [packFilter, setPackFilter] = useState<string>('all');
    const [typeFilter, setTypeFilter] = useState<string>('all');
    const [sidebarOpen, setSidebarOpen] = useState<boolean>(true);
    const [infoOpen, setInfoOpen] = useState<boolean>(false);
    const [fullscreen, setFullscreen] = useState<boolean>(false);
    const [remarksInput, setRemarksInput] = useState<string>('');

    // Preview payload state
    const [loading, setLoading] = useState<boolean>(false);
    const [errorMsg, setErrorMsg] = useState<string | null>(null);
    const [blobUrl, setBlobUrl] = useState<string | null>(null);
    const [textContent, setTextContent] = useState<string | null>(null);
    const [docxHtml, setDocxHtml] = useState<string | null>(null);

    // Image state
    const [zoom, setZoom] = useState<number>(1);
    const [rotation, setRotation] = useState<number>(0);

    // PDF state
    const [pdfDoc, setPdfDoc] = useState<pdfjsLib.PDFDocumentProxy | null>(null);
    const [pdfPage, setPdfPage] = useState<number>(1);
    const [pdfTotalPages, setPdfTotalPages] = useState<number>(0);
    const [pdfScale, setPdfScale] = useState<number>(1.2);
    const [pdfSearch, setPdfSearch] = useState<string>('');
    const [pdfSearchMatches, setPdfSearchMatches] = useState<number[]>([]);
    const pdfCanvasRef = useRef<HTMLCanvasElement | null>(null);

    // Spreadsheet state
    const [sheetNames, setSheetNames] = useState<string[]>([]);
    const [activeSheet, setActiveSheet] = useState<string>('');
    const [sheetRows, setSheetRows] = useState<string[][]>([]);
    const [sheetSearch, setSheetSearch] = useState<string>('');
    const [sheetPage, setSheetPage] = useState<number>(1);
    const [xlsxSheets, setXlsxSheets] = useState<Sheet[]>([]);

    const touchStartX = useRef<number | null>(null);

    useEffect(() => {
        if (open) {
            const target = initialDocumentId ?? items[0]?.documentId ?? null;
            setSelectedDocId(target);
            setSelectedVersionId(null);
            setZoom(1);
            setRotation(0);
        }
    }, [open, initialDocumentId, items]);

    const filteredItems = useMemo(() => {
        return items.filter((item) => {
            if (packFilter !== 'all' && (item.packGroup ?? 'other') !== packFilter) {
                return false;
            }
            if (typeFilter !== 'all') {
                const v = item.versions[0];
                const cat = detectCategory(v?.mime_type ?? '', v?.original_filename ?? '');
                if (cat !== typeFilter) return false;
            }
            return true;
        });
    }, [items, packFilter, typeFilter]);

    const currentIndex = useMemo(() => {
        const idx = filteredItems.findIndex((i) => i.documentId === selectedDocId);
        return idx >= 0 ? idx : 0;
    }, [filteredItems, selectedDocId]);

    const currentItem = filteredItems[currentIndex] ?? items.find((i) => i.documentId === selectedDocId) ?? null;

    const activeVersion: GalleryVersionItem | null = useMemo(() => {
        if (!currentItem) return null;
        if (selectedVersionId) {
            return currentItem.versions.find((v) => v.id === selectedVersionId) ?? currentItem.versions[0] ?? null;
        }
        return currentItem.versions[0] ?? null;
    }, [currentItem, selectedVersionId]);

    useEffect(() => {
        setRemarksInput(currentItem?.remarks ?? '');
    }, [currentItem?.documentId]);

    const category = activeVersion ? detectCategory(activeVersion.mime_type, activeVersion.original_filename) : 'unsupported';

    const goPrev = useCallback(() => {
        if (filteredItems.length <= 1) return;
        const nextIdx = (currentIndex - 1 + filteredItems.length) % filteredItems.length;
        setSelectedDocId(filteredItems[nextIdx].documentId);
        setSelectedVersionId(null);
    }, [filteredItems, currentIndex]);

    const goNext = useCallback(() => {
        if (filteredItems.length <= 1) return;
        const nextIdx = (currentIndex + 1) % filteredItems.length;
        setSelectedDocId(filteredItems[nextIdx].documentId);
        setSelectedVersionId(null);
    }, [filteredItems, currentIndex]);

    // Keyboard navigation (Left/Right arrows)
    useEffect(() => {
        if (!open) return;
        const onKey = (e: KeyboardEvent) => {
            const tag = (e.target as HTMLElement)?.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                goPrev();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                goNext();
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [open, goPrev, goNext]);

    // Load active version bytes on-demand with AbortController + cleanup
    useEffect(() => {
        if (!open || !currentItem || !activeVersion) return;

        let activeUrl: string | null = null;
        let pdfTask: pdfjsLib.PDFDocumentLoadingTask | null = null;
        const controller = new AbortController();

        setLoading(true);
        setErrorMsg(null);
        setBlobUrl(null);
        setTextContent(null);
        setDocxHtml(null);
        setPdfDoc(null);
        setPdfPage(1);
        setPdfTotalPages(0);
        setSheetNames([]);
        setSheetRows([]);
        setXlsxSheets([]);
        setZoom(1);
        setRotation(0);

        const url = `/workflows/documents/${currentItem.documentId}/preview?version_id=${activeVersion.id}`;

        (async () => {
            try {
                if (category === 'unsupported') {
                    setLoading(false);
                    return;
                }

                const resp = await fetch(url, { signal: controller.signal, credentials: 'same-origin' });
                if (!resp.ok) {
                    const txt = await resp.text().catch(() => '');
                    throw new Error(
                        resp.status === 403
                            ? 'Preview blocked by document security or scan policy.'
                            : txt || `Preview failed (HTTP ${resp.status}).`,
                    );
                }

                if (Number(resp.headers.get('Content-Length') || 0) > MAX_PREVIEW_BYTES) throw new Error('File exceeds preview size limit.');
                const buf = await resp.arrayBuffer();
                if (buf.byteLength > MAX_PREVIEW_BYTES) throw new Error('File exceeds preview size limit.');
                if (category === 'docx' || (category === 'spreadsheet' && activeVersion.original_filename.toLowerCase().endsWith('.xlsx'))) assertBoundedOfficeArchive(buf);
                if (controller.signal.aborted) return;

                if (category === 'image') {
                    const blob = new Blob([buf], { type: activeVersion.mime_type });
                    activeUrl = URL.createObjectURL(blob);
                    setBlobUrl(activeUrl);
                } else if (category === 'pdf') {
                    const task = pdfjsLib.getDocument({ data: new Uint8Array(buf), enableXfa: false });
                    pdfTask = task;
                    const loadedPdf = await task.promise;
                    if (loadedPdf.numPages > 100) { await task.destroy(); throw new Error('PDF exceeds 100-page preview limit.'); }
                    if (controller.signal.aborted) return;
                    setPdfDoc(loadedPdf);
                    setPdfTotalPages(loadedPdf.numPages);
                    setPdfPage(1);
                } else if (category === 'docx') {
                    const res = await mammoth.convertToHtml({ arrayBuffer: buf });
                    if (controller.signal.aborted) return;
                    setDocxHtml(sanitizeDocumentHtml(res.value));
                } else if (category === 'spreadsheet') {
                    const ext = activeVersion.original_filename.split('.').pop()?.toLowerCase() ?? '';
                    if (ext === 'csv' || activeVersion.mime_type.includes('csv')) {
                        const decoded = new TextDecoder('utf-8').decode(buf);
                        setSheetNames(['CSV']);
                        setActiveSheet('CSV');
                        setSheetRows(parseCsvRows(decoded));
                        setSheetPage(1);
                    } else {
                        const sheets = await readXlsxFile(buf);
                        if (sheets.length > 20 || sheets.reduce((n, sheet) => n + sheet.data.reduce((m, row) => m + row.length, 0), 0) > 100000) throw new Error('Spreadsheet exceeds preview limits.');
                        if (controller.signal.aborted) return;
                        setXlsxSheets(sheets);
                        const names = sheets.map((s) => s.sheet);
                        setSheetNames(names);
                        const first = sheets[0];
                        setActiveSheet(first?.sheet ?? 'Sheet1');
                        setSheetRows(
                            (first?.data ?? []).map((r) => r.map((c) => (c === null || c === undefined ? '' : String(c)))),
                        );
                        setSheetPage(1);
                    }
                } else if (category === 'text') {
                    setTextContent(new TextDecoder('utf-8').decode(buf));
                }
            } catch (err: any) {
                if (!controller.signal.aborted) {
                    setErrorMsg(err?.message ?? 'Unable to load preview.');
                }
            } finally {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            }
        })();

        return () => {
            controller.abort();
            void pdfTask?.destroy();
            if (activeUrl) {
                URL.revokeObjectURL(activeUrl);
            }
        };
    }, [open, currentItem?.documentId, activeVersion?.id, category]);

    // Render current PDF page to canvas
    useEffect(() => {
        if (!pdfDoc || !pdfCanvasRef.current) return;
        let cancelled = false;
        let renderTask: pdfjsLib.RenderTask | null = null;

        (async () => {
            const page = await pdfDoc.getPage(pdfPage);
            if (cancelled) return;
            const viewport = page.getViewport({ scale: pdfScale });
            const canvas = pdfCanvasRef.current;
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            canvas.height = viewport.height;
            canvas.width = viewport.width;
            renderTask = page.render({ canvasContext: ctx, viewport, canvas });
            await renderTask.promise.catch((error: Error) => { if (!cancelled) setErrorMsg(error.message); });
        })();

        return () => {
            cancelled = true;
            renderTask?.cancel();
        };
    }, [pdfDoc, pdfPage, pdfScale]);

    // Switch XLSX sheet
    const handleSheetChange = (sheetName: string) => {
        setActiveSheet(sheetName);
        setSheetPage(1);
        const found = xlsxSheets.find((s) => s.sheet === sheetName);
        if (!found) return;
        setSheetRows(found.data.map((r) => r.map((c) => (c === null || c === undefined ? '' : String(c)))));
    };

    // PDF text search
    const handlePdfSearch = async () => {
        if (!pdfDoc || !pdfSearch.trim()) {
            setPdfSearchMatches([]);
            return;
        }
        const q = pdfSearch.toLowerCase();
        const matches: number[] = [];
        for (let p = 1; p <= pdfDoc.numPages; p++) {
            const page = await pdfDoc.getPage(p);
            const content = await page.getTextContent();
            const text = content.items.map((it: any) => it.str ?? '').join(' ').toLowerCase();
            if (text.includes(q)) {
                matches.push(p);
            }
        }
        setPdfSearchMatches(matches);
        if (matches.length > 0) {
            setPdfPage(matches[0]);
        }
    };

    const filteredSheetRows = useMemo(() => {
        if (!sheetSearch.trim()) return sheetRows;
        const q = sheetSearch.toLowerCase();
        return sheetRows.filter((r) => r.some((c) => c.toLowerCase().includes(q)));
    }, [sheetRows, sheetSearch]);

    const SHEET_PAGE_SIZE = 100;
    const totalSheetPages = Math.max(1, Math.ceil(filteredSheetRows.length / SHEET_PAGE_SIZE));
    const pagedSheetRows = filteredSheetRows.slice((sheetPage - 1) * SHEET_PAGE_SIZE, sheetPage * SHEET_PAGE_SIZE);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className={
                    fullscreen
                        ? 'fixed inset-0 top-0 left-0 flex h-dvh w-screen max-w-none translate-x-0 translate-y-0 flex-col gap-0 rounded-none p-0 [&>button.absolute]:hidden'
                        : 'flex h-[92dvh] w-[95vw] max-w-[95vw] flex-col gap-0 overflow-hidden p-0 sm:max-w-[95vw] [&>button.absolute]:hidden'
                }
                data-testid="document-preview-modal"
            >
                <DialogTitle className="sr-only">
                    {currentItem?.title ?? 'Document Preview'}
                </DialogTitle>

                {/* Header */}
                <div className="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b bg-card px-4 py-2.5 text-xs">
                    <div className="flex min-w-0 items-center gap-2">
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            className="h-7 w-7"
                            onClick={() => setSidebarOpen((v) => !v)}
                            aria-label="Toggle file gallery"
                        >
                            {sidebarOpen ? <PanelLeftClose className="h-4 w-4" /> : <PanelLeftOpen className="h-4 w-4" />}
                        </Button>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-1.5">
                                {currentItem?.requirementCode && (
                                    <span className="font-mono text-[11px] font-semibold text-primary">
                                        {currentItem.requirementCode}
                                    </span>
                                )}
                                <span className="truncate font-semibold text-foreground">
                                    {currentItem?.requirementName ?? currentItem?.title ?? 'Document'}
                                </span>
                                {activeVersion && (
                                    <Badge variant="outline" className="font-mono text-[10px]">
                                        v{activeVersion.version_no}
                                    </Badge>
                                )}
                                {currentItem && (
                                    <Badge variant={currentItem.status === 'verified' ? 'default' : 'secondary'} className="text-[10px] capitalize">
                                        {currentItem.status.replace(/_/g, ' ')}
                                    </Badge>
                                )}
                                {activeVersion?.scan_status && (
                                    <Badge
                                        variant={activeVersion.scan_status === 'clean' ? 'outline' : 'destructive'}
                                        className="text-[10px]"
                                    >
                                        Scan: {activeVersion.scan_status}
                                    </Badge>
                                )}
                            </div>
                            <p className="truncate text-[11px] text-muted-foreground">
                                {activeVersion?.original_filename ?? currentItem?.referenceNo}
                                {activeVersion ? ` • ${activeVersion.mime_type} • ${formatBytes(activeVersion.size_bytes)}` : ''}
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-1.5">
                        {canDownload && currentItem && activeVersion && (
                            <Button asChild size="sm" variant="outline" className="h-7 gap-1 text-xs">
                                <a href={`/workflows/documents/${currentItem.documentId}/download?version_id=${activeVersion.id}`}>
                                    <Download className="h-3.5 w-3.5" /> Download
                                </a>
                            </Button>
                        )}
                        <Button
                            type="button"
                            size="sm"
                            variant={infoOpen ? 'secondary' : 'outline'}
                            className="h-7 gap-1 text-xs"
                            onClick={() => setInfoOpen((v) => !v)}
                        >
                            <Info className="h-3.5 w-3.5" /> Details
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            className="h-7 w-7"
                            onClick={() => setFullscreen((v) => !v)}
                            aria-label="Toggle fullscreen"
                        >
                            {fullscreen ? <Minimize2 className="h-4 w-4" /> : <Maximize2 className="h-4 w-4" />}
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            className="h-7 w-7"
                            onClick={() => onOpenChange(false)}
                            aria-label="Close preview"
                        >
                            <X className="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                {/* Body */}
                <div className="flex min-h-0 flex-1 overflow-hidden">
                    {/* Left Gallery Sidebar */}
                    {sidebarOpen && (
                        <aside className="flex w-64 shrink-0 flex-col border-r bg-muted/20">
                            <div className="space-y-1.5 border-b p-2.5">
                                <select
                                    aria-label="Filter by pack"
                                    value={packFilter}
                                    onChange={(e) => setPackFilter(e.target.value)}
                                    className="h-7 w-full rounded-md border border-input bg-background px-2 text-[11px]"
                                >
                                    <option value="all">All Packs ({items.length})</option>
                                    <option value="endorsement">Endorsement Pack</option>
                                    <option value="completion">Completion Pack</option>
                                    <option value="industry_proposed">Industry-Specific</option>
                                    <option value="contract">Contracts &amp; Other</option>
                                </select>
                                <select
                                    aria-label="Filter by file type"
                                    value={typeFilter}
                                    onChange={(e) => setTypeFilter(e.target.value)}
                                    className="h-7 w-full rounded-md border border-input bg-background px-2 text-[11px]"
                                >
                                    <option value="all">All File Types</option>
                                    <option value="image">Images</option>
                                    <option value="pdf">PDF</option>
                                    <option value="docx">Word (DOCX)</option>
                                    <option value="spreadsheet">Spreadsheets (XLSX/CSV)</option>
                                    <option value="text">Text</option>
                                </select>
                            </div>
                            <div className="min-h-0 flex-1 space-y-1 overflow-y-auto p-2">
                                {filteredItems.map((item) => {
                                    const v = item.versions[0];
                                    const cat = detectCategory(v?.mime_type ?? '', v?.original_filename ?? '');
                                    const isSelected = item.documentId === currentItem?.documentId;
                                    return (
                                        <button
                                            key={item.documentId}
                                            type="button"
                                            onClick={() => {
                                                setSelectedDocId(item.documentId);
                                                setSelectedVersionId(null);
                                            }}
                                            className={`flex w-full items-start gap-2 rounded-lg border p-2 text-left text-xs transition ${
                                                isSelected
                                                    ? 'border-primary bg-primary/10'
                                                    : 'border-transparent hover:border-border hover:bg-muted/50'
                                            }`}
                                        >
                                            <div className="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded bg-muted">
                                                {cat === 'image' ? (
                                                    <ImageIcon className="h-4 w-4 text-primary" />
                                                ) : cat === 'spreadsheet' ? (
                                                    <FileSpreadsheet className="h-4 w-4 text-emerald-600" />
                                                ) : (
                                                    <FileText className="h-4 w-4 text-muted-foreground" />
                                                )}
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate font-medium text-foreground">
                                                    {v?.original_filename ?? item.title}
                                                </p>
                                                <p className="truncate text-[10px] text-muted-foreground">
                                                    {item.requirementCode ? `${item.requirementCode} • ` : ''}
                                                    v{item.currentVersionNo} • {item.status.replace(/_/g, ' ')}
                                                </p>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        </aside>
                    )}

                    {/* Main Preview Canvas */}
                    <div
                        className="relative flex min-w-0 flex-1 flex-col overflow-hidden bg-muted/10"
                        onTouchStart={(e) => {
                            touchStartX.current = e.touches[0]?.clientX ?? null;
                        }}
                        onTouchEnd={(e) => {
                            if (touchStartX.current === null) return;
                            const dx = (e.changedTouches[0]?.clientX ?? 0) - touchStartX.current;
                            touchStartX.current = null;
                            if (dx > 60) goPrev();
                            else if (dx < -60) goNext();
                        }}
                    >
                        {/* Format-Specific Controls Bar */}
                        {category === 'image' && blobUrl && (
                            <div className="flex shrink-0 flex-wrap items-center justify-center gap-1.5 border-b bg-background/80 px-3 py-1.5 text-xs">
                                <Button size="sm" variant="outline" className="h-7 px-2" onClick={() => setZoom((z) => Math.max(0.25, z - 0.25))} aria-label="Zoom out"><ZoomOut className="h-3.5 w-3.5" /></Button>
                                <span className="font-mono text-[11px]">{Math.round(zoom * 100)}%</span>
                                <Button size="sm" variant="outline" className="h-7 px-2" onClick={() => setZoom((z) => Math.min(4, z + 0.25))} aria-label="Zoom in"><ZoomIn className="h-3.5 w-3.5" /></Button>
                                <Button size="sm" variant="outline" className="h-7 px-2 text-[11px]" onClick={() => setZoom(1)}>Fit / Actual</Button>
                                <Button size="sm" variant="outline" className="h-7 px-2" onClick={() => setRotation((r) => r - 90)} aria-label="Rotate counterclockwise"><RotateCcw className="h-3.5 w-3.5" /></Button>
                                <Button size="sm" variant="outline" className="h-7 px-2" onClick={() => setRotation((r) => r + 90)} aria-label="Rotate clockwise"><RotateCw className="h-3.5 w-3.5" /></Button>
                                <Button size="sm" variant="ghost" className="h-7 px-2 text-[11px]" onClick={() => { setZoom(1); setRotation(0); }}>Reset</Button>
                            </div>
                        )}

                        {category === 'pdf' && pdfDoc && (
                            <div className="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b bg-background/80 px-3 py-1.5 text-xs">
                                <div className="flex items-center gap-1.5">
                                    <Button size="sm" variant="outline" className="h-7 px-2" disabled={pdfPage <= 1} onClick={() => setPdfPage((p) => Math.max(1, p - 1))}>Prev Page</Button>
                                    <Input
                                        type="number"
                                        min={1}
                                        max={pdfTotalPages}
                                        value={pdfPage}
                                        onChange={(e) => {
                                            const n = Number(e.target.value);
                                            if (n >= 1 && n <= pdfTotalPages) setPdfPage(n);
                                        }}
                                        className="h-7 w-14 text-center text-xs"
                                    />
                                    <span className="text-[11px] text-muted-foreground">/ {pdfTotalPages}</span>
                                    <Button size="sm" variant="outline" className="h-7 px-2" disabled={pdfPage >= pdfTotalPages} onClick={() => setPdfPage((p) => Math.min(pdfTotalPages, p + 1))}>Next Page</Button>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <Button size="sm" variant="outline" className="h-7 px-2" onClick={() => setPdfScale((s) => Math.max(0.5, s - 0.2))}><ZoomOut className="h-3.5 w-3.5" /></Button>
                                    <span className="font-mono text-[11px]">{Math.round(pdfScale * 100)}%</span>
                                    <Button size="sm" variant="outline" className="h-7 px-2" onClick={() => setPdfScale((s) => Math.min(3, s + 0.2))}><ZoomIn className="h-3.5 w-3.5" /></Button>
                                    <Input
                                        value={pdfSearch}
                                        onChange={(e) => setPdfSearch(e.target.value)}
                                        placeholder="Search PDF..."
                                        className="h-7 w-32 text-xs"
                                    />
                                    <Button size="sm" variant="outline" className="h-7 px-2" onClick={handlePdfSearch} aria-label="Search PDF"><Search className="h-3.5 w-3.5" /></Button>
                                    {pdfSearchMatches.length > 0 && (
                                        <span className="text-[10px] text-primary">Pages: {pdfSearchMatches.join(', ')}</span>
                                    )}
                                </div>
                            </div>
                        )}

                        {category === 'spreadsheet' && sheetNames.length > 0 && (
                            <div className="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b bg-background/80 px-3 py-1.5 text-xs">
                                <div className="flex flex-wrap items-center gap-1">
                                    {sheetNames.map((name) => (
                                        <Button
                                            key={name}
                                            size="sm"
                                            variant={activeSheet === name ? 'secondary' : 'ghost'}
                                            className="h-7 px-2 text-xs"
                                            onClick={() => handleSheetChange(name)}
                                        >
                                            {name}
                                        </Button>
                                    ))}
                                </div>
                                <div className="flex items-center gap-2">
                                    <Input
                                        value={sheetSearch}
                                        onChange={(e) => { setSheetSearch(e.target.value); setSheetPage(1); }}
                                        placeholder="Filter rows..."
                                        className="h-7 w-40 text-xs"
                                    />
                                    {totalSheetPages > 1 && (
                                        <div className="flex items-center gap-1 text-[11px]">
                                            <Button size="sm" variant="outline" className="h-6 px-2" disabled={sheetPage <= 1} onClick={() => setSheetPage((p) => p - 1)}>Prev</Button>
                                            <span>{sheetPage}/{totalSheetPages}</span>
                                            <Button size="sm" variant="outline" className="h-6 px-2" disabled={sheetPage >= totalSheetPages} onClick={() => setSheetPage((p) => p + 1)}>Next</Button>
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}

                        {/* Viewport */}
                        <div className="flex min-h-0 flex-1 items-center justify-center overflow-auto p-4">
                            {loading ? (
                                <p className="text-xs text-muted-foreground">Loading secure preview...</p>
                            ) : errorMsg ? (
                                <div className="max-w-md space-y-2 rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-center text-xs text-destructive">
                                    <ShieldAlert className="mx-auto h-6 w-6" />
                                    <p className="font-semibold">Preview Unavailable</p>
                                    <p>{errorMsg}</p>
                                </div>
                            ) : !currentItem || !activeVersion ? (
                                <p className="text-xs text-muted-foreground">No uploaded documents in this gallery.</p>
                            ) : category === 'image' && blobUrl ? (
                                <img
                                    src={blobUrl}
                                    alt={activeVersion.original_filename}
                                    style={{ transform: `scale(${zoom}) rotate(${rotation}deg)` }}
                                    className="max-h-full max-w-full object-contain transition-transform"
                                />
                            ) : category === 'pdf' && pdfDoc ? (
                                <canvas ref={pdfCanvasRef} className="rounded border bg-white shadow-md" />
                            ) : category === 'docx' && docxHtml !== null ? (
                                <div
                                    className="prose prose-sm dark:prose-invert h-full w-full max-w-3xl overflow-y-auto rounded-lg border bg-card p-6 text-foreground shadow-xs"
                                    dangerouslySetInnerHTML={{ __html: docxHtml }}
                                />
                            ) : category === 'spreadsheet' && sheetRows.length > 0 ? (
                                <div className="h-full w-full overflow-auto rounded border bg-card">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="sticky top-0 bg-muted">
                                            <tr>
                                                <th className="w-10 border px-2 py-1 text-center font-mono text-muted-foreground">#</th>
                                                {Array.from({ length: Math.max(...pagedSheetRows.map((r) => r.length), 1) }).map((_, ci) => (
                                                    <th key={ci} className="border px-2 py-1 font-mono text-muted-foreground">{colLetter(ci)}</th>
                                                ))}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {pagedSheetRows.map((row, ri) => (
                                                <tr key={ri} className="hover:bg-muted/30">
                                                    <td className="border bg-muted/30 px-2 py-1 text-center font-mono text-muted-foreground">
                                                        {(sheetPage - 1) * SHEET_PAGE_SIZE + ri + 1}
                                                    </td>
                                                    {row.map((cell, ci) => (
                                                        <td key={ci} className="max-w-xs truncate border px-2 py-1 font-mono">
                                                            {cell}
                                                        </td>
                                                    ))}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            ) : category === 'text' && textContent !== null ? (
                                <pre className="h-full w-full overflow-auto rounded border bg-card p-4 font-mono text-xs whitespace-pre-wrap text-foreground">
                                    {textContent}
                                </pre>
                            ) : (
                                <div className="max-w-md space-y-2 rounded-lg border bg-card p-5 text-center text-xs">
                                    <FileText className="mx-auto h-8 w-8 text-muted-foreground" />
                                    <p className="font-semibold">Inline preview is not supported for this file format</p>
                                    <p className="text-muted-foreground">
                                        {activeVersion.original_filename} ({activeVersion.mime_type}).
                                        Legacy Office formats (.doc, .ppt, .pptx) require server-side LibreOffice conversion (unavailable in this environment).
                                    </p>
                                    {canDownload && (
                                        <Button asChild size="sm" variant="outline">
                                            <a href={`/workflows/documents/${currentItem.documentId}/download?version_id=${activeVersion.id}`}>
                                                Download File
                                            </a>
                                        </Button>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Right Metadata & Review Panel */}
                    {infoOpen && currentItem && (
                        <aside className="w-72 shrink-0 space-y-4 overflow-y-auto border-l bg-card p-3.5 text-xs">
                            <div className="space-y-1">
                                <p className="font-semibold">Document Metadata</p>
                                <p className="text-muted-foreground">Ref: <span className="font-mono">{currentItem.referenceNo}</span></p>
                                <p className="text-muted-foreground">Pack: {currentItem.packGroup ?? 'General'}</p>
                                <p className="text-muted-foreground">Uploaded By: {activeVersion?.uploader?.name ?? 'System'}</p>
                                <p className="text-muted-foreground">Uploaded At: {formatDateTimeManila(activeVersion?.uploaded_at ?? activeVersion?.created_at)}</p>
                                {activeVersion?.sha256_hash && (
                                    <p className="break-all font-mono text-[10px] text-muted-foreground">SHA-256: {activeVersion.sha256_hash}</p>
                                )}
                            </div>

                            <div className="space-y-1.5 border-t pt-3">
                                <p className="font-semibold">Version History ({currentItem.versions.length})</p>
                                {currentItem.versions.map((v) => (
                                    <button
                                        key={v.id}
                                        type="button"
                                        onClick={() => setSelectedVersionId(v.id)}
                                        className={`flex w-full items-center justify-between rounded border px-2 py-1.5 text-left text-[11px] ${
                                            activeVersion?.id === v.id ? 'border-primary bg-primary/10' : 'hover:bg-muted/50'
                                        }`}
                                    >
                                        <span className="truncate font-mono">v{v.version_no}: {v.original_filename}</span>
                                        <span className="shrink-0 text-[10px] text-muted-foreground">{v.scan_status}</span>
                                    </button>
                                ))}
                            </div>

                            {(canReview || onUploadReplacement) && (
                                <div className="space-y-2 border-t pt-3">
                                    <p className="font-semibold">Review &amp; Replacement</p>
                                    <Input
                                        value={remarksInput}
                                        onChange={(e) => setRemarksInput(e.target.value)}
                                        placeholder="Review remarks..."
                                        className="h-8 text-xs"
                                    />
                                    {canReview && onReviewDecision && (
                                        <div className="grid grid-cols-3 gap-1">
                                            <Button size="sm" className="h-7 text-[11px]" onClick={() => onReviewDecision(currentItem, 'verified', remarksInput)}>Verify</Button>
                                            <Button size="sm" variant="destructive" className="h-7 text-[11px]" onClick={() => onReviewDecision(currentItem, 'rejected', remarksInput)}>Reject</Button>
                                            <Button size="sm" variant="outline" className="h-7 text-[11px]" onClick={() => onReviewDecision(currentItem, 'resubmission_required', remarksInput)}>Resubmit</Button>
                                        </div>
                                    )}
                                    {onUploadReplacement && (
                                        <label className="flex h-8 w-full cursor-pointer items-center justify-center gap-1.5 rounded-md border border-input bg-background text-xs hover:bg-muted">
                                            <Upload className="h-3.5 w-3.5" />
                                            <span>Upload Replacement</span>
                                            <input
                                                type="file"
                                                className="hidden"
                                                onChange={(e) => {
                                                    const f = e.target.files?.[0];
                                                    if (f) onUploadReplacement(currentItem, f, remarksInput);
                                                }}
                                            />
                                        </label>
                                    )}
                                </div>
                            )}
                        </aside>
                    )}
                </div>

                {/* Bottom Navigation Bar */}
                <div className="flex shrink-0 items-center justify-between border-t bg-card px-4 py-2 text-xs">
                    <Button type="button" size="sm" variant="outline" className="h-7 gap-1" disabled={filteredItems.length <= 1} onClick={goPrev}>
                        <ChevronLeft className="h-3.5 w-3.5" /> Previous File
                    </Button>
                    <span className="font-mono text-[11px] text-muted-foreground">
                        {filteredItems.length > 0 ? `${currentIndex + 1} of ${filteredItems.length}` : '0 of 0'}
                    </span>
                    <Button type="button" size="sm" variant="outline" className="h-7 gap-1" disabled={filteredItems.length <= 1} onClick={goNext}>
                        Next File <ChevronRight className="h-3.5 w-3.5" />
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
