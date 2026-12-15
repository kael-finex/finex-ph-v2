---
doc_id: DOC-P3-KSEC-001
title: Kanban Security Requirements
tags: [finex, kanban, security]
status: proposed
version: 1.0
---

# Kanban Security Requirements

1. **No Direct Status Patching:** Kanban drag-and-drop must never call generic `PATCH /status` endpoints; all moves invoke `WorkflowTransitionService`.
2. **Backend Validation:** Every transition verifies authentication, `active.account`, RBAC permission, department membership, record ownership, current state, mandatory documents, required tasks, approval authority, SoD/maker-checker, and optimistic/pessimistic concurrency locks.
3. **Sensitive Transitions:** Financial disbursements, dual-signature deposit requests, CRECOM decisions, and legal endorsements require explicit confirmation via `KanbanApprovalDialog` (and `password.confirm` where configured).
4. **Aggregate Protection:** Column counts and search suggestions are filtered by backend authorization policies before serialization.

## Related
- [[Universal Kanban Architecture]]
- [[Multi-Layer Security Architecture]]
- [[Authorization Architecture]]
