---
doc_id: DOC-P4-DOC-IMP
title: Document Management Implementation
tags: [finex, phase-4, documents, security]
status: active
version: 1.0
---

# Document Management Implementation

- **Service:** `App\Domain\Documents\PrivateDocumentService`.
- **Security:** Rejects forbidden executable extensions (`.php`, `.exe`, `.bat`, `.ps1`, `.sh`, `.js`, `.html`, `.svg`), validates actual MIME type and max size against `document_types`, stores files under `storage/app/private/finex-docs/quarantine/YYYY/MM` with UUID filenames, computes SHA-256 hashes, and records `DocumentAccessLog` on authorized streaming downloads.
- **Malware Boundary:** No ClamAV daemon is installed on local Windows; `scan_status` is explicitly recorded as `scanner_unavailable` (never falsely marked `clean`).
- **Versioning & Review:** Verified historical documents cannot be overwritten directly; `WorkflowTransitionService` blocks transitions when `requires_all_mandatory_docs` is set and required document types are not `verified`.

## Related
- [[Document Storage Architecture]]
- [[Phase 4 Security Test Report]]
