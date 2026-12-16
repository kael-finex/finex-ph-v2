# Document Preview and Gallery Specification

**Component:** `resources/js/components/documents/DocumentPreviewModal.tsx`  
**Backend Endpoints:**
- `GET /workflows/documents/{document}/preview?version_id={id}` (`DocumentController::preview`)
- `GET /workflows/documents/{document}/download?version_id={id}` (`DocumentController::download`)
- `GET /workflows/documents/{document}/meta` (`DocumentController::meta`)

## Supported Formats & Renderers
| Format | Renderer | Security & Behavior |
|---|---|---|
| Images (`jpg`, `jpeg`, `png`, `webp`, `gif`, `bmp`) | Blob URL `<img>` | Zoom (`25%`–`400%`), Rotate (`90°`), Fit/Reset; original MinIO object untouched |
| PDF (`pdf`) | `pdfjs-dist` (`pdf.worker.min.mjs` local) | Canvas page render, page input, zoom, text search; separate from gallery navigation |
| Word (`docx`) | `mammoth` | Client-side read-only HTML conversion; zero external viewer URLs |
| Spreadsheets (`xlsx`, `csv`) | `read-excel-file/browser` + RFC-4180 CSV parser | Multi-sheet selector, row numbers, column letters, search, `100`-row pagination; formulas inert |
| Text (`txt`) | `<pre>` read-only | Never executes HTML/JS/PHP |
| Legacy Office (`.doc`, `.ppt`, `.pptx`) | **ENVIRONMENT BLOCKED** | LibreOffice (`soffice`) unavailable on Windows host; displays metadata + authorized Download fallback |

## Security & Privacy
- Every preview, download, and metadata request enforces `DocumentAuthorizationService::authorizeDocument()` and `PrivateDocumentService::assertScanAllowsOperation()`.
- `quarantined`, `scan_failed`, and `pending` files are always blocked (`403`); `scanner_unavailable` fails closed when `DOCUMENTS_ALLOW_UNSCANNED_DEV=false` or `APP_ENV=production`.
- Blob URLs are revoked on file switch and modal close; in-flight fetches abort via `AbortController`.


## Phase 8.3.2 implementation update (2026-12-16)

Mammoth output is sanitized using DOMPurify formatting-only policy. DOCX images, external resources, links/styles/URI attributes and active markup are stripped. File/HTML/ZIP/PDF/workbook/CSV bounds apply with cancellation. Historical content must use matching authorized versions and clean scan state. Full-format browser feature preservation is not yet independently accepted. See [[Phase 8.3.2 Document Security Report]].
