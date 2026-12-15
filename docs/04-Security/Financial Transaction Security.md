---
doc_id: DOC-SEC-FIN-001
title: Financial Transaction Security
tags: [finex, phase-1, security, finance]
status: proposed
version: 1.0
---

# Financial Transaction Security

- **Atomic Transactions:** Every disbursement, extension fee, penalty settlement, and payment allocation executes inside `DB::transaction()`.
- **Idempotency:** Unique idempotency keys prevent duplicate disbursements or duplicate payment postings on retries.
- **Maker-Checker & Reversals:** Require independent approval for disbursements (`STEP-0027`) and dual signatures for deposit requests (`STEP-0042`); use audited reversals instead of silent deletes.

## Related
- [[Financial Data Integrity Requirements]]
- [[Maker-Checker Requirements]]
