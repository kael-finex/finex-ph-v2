---
doc_id: DOC-P2-DB-PHY
title: Proposed Physical Data Model
tags: [finex, phase-2, database, physical-model]
status: proposed
version: 1.0
---

# Proposed Physical Data Model

- **Target Engine:** MariaDB `11.8.10` (dev) / MariaDB `11.8` or Oracle MySQL `8.4` (prod pending `Q-0058`), `InnoDB`, `utf8mb4` / `utf8mb4_unicode_ci`.
- **Identifier Strategy:** `BIGINT UNSIGNED AUTO_INCREMENT` internal primary keys + `CHAR(36)` / `UUID` external public reference (`uuid`) on business-facing entities to prevent IDOR enumeration while keeping clustered InnoDB indexes fast.
- **Monetary Precision:** Fixed-precision `DECIMAL(15,2)` for currency amounts (principal, fees, penalties, cheque amounts, payments) and `DECIMAL(19,4)` for intermediate rates/ratios where needed. **Never use `FLOAT` or `DOUBLE` for money.**
- **Concurrency & Idempotency:** Unique `idempotency_key` (`VARCHAR(100)`) on `disbursements`, `payments`, `extension_fees`, and `deposit_requests`; pessimistic row locking (`SELECT ... FOR UPDATE`) on disbursement, cheque status, and payment allocation.
- **Soft Deletes vs. Immutable Ledger:** Financial, approval, workflow history, and audit tables **forbid** `DELETE` / soft-delete; reversals create compensating entries.

## Related
- [[Logical Data Model]]
- [[Database Schema Specification]]
- [[Database Indexing Strategy]]
