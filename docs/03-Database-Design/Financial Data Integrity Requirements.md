---
doc_id: DOC-DATA-FIN-001
title: Financial Data Integrity Requirements
tags: [finex, phase-1, data-integrity, finance]
status: proposed
version: 1.0
---

# Financial Data Integrity Requirements

- **DATA-0001 (Atomic Transactions):** Wrap disbursements, fee settlements, payment allocations, penalty clearances, and reversals in atomic DB transactions.
- **DATA-0002 (Idempotency):** Enforce unique idempotency keys on all financial mutations to prevent duplicate disbursements or payments.
- **DATA-0003 (Immutable Ledger & Reversals):** Never silently delete financial records; use explicit, audited reversal entries.
- **DATA-0004 (Lifecycle Separation):** Maintain independent status machines for `Loan Application` (CAD closeout) vs. `Loan`, `Repayment`, and `Collection` lifecycles (`RULE-0010`).

## Related
- [[Financial Transaction Security]]
- [[Conceptual Data Model]]
