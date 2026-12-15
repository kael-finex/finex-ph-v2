---
doc_id: DOC-WF-CA-D
title: Phase D - Decision and Insurance
tags: [finex, phase-1, workflow, bp-001, phase-d]
status: active
version: 1.0
---

# Phase D — Decision and Insurance (Steps 16–19)

**Stage:** Stage 2 | **TAT:** `24 hours` *(basis: `PENDING VERIFICATION`)*

```mermaid
flowchart TD
    G_READY{Complete, AML & Compliance Done by Tue?} -->|No| NEXT[Defer to Next Wednesday CRECOM]
    G_READY -->|Yes| S16[Step 16: Wednesday Credit Committee Review]
    S16 --> S17[Step 17: Confirm Insurance Quote]
    S17 --> S18[Step 18: Final Requirements]
    S18 --> S19[Step 19: Same-Day CAD-to-CRO Approval Notification]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0016` | 16 | Credit Committee Review | Credit Committee / CRECOM / Board (`DEPT-005`) | Complete & Compliance-certified file | `RULE-0007`: Meets Wednesdays; Tuesday cutoff; AML + Compliance required; quorum/voting/limits `PENDING VERIFICATION` (`Q-0014`–`Q-0019`) | Committee Decision Record -> `STEP-0017` | SOURCE-EXTRACTED |
| `STEP-0017` | 17 | Confirm Insurance Quote | Office Admin (`DEPT-006`) | Insurance application & approval | Confirm quotation (`Q-0021` `PENDING VERIFICATION`) | Insurance Quotation -> `STEP-0018` | SOURCE-EXTRACTED |
| `STEP-0018` | 18 | Final Requirements | Office Admin, CRO, CAD Manager | Approval conditions | Record outstanding requirements (`Q-0020` `PENDING VERIFICATION`) | Final Requirements Checklist -> `STEP-0019` | SOURCE-EXTRACTED |
| `STEP-0019` | 19 | Internal Loan Approval Notification | CAD Manager (`DEPT-002`) | Committee decision, final requirements | `RULE-0008`: Mandatory CAD-to-CRO handoff on same day as committee | Internal Loan Approval Notification -> `STEP-0020` | SOURCE-EXTRACTED |

## Related
- [[Phase C - Financial Analysis and Compliance]]
- [[Phase E - Documentation and Signing]]
- [[Credit Assessment Approval Gates]]
