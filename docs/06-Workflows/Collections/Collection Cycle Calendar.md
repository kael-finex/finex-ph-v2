---
doc_id: DOC-WF-COL-CAL
title: Collection Cycle Calendar
tags: [finex, phase-1, collections, calendar, bp-002]
status: active
version: 1.0
---

# Collection Cycle Calendar

Four overlapping deposit cycles occur each month. Weekend, holiday, and non-banking-day adjustments are `PENDING VERIFICATION` (`Q-0038`, `Q-0039`).

| Cycle | Deposit Date | AR Projection Report Date | Extension Cutoff (-7d) | AR Meeting / Fee Cutoff (-5d) | Deposit Request (-2d) |
|---|---|---|---|---|---|
| Cycle 1 | 2nd of month | 20th of previous month | Deposit - 7 days | Deposit - 5 days | Deposit - 2 days |
| Cycle 2 | 10th of month | 28th of previous month | Deposit - 7 days | Deposit - 5 days | Deposit - 2 days |
| Cycle 3 | 17th of month | 5th of current month | Deposit - 7 days | Deposit - 5 days | Deposit - 2 days |
| Cycle 4 | 25th of month | 12th of current month | Deposit - 7 days | Deposit - 5 days | Deposit - 2 days |

```mermaid
flowchart LR
    C1["Cycle 1: AR 20th Prev -> Deposit 2nd"] --> OVL["Overlapping Obligation-Level Schedules"]
    C2["Cycle 2: AR 28th Prev -> Deposit 10th"] --> OVL
    C3["Cycle 3: AR 5th Curr -> Deposit 17th"] --> OVL
    C4["Cycle 4: AR 12th Curr -> Deposit 25th"] --> OVL
```

## Related
- [[Pre-Due Collection Process]]
- [[Repayment Reminder Matrix]]
- [[Open Questions Register]]
