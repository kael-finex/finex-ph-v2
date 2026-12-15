---
doc_id: DOC-REG-AC-001
title: Preliminary Acceptance Criteria
tags: [finex, phase-1, acceptance-criteria]
status: proposed
version: 1.1
---

# Preliminary Acceptance Criteria (Expanded for All 62 Steps & Mandatory Gates)

| AC ID | Scope (`BP` / `STEP`) | Acceptance Criterion (Proposed) |
|---|---|---|
| `AC-0001` | `BP-001 STEP-0001`–`0005` | Same-day electronic & physical endorsement recorded; Step 03 blocks progression and processing costs until Endorsement Pack is 100% complete; CRAM stacking & insurance check logged. |
| `AC-0002` | `BP-001 STEP-0006`–`0011` | Business/Borrower 1/Borrower 2 credit pulls, eKYC/CRIF summary, Internal CI, Bank Verification, and External/Virtual CI recorded; Step 09 AML/PEP/Sanctions gate blocks credit decision until complete. |
| `AC-0003` | `BP-001 STEP-0012`–`0015` | Bank Statement, Borrowing, DSCR, Financial, Cash Flow, and Ratio analyses recorded; Step 15 Compliance File Review Certification blocks CRECOM until signed off. |
| `AC-0004` | `BP-001 STEP-0016`–`0019` | Wednesday CRECOM agenda enforces Tuesday readiness cutoff & defers late files; insurance quote & final requirements tracked; Step 19 same-day CAD-to-CRO notification logged. |
| `AC-0005` | `BP-001 STEP-0020`–`0024` | LCPS, TILA, NOA, and DRF generated; Step 22 email sent with configurable CCs; Step 23 loan document preparation blocked until written `APPROVED` evidence recorded; signing & PDCs tracked. |
| `AC-0006` | `BP-001 STEP-0025`–`0029` | Insurance policy & Funding Closing Form confirmed; Step 27 disbursement executes inside atomic DB transaction with idempotency key & maker-checker; LMS booking & Accounting PDC handoff completed. |
| `AC-0007` | `BP-001 STEP-0030`–`0034` | Notarization, LMS upload, physical file storage custody, AMLA/CIC reporting, and DST reporting logged; CAD closeout leaves Loan, Repayment, and Collection lifecycles active (`RULE-0010`). |
| `AC-0008` | `BP-002 STEP-0035`–`0043` | Four overlapping monthly AR cycles (2nd, 10th, 17th, 25th) generated; obligation-level reminders (-12d, -11d, -9d, -8d) sent; -7d extension cutoff & -5d AR disposition enforced; -2d Check Deposit Request requires 2 distinct authorized signatures; clearing/return routed accurately. |
| `AC-0009` | `BP-003 STEP-0044`–`0052` | Written-only extension requests accepted on/before -7d; screening rejects restructured/>PSM/late; Finance Manager decides within 24h (0 fee on decline); unpaid fees auto-lapse at -5d; paid requests trigger pull-out form, client confirmation, Finance hold, and Master Check Register/LMS update before -2d. |
| `AC-0010` | `BP-004 STEP-0053`–`0062` | Returned cheques trigger Bounced Cheque Report & mandatory Notice of Dishonor; Track A settles/re-dates or requires agreed schedule for partial payments; Track B opens at 48h/no-contact (field visit, LBC demand, payment collection); 2nd bounce notifies Legal while retaining Collections ownership; 30d no-progress gates formal Legal endorsement. |

## Related
- [[Home]]
- [[Preliminary Acceptance Test Register]]
- [[Requirements Traceability Matrix]]
