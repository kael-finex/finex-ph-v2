---
doc_id: DOC-SEC-MTX-001
title: Security Requirements Matrix
tags: [finex, phase-1, security, matrix]
status: proposed
version: 1.0
---

# Security Requirements Matrix

| Workflow / Area | Key Risks | Required Controls (`SEC-*`) | Verification |
|---|---|---|---|
| BP-001 Intake & CI | PII / geo-tagged photo exposure | `SEC-0004`, `SEC-0007` (Restricted CI & location privacy) | PROPOSED |
| BP-001 AML & CRECOM | Bypassing compliance / self-approval | `SEC-0004`, `SEC-0009` (Mandatory gates, immutable audit) | SOURCE / PROPOSED |
| BP-001 Disbursement | Duplicate or unauthorized release | `SEC-0006`, `SEC-0009` (Atomic tx, idempotency, maker-checker) | PROPOSED |
| BP-002 Deposit Request | Single-actor cheque manipulation | `SEC-0004`, `SEC-0006` (Dual-signature 2 distinct users) | SOURCE-EXTRACTED |
| BP-003 Extensions | Unauthorized fee waiver / late override | `SEC-0004`, `SEC-0006`, `SEC-0009` | SOURCE / PROPOSED |
| BP-004 Post-Due / Legal | Unlawful collection / premature legal | `SEC-0007`, `SEC-0009` (Privacy, Compliance-validated comms) | SOURCE / PROPOSED |
| Real-Time (Reverb) | Cross-dept data leakage | `SEC-0008` (Private channel auth, minimal payload) | PROPOSED |

## Related
- [[Preliminary Security Requirements]]
- [[Preliminary Permission Matrix]]
