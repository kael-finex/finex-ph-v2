---
doc_id: DOC-P3-ROAD-001
title: Updated Development Roadmap
tags: [finex, roadmap, phases]
status: active
version: 2.0
---

# Updated Development Roadmap (Phases 0–9)

## 2026-12-18 Kanban card visual correction

- The shared Lead, Opportunity and workflow Kanban card now uses 360px desktop columns and card-width-responsive identity layout. Below 380px card width, employee identity and required role stack so names and roles wrap legibly.
- Employee avatars retain the authorized profile popover; initials exclude parenthetical role suffixes. Returned state uses a Lucide icon. Requirement progress, action contrast and footer date wrapping were corrected in both themes.
- Live FINEX browser measurement: 360px column, 321px card, 287px identity section at the current viewport. Light and dark visual checks confirmed readable employee/role text and action contrast. Further multi-viewport visual acceptance remains to be completed.
- [[FINEX Design System]]

## 2026-12-17 Opportunity acceptance checkpoint

- Revised 13-stage Opportunity workflow is locally activated and visible in the stakeholder-facing application.
- Server-side stage metadata, handover gates, return-to-CRO filtering, SLA display, documentation evidence controls, and disbursement lifecycle endpoints are implemented.
- Independent acceptance remains conditional pending policy documents, full isolated browser workflow evidence, complete role-mapping sign-off, and the full regression/audit suite.
- Collections remains deferred and unchanged.
- Final regression remediation is green: 172 PHPUnit tests, 161 passed, 11 skipped, 1,260 assertions; 19 focused Opportunity tests passed with 229 assertions. The active catalog is nine official roles; Accounting remains a permissioned archived compatibility role so existing Accounting assignments and functionality are preserved.
- Targeted Composer remediation is complete for the previously reported Guzzle/Symfony advisories; `composer audit` and `npm audit` are clean. Full authenticated browser acceptance and policy-document sign-off remain conditional.
- A repository Playwright harness was added with no stored credentials; `npm run test:e2e` passes the FINEX login-shell smoke test against `https://finex.test`.
- Active roles remain the nine official TARGET roles; Accounting remains an archived, permissioned compatibility role. The 11 skipped tests are optional Fortify registration/email-verification coverage disabled by configuration.

## 2026-12-17 Post-stabilization collaboration enhancement checkpoint

- Employee identity foundation is available through the existing `employee_profiles` model: private avatar storage, display title and employee-code sharing, authorized directory profile JSON, and a profile settings upload/remove flow. Avatar files remain on the private local disk and are streamed only after directory authorization.
- Workflow task cards and task tables now expose required role, assigned employee, role/department context and delegation metadata through the existing workflow task system. Role mismatches and non-operational assignees are rejected server-side; delegation is audited, role-checked and not an approval-authority transfer.
- Workflow Kanban cards open a secure record-detail modal backed by `GET /workflows/instances/{instance}/details`. The endpoint reuses existing workflow authorization and returns only workflow summary, task assignment metadata and chatter updates. The live authenticated browser verified the profile and task workspaces; the live account currently has no workflow instances/tasks, so card-modal persistence could not be exercised without mutating shared data.
- Record comments support same-record threaded replies through `parent_comment_id`; cross-record reply targets are rejected. Comment and delegation changes reuse `WorkflowSynchronized` on authorized user/department channels and contain only minimal workflow metadata.
- Unresolved responsibility mappings remain inactive; automation does not assign a required-role task to an employee who does not hold that active role. No new role, pipeline, notification system or Collections behavior was introduced.
- New schema migrations were applied only after a verified SQL backup: `2026_12_17_120000_add_employee_avatar_metadata`, `2026_12_17_120100_add_collaboration_assignment_metadata_to_workflow_tasks`, and `2026_12_17_120200_add_threads_to_record_comments`. Backup: `C:\Users\it\Documents\Sites\Finex-QA\backups\finex-pre-threaded-comments-20261217.sql`.
- Targeted collaboration regression evidence: **6 passed, 24 assertions** across employee identity, role-constrained tasks, record-details authorization, delegation, threaded comments, and prior approvals/documents/chatter/SLA coverage. TypeScript and production Vite build pass; file-scoped Pint pass. Full-suite rerun remains the final handoff step.

## 2026-12-17 Canonical CRM collaboration integration checkpoint

- Lead and Opportunity Kanban cards now use the same collaboration modal contract as workflow records. The Lead route is `/crm/leads/{lead}/collaboration`; the Opportunity route is `/opportunities/{loanApplication}/collaboration`.
- Live browser evidence: an authenticated Lead card (`LD-SENI1YS`) opened the modal and displayed real record status, stage, department, assigned employee, Overview, Updates, Tasks, Documents and Activity tabs. The live Opportunity board displayed all 13 canonical FLSC columns but contained no cards, so no shared Opportunity record was created solely for testing.
- Canonical collaboration endpoints return authorized tasks, comments, documents, activities, mention candidates and audit counts. Comments and mentions remain record-scoped and authorization-checked; realtime reuse remains on existing `WorkflowSynchronized` channels.
- Regression evidence: **178 PHPUnit tests, 167 passed, 11 skipped, 1,293 assertions**; focused collaboration suite **7 passed, 32 assertions**; Playwright smoke **1 passed**; TypeScript, production build, Composer audit, npm audit and scoped Pint passed. `npm run check` remains blocked by the repository's existing 357-file formatting backlog, and no `npm run lint` script is defined.
- Collaboration acceptance remains conditional for isolated QA database/browser mutation testing, Opportunity-card browser evidence, two-browser Reverb verification, and unimplemented rich-text/attachment/reaction/pinning/edit-history and advanced task lifecycle features. Collections remains unchanged and deferred.

## 2026-12-17 Monday-style record workspace correction checkpoint

- The former summary collaboration dialog was replaced by a large responsive split-panel record workspace. The fixed header shows pipeline, readable stage/status/priority, reference, department, phase/step and responsible employee; the left panel contains record sections and the right panel contains Updates, Tasks, Notes, Attachments and Activity.
- `Open Full Record` was removed from the modal. Existing direct Lead and Opportunity URLs remain available for bookmarks and notifications, while normal record work is now presented in the Kanban workspace.
- Lead in-panel operations include authorized field editing, save feedback, checklist progress, requirement upload, workflow actions, notes, comments, tasks, delegation and audit history. Opportunity details, checklist review, workflow actions and collaboration use the same canonical endpoint contract.
- Employee profile popovers now render in a body portal with viewport collision positioning; parenthetical role suffixes produce correct initials and Kanban cards avoid repeated role labels.
- Live browser verification opened a real Lead card and showed the workspace, section selector, editable Lead fields, fixed header and all collaboration tabs. Opportunity card verification remains blocked because the live Opportunities board has no records. Collections remains unchanged.

## 2026-12-18 authorization feedback and Kanban navigation checkpoint

- Inertia authorization denials now return to the originating workspace with the existing global Sonner flash-toast instead of replacing the FINEX shell with a full Laravel 403 page. Server-side authorization and record restrictions are unchanged; non-Inertia/API responses retain their normal status behavior.
- Kanban boards now support Ctrl+wheel horizontal navigation. The gesture prevents browser zoom and translates wheel movement into board scrolling; ordinary wheel behavior remains unchanged.
- Regression coverage includes an unauthorized Lead mutation over an Inertia request, asserting redirect, flash message and unchanged persisted data. TypeScript/Vite build and focused authorization test passed.

- **Phase 0–2 (Completed):** Environment setup, Business Process Engineering (`62` steps), System Architecture & Database Design.
- **Phase 3 (Current — Completed + Shell Extensions):** Authentication, RBAC/SoD, Audit Logging, Redis/Reverb, Enterprise Application Shell, Application Launcher, Department Switcher, Permission-aware Navigation, and View-Switching Foundation.
- **Phase 4:** Universal Workflow Engine, Universal Kanban Engine (`dnd-kit`), Secure Workflow Transitions, Document Management, Activity Scheduling, Chatter, Record Followers, and SLA Monitoring.
- **Phase 5:** Credit Assessment Kanban (`Phase A`–`Phase G` / 34 steps), Credit Committee Kanban, Compliance Kanban, and Insurance Kanban.
- **Phase 6:** Loan Documentation, Loan Booking, Atomic Loan Disbursement, and Loan Servicing views (LoanDisk-inspired).
- **Phase 7:** Collection Kanban (Pre-Due & Post-Due Tracks A/B), Extension Request Kanban (`BP-003`), Cheque Management Kanban, and Legal Endorsement Kanban.
- **Phase 8:** Advanced real-time collaboration, workflow automation jobs, and approved communication integrations.
- **Phase 9:** Graph views, Pivot views, Portfolio analytics, Department dashboards, and Financial reports.

## Related
- [[Development Roadmap]]
- [[Module View Availability Matrix]]
- [[Home]]
