---
doc_id: DOC-WF-CA-G
title: Phase G - Closeout
tags: [finex, phase-1, workflow, bp-001, phase-g]
status: active
version: 1.0
---

# Phase G — Closeout (Steps 30–34)

**Stage:** Stage 3 | **TAT:** `48–72 hours` *(basis: `PENDING VERIFICATION`)*

```mermaid
flowchart LR
    S30[Step 30: Notarize Loan Documents] --> S31[Step 31: Upload Notarized Docs to LMS]
    S31 --> S32[Step 32: Physical File to Storage]
    S32 --> S33[Step 33: AMLA & CIC Reporting]
    S33 --> S34[Step 34: DST Reporting]
    S34 --> END[CAD Closeout Complete - Loan Account Remains Active]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0030` | 30 | Notarize Loan Documents | Finance Admin (`DEPT-007`) & Loan Doc Officer (`DEPT-009`) | Signed Loan Documents | Complete notarization | Notarized Loan Documents -> `STEP-0031` | SOURCE-EXTRACTED |
| `STEP-0031` | 31 | Upload Notarized Documents to LMS | Loan Documentation & Servicing Officer (`DEPT-009`) | Notarized Loan Documents | Maintain electronic loan file | Archived notarized docs -> `STEP-0032` | SOURCE-EXTRACTED |
| `STEP-0032` | 32 | Physical File to Storage | Loan Doc Officer (`DEPT-009`) & Data Privacy Officer (`DEPT-003`) | Physical loan file | Maintain custody & accountability | Physical File Storage Record -> `STEP-0033` | SOURCE-EXTRACTED |
| `STEP-0033` | 33 | Compliance Reporting | Chief Compliance Officer, Loan Doc Officer, DPO | Loan & borrower records | AMLA & CIC reporting; exact ownership & deadlines `PENDING VERIFICATION` (`Q-0054`, `Q-0056`, `Q-0057`) | AMLA & CIC Reporting Records -> `STEP-0034` | SOURCE-EXTRACTED |
| `STEP-0034` | 34 | DST Reporting | Accounts Payable (`DEPT-008`) | Loan & disbursement records | `RULE-0010`: CAD closeout leaves loan account active; DST rules `PENDING VERIFICATION` (`Q-0055`) | DST Reporting Record -> CAD Closeout | SOURCE-EXTRACTED |

## Related
- [[Phase F - Book and Release]]
- [[Pre-Due Collection Process]]
- [[Regulatory Requirements Register]]
