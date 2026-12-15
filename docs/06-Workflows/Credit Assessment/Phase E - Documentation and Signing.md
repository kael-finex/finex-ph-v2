---
doc_id: DOC-WF-CA-E
title: Phase E - Documentation and Signing
tags: [finex, phase-1, workflow, bp-001, phase-e]
status: active
version: 1.0
---

# Phase E — Documentation and Signing (Steps 20–24)

**Stage:** Stage 3 | **TAT:** `24–48 hours` *(basis: `PENDING VERIFICATION`)*

```mermaid
flowchart TD
    S20[Step 20: Prepare LCPS & TILA] --> S21[Step 21: NOA & Disbursement Request Form]
    S21 --> S22[Step 22: Approval Email to Client]
    S22 --> G_CLIENT{Client Written APPROVED?}
    G_CLIENT -->|No / Pending| WAIT[Hold - Do Not Prepare Loan Docs]
    G_CLIENT -->|Yes| S23[Step 23: Prepare Loan Documents]
    S23 --> S24[Step 24: Client Signing & PDC Collection]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0020` | 20 | LCPS and TILA | CRO (`DEPT-001`) | Approved loan terms | Prepare/send LCPS & TILA to Loan Doc & Finance Admin | LCPS, TILA -> `STEP-0021` | SOURCE-EXTRACTED |
| `STEP-0021` | 21 | NOA and Disbursement Request Form | Finance Admin & Client Services (`DEPT-007`) | Approved terms, LCPS, TILA | Prepare NOA & DRF | Notice of Approval, Disbursement Request Form -> `STEP-0022` | SOURCE-EXTRACTED |
| `STEP-0022` | 22 | Approval Email to Client | CRO (`DEPT-001`) | NOA, LCPS, TILA | `RULE-0009` Mandatory Gate: Client must reply `APPROVED` in writing; configurable internal CC | Client Approval Email & written acceptance -> `STEP-0023` | SOURCE-EXTRACTED |
| `STEP-0023` | 23 | Loan Documents | Loan Documentation & Servicing Officer (`DEPT-009`) | Client written `APPROVED` | `RULE-0009`: No loan document preparation before Step 22 written acceptance | Loan Documents -> `STEP-0024` | SOURCE-EXTRACTED |
| `STEP-0024` | 24 | Client Signing and PDC Collection | Finance Admin / CRO (`DEPT-007` / `DEPT-001`) | Loan Documents | Exact CRO vs. Finance Admin ownership `PENDING VERIFICATION` (`Q-0026`) | Signed Loan Documents, PDCs -> `STEP-0025` | SOURCE-EXTRACTED |

## Related
- [[Phase D - Decision and Insurance]]
- [[Phase F - Book and Release]]
- [[Credit Assessment Approval Gates]]
