---
doc_id: DOC-SEC-CLS-001
title: Data Classification
tags: [finex, phase-1, security, data-classification]
status: proposed
version: 1.0
---

# Data Classification

| Level | Description | Examples | Controls |
|---|---|---|---|
| **Restricted / Confidential PII & Financial** | Borrower identities, financial statements, credit reports, AML/PEP hits, geo-tagged photos, PDC numbers | `BP-001`–`BP-004` records | Field-level RBAC, masking, private storage, no external AI indexing |
| **Internal Operational** | Workflow statuses, TATs, AR cycle schedules, task queues | Dashboards, workflow logs | Authenticated dept/role scoping |
| **Public / Marketing** | Login/welcome shell | Public landing | No borrower or internal data |

## Related
- [[Document Security Requirements]]
- [[Preliminary Security Requirements]]
