---
doc_id: DOC-REG-NFR-001
title: Non-Functional Requirements
tags: [finex, phase-1, nfr]
status: active
version: 1.0
---

# Non-Functional Requirements

| NFR ID | Category | Requirement | Verification Status |
|---|---|---|---|
| NFR-0001 | Security | Enforce multi-layer backend authorization (RBAC, department, record, field, document, workflow transition, and WebSocket channel). | PROPOSED |
| NFR-0002 | Security | Enforce maker-checker and segregation of duties (e.g., dual-signature deposit request, no self-approval). | SOURCE-EXTRACTED / PROPOSED |
| NFR-0003 | Financial Integrity | Wrap all financial mutations (disbursement, payments, penalties, fees, reversals) in atomic DB transactions with idempotency keys. | PROPOSED |
| NFR-0004 | Auditability | Maintain immutable audit logs for auth, permissions, workflow transitions, approvals, document access, exports, and financial events. | PROPOSED |
| NFR-0005 | Privacy | Protect PII, geo-tagged location evidence, and sensitive cheque/financial data via classification, masking, and private storage. | PROPOSED |
| NFR-0006 | Reliability | Ensure scheduled jobs (reminders, AR cycles, extension lapses, SLA checks) are idempotent; RDB remains source of truth over WebSockets. | PROPOSED |
| NFR-0007 | Versioning | Active workflow instances must retain their bound workflow version when workflow definitions are updated. | PROPOSED |
| NFR-0008 | Availability / DR | Automated encrypted DB and document backups with tested restore procedures. *(RPO/RTO/retention: PENDING VERIFICATION)* | PENDING VERIFICATION |

## Related
- [[Home]]
- [[Preliminary Security Requirements]]
- [[Financial Data Integrity Requirements]]
- [[Open Questions Register]]
