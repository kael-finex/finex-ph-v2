---
doc_id: DOC-REG-BPO-001
title: Business Process Overview
tags: [finex, phase-1, processes]
status: active
version: 1.0
---

# Business Process Overview

Finex supports four core lending operations processes totaling **62 documented steps**.

| Process ID | Workflow ID | Name | Stages / Tracks | Steps | Verification |
|---|---|---|---|---:|---|
| BP-001 | WF-001 | [[Credit Assessment Overview\|Credit Assessment Department — File Process]] | Stage 1 (Phases A–B), Stage 2 (Phases C–D), Stage 3 (Phases E–G) | 34 | SOURCE-EXTRACTED |
| BP-002 | WF-002 | [[Pre-Due Collection Process\|Collection Process — Pre-Due]] | 4 Monthly Cycles (2nd, 10th, 17th, 25th) | 9 | SOURCE-EXTRACTED |
| BP-003 | WF-003 | [[Extension Request Process\|Extension Request Sub-Process]] | Branches from BP-002 Step 06 | 9 | SOURCE-EXTRACTED |
| BP-004 | WF-004 | [[Post-Due Collection Process\|Collection Process — Post-Due]] | Track A (Client Responds), Track B (No Contact / Demand) | 10 | SOURCE-EXTRACTED |

## Complete Loan Lifecycle (Mermaid)

```mermaid
flowchart LR
    A[BP-001 Phase A: Intake] --> B[BP-001 Phase B: Verification & Data Pull]
    B --> C[BP-001 Phase C: Financial Analysis & Compliance]
    C --> D[BP-001 Phase D: Decision & Insurance]
    D --> E[BP-001 Phase E: Documentation & Signing]
    E --> F[BP-001 Phase F: Book & Release]
    F --> G[BP-001 Phase G: Closeout]
    F --> H[BP-002: Pre-Due Collection]
    H -->|Extension <= 7d| I[BP-003: Extension Request]
    I -->|Approved & Paid <= 5d| H
    H -->|Cheque Cleared| H
    H -->|Cheque Returned| J[BP-004: Post-Due Collection]
    J -->|Track A: Settled / Schedule| H
    J -->|Track B: 30d No Progress| K[Legal Endorsement]
```

## Related
- [[Home]]
- [[Source Register]]
- [[Business Requirements Register]]
- [[Workflow Dependency Matrix]]
