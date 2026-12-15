---
doc_id: DOC-P3-ADR-001
title: Phase 3 Architecture Decisions
tags: [finex, phase-3, adr]
status: active
version: 1.0
---

# Phase 3 Architecture Decisions

| ADR ID | Decision | Rationale | Status |
|---|---|---|---|
| `ADR-0031` | Disable public self-registration (`Features::registration()`) and email verification; use 24h single-use activation tokens | Finex is an internal admin-provisioned enterprise application | Implemented |
| `ADR-0032` | Keep `SESSION_DRIVER=database` alongside Redis cache/queues | Enables instant server-side session revocation (`User::revokeAllSessions()`) upon account suspension | Implemented |
| `ADR-0033` | Enforce `nullOnDelete()` on `audit_logs.actor_id` and `security_events.user_id` | Preserves immutable audit history even if a test/unreferenced user record is deleted | Implemented |
| `ADR-0034` | Keep `envkit-apache.conf` untouched; harden `public/.htaccess` and `SecurityHeadersMiddleware` | Avoids breaking unrelated `envkit` sites without approval | Implemented |
| `ADR-0035` | Adopt Odoo/LoanDisk-inspired Universal View & Kanban architecture with Finex branding | Provides consistent Kanban/List/Form/Calendar/Pivot views without per-module workflow engines | Proposed (Shell in Phase 3) |
| `ADR-0036` | Evaluate `dnd-kit` for accessible drag-and-drop in Phase 4 alongside keyboard `KanbanTransitionDialog` | Ensures React 19 compatibility and WCAG accessibility before installing | Proposed (Phase 4) |
| `ADR-0037` | Separate `record_comments` (Chatter) from immutable `audit_logs` | Prevents collaboration noise from diluting security/financial audit trails | Proposed (Phase 4) |

## Related
- [[Phase 2 Architecture Decisions]]
- [[Phase 3 Completion Report]]
