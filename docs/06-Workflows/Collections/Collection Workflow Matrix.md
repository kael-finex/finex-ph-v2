---
doc_id: DOC-WF-COL-MTX
title: Collection Workflow Matrix
tags: [finex, phase-1, matrix, collections]
status: active
version: 1.0
---

# Collection Workflow Matrix (BP-002, BP-003, BP-004 — 28 Steps)

| Step ID | Process | Orig # | Step Name | Responsible Role | Key Gate / Timing |
|---|---|---|---|---|---|
| `STEP-0035` | BP-002 | 01 | AR Projection Report | Finance Admin | Fixed dates (20th, 28th, 5th, 12th) |
| `STEP-0036` | BP-002 | 02 | Drafting and Scheduling | Collection Officer | -12 days |
| `STEP-0037` | BP-002 | 03 | Repayment Reminder: Email | Collection Officer | -11 days (LMS automation target) |
| `STEP-0038` | BP-002 | 04 | Repayment Reminder: Messaging | Collection Officer | -9 days (Viber/WhatsApp) |
| `STEP-0039` | BP-002 | 05 | Repayment Reminder: Call | Collection Officer & Collections Accounting | -8 days |
| `STEP-0040` | BP-002 | 06 | Extension Deadline | Collections | **Gate:** -7 days cutoff |
| `STEP-0041` | BP-002 | 07 | AR Projection Meeting | Finance Admin, Collection, Collections Acct | **Gate:** -5 days disposition & fee cutoff |
| `STEP-0042` | BP-002 | 08 | Check Deposit Request | Finance Admin + Collections Accounting | **Gate:** -2 days, 2 signatures |
| `STEP-0043` | BP-002 | 09 | Finance Deposits Cheques for Clearing | Finance | Due date (2nd, 10th, 17th, 25th) |
| `STEP-0044` | BP-003 | E1 | Written Request Received | Client & Collections Accounting | <= -7d, written only |
| `STEP-0045` | BP-003 | E2 | Screen and Log | Collections Accounting | Reject restructured / >PSM / late |
| `STEP-0046` | BP-003 | E3 | Approval Decision | Finance Manager | <= 24h; no fee if declined |
| `STEP-0047` | BP-003 | E4 | Conditional Approval Notice | Collections Accounting | States -5d fee deadline |
| `STEP-0048` | BP-003 | E5 | Extension Fee Settled | Client & Finance | **Gate:** <= -5d; else lapses |
| `STEP-0049` | BP-003 | E6 | Check Pull Out Request Form | Collections Accounting | Billing SOA + proof of payment |
| `STEP-0050` | BP-003 | E7 | Confirmation Email to Client | Collections Accounting | Confirms new deposit date |
| `STEP-0051` | BP-003 | E8 | Finance Confirms the Hold | Finance Admin & Finance Manager | Hold & booking confirmed |
| `STEP-0052` | BP-003 | E9 | Records Updated | Finance Admin & Collections Accounting | Update Master Register & LMS < -2d |
| `STEP-0053` | BP-004 | 01 | Bounced Cheque Report | Finance Admin -> Collections | After every deposit date |
| `STEP-0054` | BP-004 | 02 | Notice of Dishonor | Collection Officer | **Gate:** Mandatory on every bounce |
| `STEP-0055` | BP-004 | 03 | Contact Client for Repayment | Collection & Collections Accounting | Track A vs. Track B split |
| `STEP-0056` | BP-004 | 04 | Penalties Cleared | Collection Officer & Finance | Return to normal cycle |
| `STEP-0057` | BP-004 | 05 | Field Visit | Collection Officer | Within 48h of bounce |
| `STEP-0058` | BP-004 | 06 | Demand Letter by LBC | Collection Officer | Outside Metro Manila |
| `STEP-0059` | BP-004 | 07 | Collect Payment | Collection Officer | Against SOA |
| `STEP-0060` | BP-004 | 08 | Notify Legal | Collections & CCO/Legal | 2nd bounce (notification only) |
| `STEP-0061` | BP-004 | 09 | Keep Servicing the Account | Collection & Collections Accounting | Continue notices & history |
| `STEP-0062` | BP-004 | 10 | Endorse to Legal | Collections -> Legal | **Gate:** 30d no progress |

## Related
- [[Pre-Due Collection Process]]
- [[Extension Request Process]]
- [[Post-Due Collection Process]]
