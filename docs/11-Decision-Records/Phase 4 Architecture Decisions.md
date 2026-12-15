---
doc_id: DOC-P4-ADR-001
title: Phase 4 Architecture Decisions
tags: [finex, phase-4, adr]
status: active
version: 1.0
---

# Phase 4 Architecture Decisions

| ADR ID | Decision | Rationale | Status |
|---|---|---|---|
| `ADR-0038` | Use `@dnd-kit/core` + `@dnd-kit/sortable` + `@dnd-kit/utilities` for Kanban drag-and-drop | React 19 compatible (`peerDependencies >=16.8.0`), accessible keyboard/pointer sensors, 0 npm vulnerabilities | Implemented |
| `ADR-0039` | Defer TanStack Table and FullCalendar; use existing Tailwind+Radix tables and custom Activity list/schedule views | Avoids duplicate/heavy frontend libraries while keeping bundle clean | Implemented |
| `ADR-0040` | Mark unscanned private uploads as `scanner_unavailable` at the quarantine boundary | Never falsely marks unscanned files as `clean` when no ClamAV daemon is present | Implemented |

## Related
- [[Phase 3 Architecture Decisions]]
- [[Phase 4 Completion Report]]
