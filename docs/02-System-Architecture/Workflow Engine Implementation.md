---
doc_id: DOC-P4-WF-IMP
title: Workflow Engine Implementation
tags: [finex, phase-4, workflow-engine]
status: active
version: 1.0
---

# Workflow Engine Implementation

- **Definitions & Versioning:** `WorkflowDefinitionService` manages draft creation, reachability validation of mandatory gates, immutable publishing (`is_locked = true`), cloning into new draft versions, and retiring.
- **Instances & Registry:** `WorkflowInstanceService` validates subject aliases via `SubjectRegistry` (blocking arbitrary class names), pins instances to their starting `workflow_version_id`, and initializes SLA clocks.
- **Transitions:** `WorkflowTransitionService` enforces auth, active account, MFA, department membership, RBAC permission, `lockForUpdate()`, `version_lock`, idempotency (`UQ(idempotency_key)`), mandatory verified docs, completed tasks, independent approvals, audit logging, chatter system message, declarative automation, and post-commit `WorkflowSynchronized` broadcasts.
- **Seeded Templates:** `BP-001` (34 steps, Phases A–G), `BP-002` (9 steps), `BP-003` (9 steps), `BP-004` (10 steps) in `draft` template status, plus `WF-DEMO` (`published` synthetic demonstration).

## Related
- [[Workflow Engine Design]]
- [[Universal Kanban Implementation]]
- [[Phase 4 Completion Report]]
