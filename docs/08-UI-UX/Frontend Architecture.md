---
doc_id: DOC-P2-FE-001
title: Frontend Architecture
tags: [finex, phase-2, frontend, inertia, react]
status: proposed
version: 1.0
---

# Frontend Architecture (Inertia.js v3 + React 19 + TypeScript)

- **Shell & Navigation:** Uses existing `AppLayout` (`app-sidebar-layout.tsx`) with role-filtered sidebar navigation. **Frontend permission checks are for presentation only; backend Policies/Gates remain authoritative.**
- **Core Workspaces:** Department Dashboards (Management, CAD, Finance, Collections, Compliance), Workflow Task Inbox, Application Detail (7-phase stepper + checklist + documents), Approval & Dual-Signature Modals, Collection & AR Cycle Workspace, and Notification Center (Laravel Echo + Reverb).
- **Data & UX Standards:** Server-driven pagination, search, and filters via Inertia partial reloads; FormRequest error binding; explicit loading/disabled states on financial actions (with client-generated idempotency tokens); WCAG-accessible Radix UI primitives; responsive layouts.
- **No UI Redesign in Phase 2:** Existing auth/settings/welcome pages remain untouched.

## Related
- [[Application Directory Structure]]
- [[Preliminary Screen Register]]
- [[WebSocket Architecture]]
