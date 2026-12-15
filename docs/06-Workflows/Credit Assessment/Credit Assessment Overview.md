---
doc_id: DOC-WF-CA-000
title: Credit Assessment Overview
tags: [finex, phase-1, workflow, credit-assessment, bp-001]
status: active
version: 1.0
---

# BP-001 — Credit Assessment Department: File Process

**Workflow ID:** `WF-001` | **Steps:** `34` (`STEP-0001` to `STEP-0034`) | **Verification:** `SOURCE-EXTRACTED`

## Stages & Phases

| Stage | Phase | Description | Steps | TAT |
|---|---|---|---|---|
| Stage 1 (Intake & Verification) | [[Phase A - Intake\|Phase A]] | Intake | 01–05 | 3 hours |
| Stage 1 (Intake & Verification) | [[Phase B - Verification and Data Pull\|Phase B]] | Verification and Data Pull | 06–11 | 24–48 hours |
| Stage 2 (Analysis & Decision) | [[Phase C - Financial Analysis and Compliance\|Phase C]] | Financial Analysis and Compliance | 12–15 | 48 hours |
| Stage 2 (Analysis & Decision) | [[Phase D - Decision and Insurance\|Phase D]] | Decision and Insurance | 16–19 | 24 hours |
| Stage 3 (Documentation, Release & Closeout) | [[Phase E - Documentation and Signing\|Phase E]] | Documentation and Signing | 20–24 | 24–48 hours |
| Stage 3 (Documentation, Release & Closeout) | [[Phase F - Book and Release\|Phase F]] | Book and Release | 25–29 | 24–48 hours |
| Stage 3 (Documentation, Release & Closeout) | [[Phase G - Closeout\|Phase G]] | Closeout | 30–34 | 48–72 hours |

## All Seven Phases & Stages (Mermaid)

```mermaid
flowchart TD
    subgraph S1["Stage 1: Intake and Verification"]
        PA["Phase A: Intake (Steps 01-05, TAT 3h)"] --> G1{Endorsement Pack 100%?}
        G1 -->|No| RET1[Return to CRO]
        G1 -->|Yes| PB["Phase B: Verification & Data Pull (Steps 06-11, TAT 24-48h)"]
    end
    subgraph S2["Stage 2: Analysis and Decision"]
        PB --> G2{AML Screening Complete?}
        G2 -->|Yes| PC["Phase C: Financial Analysis & Compliance (Steps 12-15, TAT 48h)"]
        PC --> G3{Compliance Certified & Ready by Tue?}
        G3 -->|No| WAIT[Wait for Next Wed CRECOM]
        G3 -->|Yes| PD["Phase D: Decision & Insurance (Steps 16-19, TAT 24h)"]
    end
    subgraph S3["Stage 3: Documentation, Release and Closeout"]
        PD --> PE["Phase E: Documentation & Signing (Steps 20-24, TAT 24-48h)"]
        PE --> G4{Client Written APPROVED?}
        G4 -->|Yes| PF["Phase F: Book & Release (Steps 25-29, TAT 24-48h)"]
        PF --> PG["Phase G: Closeout (Steps 30-34, TAT 48-72h)"]
    end
```

## Related
- [[Home]]
- [[Credit Assessment Workflow Matrix]]
- [[Credit Assessment Approval Gates]]
- [[Credit Assessment TAT Matrix]]
