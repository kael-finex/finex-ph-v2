---
doc_id: DOC-WF-COL-BNC
title: Bounced Cheque Process
tags: [finex, phase-1, collections, bounced-cheque, bp-004]
status: active
version: 1.0
---

# Bounced Cheque Process

```mermaid
flowchart LR
    RET[Returned Cheque from Clearing] --> RPT[Step 01: Bounced Cheque Report]
    RPT --> NOD[Step 02: Mandatory Notice of Dishonor]
    NOD --> CNT[Step 03: Contact Client]
    CNT -->|Settle & Re-date| PEN[Step 04: Penalties Cleared -> Normal Cycle]
    CNT -->|No Contact / No Date| TRB[Track B: Field Visit / LBC / 2nd Bounce Notice / 30d Legal]
```

## Key Controls
- **No Discretionary Exceptions:** Notice of Dishonor (`STEP-0054`) is mandatory for every returned cheque.
- **Data Integrity:** Track return reason, deposit date, cheque reference, outstanding amount, and delivery evidence.
- **Unresolved Items:** Penalty formula (`Q-0032`), redeposit (`Q-0046`), and cheque replacement (`Q-0045`).

## Related
- [[Post-Due Collection Process]]
- [[Track A - Settlement and Redating]]
- [[Track B - Formal Demand]]
