---
doc_id: DOC-P3-ROAD-001
title: Updated Development Roadmap
tags: [finex, roadmap, phases]
status: active
version: 2.0
---

# Updated Development Roadmap (Phases 0–9)

## 2026-12-17 Opportunity acceptance checkpoint

- Revised 13-stage Opportunity workflow is locally activated and visible in the stakeholder-facing application.
- Server-side stage metadata, handover gates, return-to-CRO filtering, SLA display, documentation evidence controls, and disbursement lifecycle endpoints are implemented.
- Independent acceptance remains conditional pending policy documents, full isolated browser workflow evidence, complete role-mapping sign-off, and the full regression/audit suite.
- Collections remains deferred and unchanged.
- Final regression remediation is green: 172 PHPUnit tests, 161 passed, 11 skipped, 1,260 assertions; 19 focused Opportunity tests passed with 229 assertions. The active catalog is nine official roles; Accounting remains a permissioned archived compatibility role so existing Accounting assignments and functionality are preserved.
- Targeted Composer remediation is complete for the previously reported Guzzle/Symfony advisories; `composer audit` and `npm audit` are clean. Full authenticated browser acceptance and policy-document sign-off remain conditional.
- A repository Playwright harness was added with no stored credentials; `npm run test:e2e` passes the FINEX login-shell smoke test against `https://finex.test`.
- Active roles remain the nine official TARGET roles; Accounting remains an archived, permissioned compatibility role. The 11 skipped tests are optional Fortify registration/email-verification coverage disabled by configuration.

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
