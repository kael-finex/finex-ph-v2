---
doc_id: DOC-WF-COL-LEG
title: Legal Endorsement Process
tags: [finex, phase-1, collections, legal, bp-004]
status: active
version: 1.0
---

# Legal Endorsement Process

## Legal Notification vs. Legal Endorsement (Mermaid)

```mermaid
flowchart TD
    B1[1st Bounced Cheque] --> NOD[Mandatory Notice of Dishonor]
    NOD --> B2{2nd Bounced Cheque?}
    B2 -->|Yes| NOTIF[Step 08: Notify Legal - Collections Retains Ownership]
    NOTIF --> SERV[Step 09: Keep Servicing Account]
    SERV --> G30{30 Days from 1st Bounce with No Progress?}
    G30 -->|Yes| END[Step 10: Formal Legal Endorsement -> Transfer File to Legal]
    END --> REM[Legal Counsel Determines Remedy: BP 22 / Small Claims / Estafa]
```

## Restrictions & Open Questions
- **No Automated Legal Case Selection:** Remedy selection (BP 22, small claims, estafa) must be determined by authorized legal counsel.
- **Unresolved (`PENDING VERIFICATION`):** Definition of "progress" (`Q-0047`), 30-day calculation (`Q-0048`), reset conditions (`Q-0049`), and partial payment impact.

## Related
- [[Track B - Formal Demand]]
- [[Open Questions Register]]
- [[Compliance Validation Questions]]
