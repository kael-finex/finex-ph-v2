---
doc_id: DOC-P4-KAN-IMP
title: Universal Kanban Implementation
tags: [finex, phase-4, kanban]
status: active
version: 1.0
---

# Universal Kanban Implementation

- **Frontend Engine:** `resources/js/components/kanban/KanbanBoard.tsx` built with `@dnd-kit/core` (`PointerSensor` + `KeyboardSensor`), collapsible columns, horizontal scroll, card metadata (`reference_no`, `priority`, `department`, `assigned_user`, `documents_count`, `tasks_count`, `sla_status`), and keyboard `Move` trigger.
- **Grouping & Views:** Supports `stage`, `phase`, `step`, and `priority` grouping alongside `ViewSwitcher` (`kanban` ↔ `list`). Changing visual grouping (`priority`) does not trigger workflow transitions.
- **Security:** Drag-and-drop invokes `POST /workflows/instances/{id}/transition` through `WorkflowTransitionService`; invalid/unauthorized moves display actionable errors and leave the card in its authoritative backend column.

## Related
- [[Universal Kanban Architecture]]
- [[Kanban Security Requirements]]
- [[Workflow Engine Implementation]]
