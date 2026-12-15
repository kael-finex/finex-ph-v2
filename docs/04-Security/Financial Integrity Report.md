---
title: Financial Integrity Report
tags: [finex, phase-6, financial-integrity]
date: 2026-12-15
---

# Financial Integrity Report

1. **Fixed-Precision Arithmetic:** All monetary columns use `decimal(15, 2)` and domain services (`LoanComputationService`, `LoanServicingService`, `AccountingGovernanceService`) compute in integer centavos.
2. **LCPS Reconciliation:** Reconciled uploaded `2,000,000.00` sample to the exact centavo (`100,000.00` processing fee, `8,630.14` DST, `11,369.86` insurance, `1,880,000.00` net proceeds, `487,666.67` total interest, `2,487,666.67` total payable).
3. **Maker-Checker & Idempotency:** Disbursements block self-approval and unapproved release; payment receipts and journal entries enforce unique `idempotency_key` deduplication inside `DB::transaction()`.
4. **Double-Entry Invariant:** `AccountingGovernanceService` rejects unbalanced journal entries (`total_debit !== total_credit`).
5. **Unapproved Policies Inactive:** `AUTH-CH`/`AUTH-CC`/`AUTH-CEO`, COA/GL posting rules (`pending_accounting_policy`), and regulatory thresholds (`pending_compliance_policy`) remain inactive until stakeholder sign-off.
