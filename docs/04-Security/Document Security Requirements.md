---
doc_id: DOC-SEC-DOC-001
title: Document Security Requirements
tags: [finex, phase-1, security, documents]
status: proposed
version: 1.0
---

# Document Security Requirements

- Store all uploaded loan, CI, geo-tagged, and notarized documents on **private non-public disks** (never directly under `public/`).
- Enforce backend policy checks on every preview/download/export; log all document accesses in the immutable audit trail.
- Validate MIME types, file extensions, size limits, and apply malware scanning strategy before persistence.

## Related
- [[Document Requirements Matrix]]
- [[Data Classification]]
