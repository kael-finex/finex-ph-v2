---
doc_id: DOC-WF-XD-HAND
title: Department Handoff Matrix
tags: [finex, phase-1, handoffs, cross-department]
status: active
version: 1.0
---

# Department Handoff Matrix

```mermaid
flowchart LR
    CR[Client Relations] -->|Step 01: Endorsed File| CAD[Credit Assessment]
    CAD -->|Step 09/15: Screening & Review| COMP[Compliance]
    COMP -->|Step 15: Certified| CRECOM[Credit Committee]
    CRECOM -->|Step 19: Same-Day Approval| CR
    CR -->|Step 20: LCPS/TILA| FIN[Finance]
    CR -->|Step 22: Client APPROVED| LDOC[Loan Documentation]
    FIN -->|Step 29: Encoded PDCs| ACCT[Accounting]
    LDOC -->|Step 32: Physical File| DPO[Data Privacy / Storage]
    FIN -->|BP-002 Step 08 / BP-004 Step 01| COL[Collections]
    COL -->|BP-004 Step 08/10| LEG[Legal]
```

| Handoff ID | Process / Step | From Department | To Department | Handoff Artifact / Gate |
|---|---|---|---|---|
| HO-01 | BP-001 `STEP-0001` | Client Relations | Credit Assessment | Physical file + `11 Loan Files > 02 Endorsed` (same day) |
| HO-02 | BP-001 `STEP-0009` / `STEP-0015` | Credit Assessment | Compliance | Application file for AML screening & Compliance Certification |
| HO-03 | BP-001 `STEP-0015` -> `STEP-0016` | Compliance | Credit Committee | Compliance File Review Certification (Tuesday readiness cutoff) |
| HO-04 | BP-001 `STEP-0019` | Credit Assessment | Client Relations | Same-day approval & final requirements notification |
| HO-05 | BP-001 `STEP-0022` -> `STEP-0023` | Client Relations | Loan Documentation | Written client `APPROVED` email evidence |
| HO-06 | BP-001 `STEP-0029` | Finance | Accounting | Encoded PDCs & Accounting handoff |
| HO-07 | BP-001 `STEP-0032` | Loan Documentation | Compliance / DPO | Physical file custody transfer to storage |
| HO-08 | BP-002 `STEP-0008` | Finance + Collections | Finance | Dual-signed Check Deposit Request (-2d) |
| HO-09 | BP-004 `STEP-0053` | Finance | Collections | Bounced Cheque Report |
| HO-10 | BP-004 `STEP-0060` / `STEP-0062` | Collections | Legal | 2nd-bounce notification (Step 08); 30-day formal endorsement (Step 10) |

## Related
- [[Home]]
- [[Department Register]]
- [[Workflow Dependency Matrix]]
