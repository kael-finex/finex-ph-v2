---
doc_id: DOC-WF-COL-TB
title: Track B - Formal Demand
tags: [finex, phase-1, workflow, collections, bp-004, track-b]
status: active
version: 1.0
---

# BP-004 Track B — No Contact, Field and Formal Demand (Steps 05–10)

```mermaid
flowchart TD
    OPEN[Track B Opens: 48h After Bounce / No Contact] --> S05[Step 05: Field Visit <= 48h]
    S05 --> S06[Step 06: Demand Letter by LBC - Outside Metro Manila]
    S06 --> S07[Step 07: Collect Payment against SOA]
    S07 -->|2nd Bounced Cheque| S08[Step 08: Notify Legal - Collections Retains File]
    S08 --> S09[Step 09: Keep Servicing Account & Notices]
    S09 --> G30{30 Days from 1st Bounce with No Progress?}
    G30 -->|Yes| S10[Step 10: Formal Endorse to Legal]
    G30 -->|No| S09
```

| Step ID | Orig # | Step Name | Responsible Role (Dept) | Rules, Timing & Outputs | Verification |
|---|---|---|---|---|---|
| `STEP-0057` | 05 | Field Visit | Collection Officer (`DEPT-010`) | Within 48h of bounce; business & residential addresses with SOA & demand letter; Legal/Compliance validation (`Q-0052`) | SOURCE-EXTRACTED |
| `STEP-0058` | 06 | Demand Letter by LBC | Collection Officer (`DEPT-010`) | Clients outside Metro Manila; Legal-approved letter, courier receipt, proof of delivery | SOURCE-EXTRACTED |
| `STEP-0059` | 07 | Collect Payment | Collection Officer (`DEPT-010`) | Record payment vs. SOA; partial payment requires agreed schedule | SOURCE-EXTRACTED |
| `STEP-0060` | 08 | Notify Legal | Collections & CCO/Legal (`DEPT-003`/`DEPT-004`) | `RULE-0023`: Triggered by 2nd bounced cheque; notification only, Collections retains ownership | SOURCE-EXTRACTED |
| `STEP-0061` | 09 | Keep Servicing the Account | Collection Officer & Collections Accounting Officer (`DEPT-010`) | Maintain Notice of Dishonor records for subsequent bounces & full collection history | SOURCE-EXTRACTED |
| `STEP-0062` | 10 | Endorse to Legal | Collections (`DEPT-010`) -> Legal (`DEPT-004`) | `RULE-0024` Gate: 30 days from 1st bounce with no progress; BP 22 / small claims / estafa determined by counsel (`Q-0047`–`Q-0051`) | SOURCE-EXTRACTED |

## Related
- [[Post-Due Collection Process]]
- [[Track A - Settlement and Redating]]
- [[Legal Endorsement Process]]
