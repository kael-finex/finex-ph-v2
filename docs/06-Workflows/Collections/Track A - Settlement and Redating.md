---
doc_id: DOC-WF-COL-TA
title: Track A - Settlement and Redating
tags: [finex, phase-1, workflow, collections, bp-004, track-a]
status: active
version: 1.0
---

# BP-004 Track A — Client Responds: Settle and Re-date (Steps 01–04)

```mermaid
flowchart TD
    S01[Step 01: Bounced Cheque Report] --> S02[Step 02: Mandatory Notice of Dishonor]
    S02 --> S03[Step 03: Contact Client for Repayment]
    S03 -->|Paid in Full / Re-dated| S04[Step 04: Penalties Cleared -> Normal Cycle]
    S03 -->|Partial Payment| PART{Agreed Schedule with Collections?}
    PART -->|Yes| AR[Inform Finance Admin for AR Projection -> Normal Cycle]
    PART -->|No| TB[Move to Track B]
    S03 -->|No Contact / No New Date| TB
```

| Step ID | Orig # | Step Name | Responsible Role (Dept) | Rules & Outputs | Verification |
|---|---|---|---|---|---|
| `STEP-0053` | 01 | Bounced Cheque Report | Finance Admin (`DEPT-007`) -> Collections (`DEPT-010`) | Issue after every deposit date for returned cheques | SOURCE-EXTRACTED |
| `STEP-0054` | 02 | Notice of Dishonor | Collection Officer (`DEPT-010`) | `RULE-0020`: Mandatory for every bounced cheque without exception; wording/service Legal-approved | SOURCE-EXTRACTED |
| `STEP-0055` | 03 | Contact Client for Repayment | Collection Officer & Collections Accounting Officer (`DEPT-010`) | Confirm new deposit date, issue Billing SOA, collect penalties (`Q-0032` `PENDING VERIFICATION`) | SOURCE-EXTRACTED |
| `STEP-0056` | 04 | Penalties Cleared | Collection Officer (`DEPT-010`) & Finance (`DEPT-007`) | Confirm penalty settlement; return to normal cycle; partial payment requires agreed schedule (`RULE-0021`) | SOURCE-EXTRACTED |

## Related
- [[Post-Due Collection Process]]
- [[Track B - Formal Demand]]
- [[Bounced Cheque Process]]
