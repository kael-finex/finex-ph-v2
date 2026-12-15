---
doc_id: DOC-WF-XD-AUTO
title: Automation Opportunities
tags: [finex, phase-1, automation]
status: proposed
version: 1.0
---

# Automation Opportunities Register

> [!IMPORTANT]
> All items below are **PROPOSED** software capabilities (except `AUTO-0009`, which is explicitly identified as an LMS automation opportunity in `BP-002`). **Do not automate legal decisions or financial approvals requiring authorized human judgment.**

| Auto ID | Opportunity | Target Process | Guardrail |
|---|---|---|---|
| `AUTO-0001` | Automated task assignment & departmental handoff routing | BP-001–004 | Backend RBAC enforced |
| `AUTO-0002` | Document completeness checklist validation | BP-001 Step 03 | Blocks cost logging until 100% |
| `AUTO-0003` | Phase TAT countdowns & SLA breach escalation alerts | BP-001–004 | Pending business vs. calendar hour rules |
| `AUTO-0004` | Tuesday CRECOM readiness validation & Wednesday agenda generation | BP-001 Step 16 | Human committee decision required |
| `AUTO-0005` | Client approval email tracking & reminder nudges | BP-001 Step 22 | Written `APPROVED` required |
| `AUTO-0006` | Collection cycle generation (2nd, 10th, 17th, 25th) & AR projection prep | BP-002 Step 01 | Idempotent scheduled jobs |
| `AUTO-0007` | Obligation-level reminder drafting & scheduling (-12d) | BP-002 Step 02 | Cycle isolation enforced |
| `AUTO-0008` | **Scheduled Repayment Reminder Emails (-11d)** | BP-002 Step 03 | *Explicitly identified in source* |
| `AUTO-0009` | Extension -7d cutoff enforcement & -5d unpaid auto-lapse | BP-003 E1, E5 | Finance Manager decision remains human |
| `AUTO-0010` | Bounced cheque flagging, Notice of Dishonor tasking & 2nd-bounce Legal alert | BP-004 Steps 01, 02, 08 | Legal counsel determines remedy |
| `AUTO-0011` | Immutable audit event generation & management dashboard KPIs | All Modules | RDB remains source of truth |

## Related
- [[Real-Time Architecture Requirements]]
- [[Workflow Engine Requirements]]
- [[Notification Matrix]]
