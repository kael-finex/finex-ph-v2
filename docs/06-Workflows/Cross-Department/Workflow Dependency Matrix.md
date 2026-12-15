---
doc_id: DOC-WF-XD-DEP
title: Workflow Dependency Matrix
tags: [finex, phase-1, dependencies]
status: active
version: 1.0
---

# Workflow Dependency Matrix

| Upstream Workflow / Step | Downstream Workflow / Step | Dependency Type | Condition |
|---|---|---|---|
| `BP-001 STEP-0003` | `BP-001 STEP-0004+` | Mandatory Gate | 100% Endorsement Pack completeness before costs incurred |
| `BP-001 STEP-0009` & `STEP-0015` | `BP-001 STEP-0016` | Mandatory Gate | AML screening & Compliance Certification before CRECOM |
| `BP-001 STEP-0022` | `BP-001 STEP-0023` | Mandatory Gate | Client written `APPROVED` before loan document preparation |
| `BP-001 STEP-0029` | `BP-002 STEP-0035` | Data Dependency | Encoded PDCs feed AR Projection cycles |
| `BP-002 STEP-0040` (-7d) | `BP-003 STEP-0044` (E1) | Branching Gate | Written extension requests on/before -7d enter BP-003 |
| `BP-003 STEP-0052` (E9) | `BP-002 STEP-0042` (-2d) | Hard Deadline | Master Check Register & LMS updated before -2d Deposit Request |
| `BP-002 STEP-0043` (Due) | `BP-004 STEP-0053` | Exception Trigger | Returned cheque triggers Post-Due Collection |
| `BP-004 STEP-0060` (2nd bounce) | `BP-004 STEP-0062` (30d) | Escalation Path | Notification only at 2nd bounce; formal endorsement at 30d no-progress |

## Related
- [[Business Process Overview]]
- [[Department Handoff Matrix]]
- [[Exception Handling Matrix]]
