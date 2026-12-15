---
doc_id: DOC-WF-CA-F
title: Phase F - Book and Release
tags: [finex, phase-1, workflow, bp-001, phase-f]
status: active
version: 1.0
---

# Phase F — Book and Release (Steps 25–29)

**Stage:** Stage 3 | **TAT:** `24–48 hours` *(basis: `PENDING VERIFICATION`)*

```mermaid
flowchart LR
    S25[Step 25: Confirm Insurance Policy] --> S26[Step 26: Funding Closing Form]
    S26 --> S27[Step 27: Disbursement of Funds]
    S27 --> S28[Step 28: Log File in LMS]
    S28 --> S29[Step 29: Encode PDCs -> Accounting]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0025` | 25 | Confirm Insurance Policy | Office Admin (`DEPT-006`) | Insurance Quote, Signed docs | Confirm active insurance policy | Insurance Policy -> `STEP-0026` | SOURCE-EXTRACTED |
| `STEP-0026` | 26 | Funding Closing Form | Finance Admin & Client Services (`DEPT-007`) | DRF, Signed docs, Insurance Policy | Prepare Funding Closing Form | Funding Closing Form -> `STEP-0027` | SOURCE-EXTRACTED |
| `STEP-0027` | 27 | Disbursement of Funds | Disbursement Party `SK` (`Q-0028` `PENDING VERIFICATION`) | Funding Closing Form, DRF | Role, limits & channels `PENDING VERIFICATION` (`Q-0027`–`Q-0029`); *Proposed:* atomic DB tx, idempotency, maker-checker | Disbursement Evidence -> `STEP-0028` | SOURCE-EXTRACTED |
| `STEP-0028` | 28 | Log File in LMS | Loan Documentation & Servicing Officer (`DEPT-009`) | Disbursed loan file | Record loan file in LMS | LMS Loan Record -> `STEP-0029` | SOURCE-EXTRACTED |
| `STEP-0029` | 29 | Encode PDCs | Finance Admin (`DEPT-007`) -> Accounting (`DEPT-008`) | Collected PDCs | Complete Accounting handoff; protect sensitive cheque data | Encoded PDC Register -> `STEP-0030` | SOURCE-EXTRACTED |

## Related
- [[Phase E - Documentation and Signing]]
- [[Phase G - Closeout]]
- [[Financial Transaction Security]]
