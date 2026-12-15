---
doc_id: DOC-P3-KAN-001
title: Universal Kanban Architecture
tags: [finex, kanban, workflow-engine]
status: proposed
version: 1.0
---

# Universal Kanban Architecture

One universal Kanban engine powers all applicable Finex business processes (`BP-001`–`BP-004`, internal tasks, admin requests, security events), driven directly by `workflow_versions` and `workflow_steps`.

## Capabilities
- **Dynamic Columns:** Stage ID, sequence, color, description, collapsible state, and authorized record counts.
- **Credit Assessment Dual-Grouping:** Authorized users can toggle between **7 Phase-level columns** (`Phase A`–`Phase G`) and **34 Step-level columns** (`STEP-0001`–`STEP-0034`). CAD closeout (`Phase G`) remains strictly separate from Loan repayment completion.
- **Accessible Drag-and-Drop & Keyboard Transitions:** Built on `dnd-kit` (evaluated for React 19 compatibility in Phase 4) plus keyboard-accessible `KanbanTransitionDialog`.
- **Lazy Loading & Performance:** Per-column server-side pagination, horizontal scroll, no full-dataset browser loads.
- **Fail-Safe Rollback:** Every card drop invokes the backend Workflow Transition Service; failed/unauthorized transitions revert the card position and display an actionable rejection reason.

## Related
- [[Kanban Card Specification]]
- [[Kanban Security Requirements]]
- [[Real-Time Kanban Synchronization]]
- [[Workflow Engine Design]]
