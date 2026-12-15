---
doc_id: DOC-WF-XD-NOTIF
title: Notification Matrix
tags: [finex, phase-1, notifications]
status: active
version: 1.0
---

# Notification Matrix

| Notif ID | Trigger / Step | Recipients | Channel | Status |
|---|---|---|---|---|
| `NOTIF-0001` | `BP-001 STEP-0001` Endorsement | CAD Receiving Officer | In-app / Real-time (Reverb) | PROPOSED |
| `NOTIF-0002` | `BP-001 STEP-0003` Incomplete Return | CRO | In-app / Email | PROPOSED |
| `NOTIF-0003` | `BP-001 STEP-0011` Virtual CI Scheduled | CRO | In-app / Email | SOURCE-EXTRACTED |
| `NOTIF-0004` | `BP-001 STEP-0019` Same-day Approval | CRO | In-app / Email | SOURCE-EXTRACTED |
| `NOTIF-0005` | `BP-001 STEP-0022` Approval Email | Client + Configurable Internal CC | Email | SOURCE-EXTRACTED |
| `NOTIF-0006` | `BP-002 STEP-0037` -11d Reminder | Borrower | Email | SOURCE-EXTRACTED (Auto target) |
| `NOTIF-0007` | `BP-002 STEP-0038` -9d Reminder | Borrower | Approved Viber/WhatsApp | SOURCE-EXTRACTED |
| `NOTIF-0008` | `BP-003 STEP-0047` Conditional Approval | Client | Standardized Email | SOURCE-EXTRACTED |
| `NOTIF-0009` | `BP-003 STEP-0050` Extension Confirmed | Client | Standardized Email | SOURCE-EXTRACTED |
| `NOTIF-0010` | `BP-004 STEP-0054` Notice of Dishonor | Client | Legal-approved Service | SOURCE-EXTRACTED |
| `NOTIF-0011` | `BP-004 STEP-0060` 2nd Bounce | Chief Compliance Officer / Legal | Internal Notification | SOURCE-EXTRACTED |

## Related
- [[Real-Time Architecture Requirements]]
- [[Automation Opportunities]]
