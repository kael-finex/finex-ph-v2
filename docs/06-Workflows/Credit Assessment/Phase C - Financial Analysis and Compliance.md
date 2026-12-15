---
doc_id: DOC-WF-CA-C
title: Phase C - Financial Analysis and Compliance
tags: [finex, phase-1, workflow, bp-001, phase-c]
status: active
version: 1.0
---

# Phase C — Financial Analysis and Compliance (Steps 12–15)

**Stage:** Stage 2 | **TAT:** `48 hours` *(basis: `PENDING VERIFICATION`)*

```mermaid
flowchart LR
    S12[Step 12: Bank Statement Analysis] --> S13[Step 13: Borrowing Analysis]
    S13 --> S14[Step 14: Financial & Ratio Analysis]
    S14 --> S15[Step 15: Compliance File Review]
    S15 --> G_COMP{Compliance Certified?}
    G_COMP -->|Yes| PD[Phase D: Step 16 CRECOM]
    G_COMP -->|No / Exception| HOLD[Hold / Remediate]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0012` | 12 | Bank Statement Analysis | CAD Manager (`DEPT-002`) | Bank statements, Bank Verification | Formulas/thresholds `PENDING VERIFICATION` (`Q-0010`) | Bank Statement Analysis -> `STEP-0013` | SOURCE-EXTRACTED |
| `STEP-0013` | 13 | Borrowing Analysis | CAD Manager (`DEPT-002`) | Borrowing Data Sheet, credit reports | DSCR & borrowing capacity formulas `PENDING VERIFICATION` (`Q-0011`, `Q-0012`) | Borrowing Data & Debt Service Capacity Analysis -> `STEP-0014` | SOURCE-EXTRACTED |
| `STEP-0014` | 14 | Financial and Ratio Analysis | CAD Manager (`DEPT-002`) | Financial statements | Ratio/cash-flow formulas & risk thresholds `PENDING VERIFICATION` (`Q-0009`–`Q-0013`) | Financial Statement, Cash Flow & Ratio Analysis -> `STEP-0015` | SOURCE-EXTRACTED |
| `STEP-0015` | 15 | Compliance File Review | Chief Compliance Officer (`DEPT-003`) | Complete CAD & AML file | `RULE-0006` Mandatory Gate: Sign-off required before Credit Committee review | Compliance File Review Certification -> `STEP-0016` | SOURCE-EXTRACTED |

## Related
- [[Phase B - Verification and Data Pull]]
- [[Phase D - Decision and Insurance]]
- [[Open Questions Register]]
