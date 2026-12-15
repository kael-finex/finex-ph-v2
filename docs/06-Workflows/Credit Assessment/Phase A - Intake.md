---
doc_id: DOC-WF-CA-A
title: Phase A - Intake
tags: [finex, phase-1, workflow, bp-001, phase-a]
status: active
version: 1.0
---

# Phase A — Intake (Steps 01–05)

**Stage:** Stage 1 | **TAT:** `3 hours` *(calendar vs. business hours: `PENDING VERIFICATION`)*

```mermaid
flowchart LR
    S01[Step 01: CRO Hands Over File] --> S02[Step 02: CAD Receives File]
    S02 --> S03[Step 03: Process File Checklist]
    S03 -->|Incomplete| RET[Return to CRO / No Costs Incurred]
    S03 -->|100% Complete| S04[Step 04: Stack File in CRAM]
    S04 --> S05[Step 05: Insurance Application Check]
```

## Step Specifications

| Step ID | Orig # | Title | Responsible Role (Dept) | Inputs / Docs | Rules & Gates | Outputs & Next | Verification |
|---|---|---|---|---|---|---|---|
| `STEP-0001` | 01 | CRO Hands Over the File | Client Relations Officer (`DEPT-001`) | Physical file, First Call/Interview Report, Borrowing Data Sheet, Endorsement Pack | `RULE-0001`: Same-day physical & electronic (`11 Loan Files > 02 Endorsed`) handoff | Endorsed file -> `STEP-0002` | SOURCE-EXTRACTED |
| `STEP-0002` | 02 | CAD Receives the File | Internal Credit Assessment Officer (`DEPT-002`) | Endorsed physical & electronic file | Establish CAD ownership | Receipt acknowledgment -> `STEP-0003` | SOURCE-EXTRACTED |
| `STEP-0003` | 03 | Process the File Checklist | Internal Credit Assessment Officer (`DEPT-002`) | Endorsement Pack | `RULE-0002` Mandatory Gate: 100% complete before costs incurred; `RULE-0003` Completion Pack not required yet | Return to CRO if incomplete; else -> `STEP-0004` | SOURCE-EXTRACTED |
| `STEP-0004` | 04 | Stack Physical File in CRAM | Internal Credit Assessment Officer (`DEPT-002`) | Verified physical file | Maintain physical custody (`Q-0003`: CRAM meaning `PENDING VERIFICATION`) | File stacked in CRAM -> `STEP-0005` | SOURCE-EXTRACTED |
| `STEP-0005` | 05 | Insurance Application Check | Office Admin / Admin (`DEPT-006`) | Application & insurance docs | Verify broker pre-approval | Insurance application check -> `STEP-0006` | SOURCE-EXTRACTED |

*(Standard template attributes not explicitly stated in source—such as exact SLAs, rejection paths for Step 05, and notification recipients—are `PENDING VERIFICATION`.)*

## Related
- [[Credit Assessment Overview]]
- [[Phase B - Verification and Data Pull]]
- [[Credit Assessment Workflow Matrix]]
