---
doc_id: DOC-WF-COL-EXT
title: Extension Request Process
tags: [finex, phase-1, workflow, collections, bp-003]
status: active
version: 1.0
---

# BP-003 — Extension Request Sub-Process (E1–E9)

**Workflow ID:** `WF-003` | **Steps:** `9` (`STEP-0044` to `STEP-0052`) | **Verification:** `SOURCE-EXTRACTED`

## Extension Workflow & Fee Settlement Gate (Mermaid)

```mermaid
flowchart TD
    E1[E1: Written Request Received <= -7d] --> E2[E2: Screen & Log]
    E2 -->|Restructured / Over PSM / Late| REJ1[Reject Request - No Fee]
    E2 -->|Eligible| E3[E3: Finance Manager Decision <= 24h]
    E3 -->|Declined| REJ2[Declined - No Fee Generated]
    E3 -->|Conditionally Approved| E4[E4: Conditional Approval Notice]
    E4 --> E5{E5: Extension Fee Settled <= -5d?}
    E5 -->|Unpaid at -5d| LAPSE[Request Lapses - Deposit Original Cheque]
    E5 -->|Paid & Confirmed| E6[E6: Check Pull Out Request Form]
    E6 --> E7[E7: Confirmation Email to Client]
    E7 --> E8[E8: Finance Confirms Hold]
    E8 --> E9[E9: Update Master Check Register & LMS < -2d]
```

## Step Specifications

| Step ID | Orig # | Step Name | Responsible Role (Dept) | Rules, Deadlines & Outputs | Verification |
|---|---|---|---|---|---|
| `STEP-0044` | E1 | Written Request Received | Client & Collections Accounting Officer (`DEPT-010`) | `RULE-0015`: Written request + supporting docs on/before -7d; no verbal/messaging requests | SOURCE-EXTRACTED |
| `STEP-0045` | E2 | Screen and Log | Collections Accounting Officer (`DEPT-010`) | `RULE-0016`: Reject restructured accounts, Principal over PSM (`Q-0034` `PENDING VERIFICATION`), or late requests | SOURCE-EXTRACTED |
| `STEP-0046` | E3 | Approval Decision | Finance Manager (`DEPT-007`) | `RULE-0017`: Approve/decline within 24h; no fee on declined requests; record decision before notice | SOURCE-EXTRACTED |
| `STEP-0047` | E4 | Conditional Approval Notice | Collections Accounting Officer (`DEPT-010`) | Communicate fee amount, -5d deadline, conditional status (standardized template `Q-0065`) | SOURCE-EXTRACTED |
| `STEP-0048` | E5 | Extension Fee Settled | Client & Finance (`DEPT-007`) | `RULE-0018` Gate: -5d cutoff (2-day window interaction `Q-0036`); unpaid lapses & original cheque deposits | SOURCE-EXTRACTED |
| `STEP-0049` | E6 | Check Pull Out Request Form | Collections Accounting Officer (`DEPT-010`) | Attach Billing SOA, proof of payment, written request, supporting docs | SOURCE-EXTRACTED |
| `STEP-0050` | E7 | Confirmation Email to Client | Collections Accounting Officer (`DEPT-010`) | Confirm extension effective & new deposit date | SOURCE-EXTRACTED |
| `STEP-0051` | E8 | Finance Confirms the Hold | Finance Admin & Finance Manager (`DEPT-007`) | Confirm cheque held & extension booked | SOURCE-EXTRACTED |
| `STEP-0052` | E9 | Records Updated | Finance Admin & Collections Accounting Officer | `RULE-0019`: Update Master Check Register & LMS before -2d Check Deposit Request | SOURCE-EXTRACTED |

## Related
- [[Pre-Due Collection Process]]
- [[Collection Workflow Matrix]]
- [[Open Questions Register]]
