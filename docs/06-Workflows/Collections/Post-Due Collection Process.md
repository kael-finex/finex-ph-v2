---
doc_id: DOC-WF-COL-POST
title: Post-Due Collection Process
tags: [finex, phase-1, workflow, collections, bp-004]
status: active
version: 1.0
---

# BP-004 — Collection Process: Post-Due (Steps 01–10)

**Workflow ID:** `WF-004` | **Steps:** `10` (`STEP-0053` to `STEP-0062`) | **Verification:** `SOURCE-EXTRACTED`

```mermaid
flowchart TD
    DEP[Cheque Deposited on Due Date] -->|Cleared| NORM[Remain in Normal Cycle]
    DEP -->|Returned| T01[Step 01: Bounced Cheque Report]
    T01 --> T02[Step 02: Mandatory Notice of Dishonor]
    T02 --> T03[Step 03: Contact Client for Repayment]
    T03 -->|Client Responds| TA["Track A: Settle & Re-date (Step 04)"]
    T03 -->|No Contact / No New Date / 48h| TB["Track B: Field Visit, Demand & Legal (Steps 05-10)"]
```

## Tracks
- [[Track A - Settlement and Redating]] (`STEP-0053`–`STEP-0056`, Steps 01–04)
- [[Track B - Formal Demand]] (`STEP-0057`–`STEP-0062`, Steps 05–10)
- [[Bounced Cheque Process]]
- [[Legal Endorsement Process]]

## Related
- [[Home]]
- [[Pre-Due Collection Process]]
- [[Collection Workflow Matrix]]
