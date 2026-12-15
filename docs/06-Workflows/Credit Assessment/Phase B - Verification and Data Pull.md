---
doc_id: DOC-WF-CA-B
title: Phase B - Verification and Data Pull
tags: [finex, phase-1, workflow, bp-001, phase-b]
status: active
version: 1.0
---

# Phase B — Verification and Data Pull (Steps 06–11)

**Stage:** Stage 1 | **TAT:** `24–48 hours` *(basis: `PENDING VERIFICATION`)*

```mermaid
flowchart TD
    S06[Step 06: CRIF Credit Pull] --> S07[Step 07: eKYC & CRIF Summary]
    S07 --> S08[Step 08: Internal CI Report]
    S08 --> S09[Step 09: AML / PEP / Sanctions Screening]
    S09 -->|Mandatory Gate| G_AML{Screening Complete?}
    G_AML -->|Yes| S10[Step 10: Bank Verification]
    S10 --> S11[Step 11: External CI Visits / Virtual CI]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0006` | 06 | CRIF Credit Pull | Internal Credit Assessment Officer (`DEPT-002`) | Business, Borrower 1, Borrower 2 info | Providers appear to include CRIF, CIC, NFIS, BAP, LoanDex (`Q-0004` `PENDING VERIFICATION`) | Credit reports -> `STEP-0007` | SOURCE-EXTRACTED |
| `STEP-0007` | 07 | eKYC and CRIF Summary Report | Internal Credit Assessment Officer (`DEPT-002`) | Credit reports, KYC docs | Consolidate eKYC & CRIF findings | eKYC & CRIF Summary Report -> `STEP-0008` | SOURCE-EXTRACTED |
| `STEP-0008` | 08 | Internal CI Report | Internal Credit Assessment Officer (`DEPT-002`) | Applicant & business details | Adverse media & social/online search; restricted access | Internal CI Report -> `STEP-0009` | SOURCE-EXTRACTED |
| `STEP-0009` | 09 | AML / PEP / Sanctions Screening | Chief Compliance Officer (`DEPT-003`) | Borrower & business identities | `RULE-0004` Mandatory Gate: Must complete before any credit decision; no auto-approve/reject on unverified results | Screening evidence & status -> `STEP-0010` | SOURCE-EXTRACTED |
| `STEP-0010` | 10 | Bank Verification | Internal Credit Assessment Officer (`DEPT-002`) | Bank account details | Exact methods `PENDING VERIFICATION` (`Q-0006`) | Bank verification findings -> `STEP-0011` | SOURCE-EXTRACTED |
| `STEP-0011` | 11 | External CI Visits | External Credit Assessment Officer (`DEPT-002`) | Business & residence addresses | `RULE-0005`: Outside Metro Manila -> Virtual CI & inform CRO; privacy controls on geo-tagged photos | Business/Residence Verification, BPLO/Barangay, Geo-tagged photos, Google Maps, Virtual CI -> `STEP-0012` | SOURCE-EXTRACTED |

## Related
- [[Phase A - Intake]]
- [[Phase C - Financial Analysis and Compliance]]
- [[Credit Assessment Approval Gates]]
