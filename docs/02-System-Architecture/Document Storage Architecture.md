---
doc_id: DOC-P2-DOC-STR
title: Document Storage Architecture
tags: [finex, phase-2, architecture, documents, storage]
status: proposed
version: 1.0
---

# Document Storage Architecture

- **Private Storage Disk:** Store all loan, CI, geo-tagged, signed, and notarized files in `storage/app/private/finex-docs/` (or encrypted private S3-compatible bucket in production)—**never** in `public/` or `storage/app/public/`.
- **Versioning & Integrity:** Every upload creates an immutable `document_versions` row with `version_no`, `mime_type`, `size_bytes`, and `sha256_hash` (`CHAR(64)`).
- **Upload Validation & Malware Strategy:** Validate extension + server-side MIME sniffing + max file size in FormRequest; route uploads through a `quarantine` stage for ClamAV/scanner verification before promoting to `active` (`SEC-0005`).
- **Authorized Downloads & Audit:** Stream files via signed/authorized Laravel controller (`ApplicationDocumentPolicy::download`), logging actor, IP, and timestamp in `audit_logs`.
- **Physical Custody & Retention:** Track `CRAM` (`STEP-0004`) and archive storage (`STEP-0032`) in `physical_file_locations` and `physical_file_movements`. Retention & controlled disposal await `Q-0053`.

## Related
- [[Document Security Requirements]]
- [[Document Requirements Matrix]]
- [[Database Schema Specification]]
