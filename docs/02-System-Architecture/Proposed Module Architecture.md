---
doc_id: DOC-ARCH-MOD-001
title: Proposed Module Architecture
tags: [finex, phase-1, architecture, modules]
status: proposed
version: 1.0
---

# Proposed Module Architecture

Finex uses an **Inertia.js v3 Modular Monolith** architecture on Laravel 13 + React 19.

```mermaid
flowchart TD
    CORE[Identity, Department & RBAC Modules 01-03] --> ORIG[Origination, Docs & Endorsement 04-09]
    ORIG --> CAD[Credit Assessment, CI, AML & Analysis 10-18]
    CAD --> BOOK[Approval, Insurance, Signing, Booking & Release 19-24]
    BOOK --> SERV[Loan Account, Schedule & PDCs 25-27]
    SERV --> COL[AR Projection, Pre-Due, Extension, Post-Due & Legal 28-34]
    CORE --> PLAT[Workflow, Tasks, TAT/SLA, Notifications, Archive & Audit 35-45]
    CAD --> PLAT
    COL --> PLAT
```

## Related
- [[Proposed Module Register]]
- [[Architecture Overview]]
- [[Workflow Engine Requirements]]
