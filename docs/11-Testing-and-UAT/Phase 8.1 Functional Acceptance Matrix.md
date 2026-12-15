# Phase 8.1 Functional Acceptance Matrix

**Branch:** `feature/phase-8.1-functional-verification`
**Date:** 2026-12-16
**Baseline:** `c5d1aba` (`feature/phase-8-operational-completeness`)

## Classification Legend
- **PASS:** Verified end-to-end via automated tests and/or authenticated browser execution.
- **PARTIAL:** Functional, with minor edge cases or non-blocking visual findings noted.
- **POLICY BLOCKED:** Intentionally held in draft/pending state awaiting management approval.
- **ENVIRONMENT BLOCKED:** Blocked by external/runtime environment constraints.
- **NOT TESTED:** Not executed in this session.

## Feature Matrix

| Domain / Feature | Status | Evidence / Verification | Notes |
|---|---|---|---|
| 75 Industry Templates Reconciliation | **PASS** | `reconcile_75.py` (0 mismatches across 75 industries, 26 Endorsement, 22 Completion, 375 Proposed) | 13 legacy industries without templates display unmapped warning |
| Leads Pipeline (Kanban, List, Filters, Drag-Drop) | **PASS** | `CrmLeadController`, `crm/leads/index.tsx`, Browser verified | Added employee & stage filters + `AbortController` |
| Dynamic 3-Step Create Lead + 75-Industry Preview | **PASS** | `IndustryChecklist75Test`, Browser verified across 5 industries | Non-blocking Lead creation; 0 console errors |
| Lead Detail (`Requirements & Documents`, Follow-up, Notes) | **PASS** | `crm/leads/show.tsx`, `IndustryChecklist75Test` | Added `next_follow_up_at`, `borrowing_data_notes`, N/A justification |
| Industry Change Preservation & Superseded Audit | **PASS** | `IndustryChecklist75Test` | Preserves common items & uploaded docs; marks obsolete items `is_superseded = true` |
| Document Lifecycle (Private Upload/Download, Role Separation, IDOR) | **PASS** | `PrivateDocumentService`, `IndustryChecklist75Test` | CRO blocked from CAD verification; outsider receives `403` |
| Lead-to-Opportunity Conversion Carry-Over | **PASS** | `PipelineTransitionService`, `IndustryChecklist75Test`, Browser verified | Idempotent; preserves template, docs, statuses, remarks |
| Opportunities Workspace (8 Stages, 15 Tabs) | **PASS** | `OpportunityController`, `opportunities/show.tsx`, Browser verified | 4 progress bars + 53 carried-over items verified |
| Industry Requirements Admin (`/settings/lending/industries`) | **PASS** | `IndustryRequirementsAdminController`, Browser verified | Added Add Industry, Toggle Active, Responsible Role, Policy-Approval SoD |
| Role-Based Access & Dashboards | **PASS** | `ExecutiveDashboardController`, Browser verified (SysAdmin, CEO, CRO) | SysAdmin `403` on `/crm/leads`; CEO lands on `/executive/dashboard` |
| Real-Time WebSocket Auth (`wss://finex.test:8443`) | **PARTIAL** | `POST /broadcasting/auth` returned `200`, 0 console errors | Reverb & Redis daemons running; dual-session live Kanban frame push requires 2 concurrent browsers |
| Responsive Viewports (1920..390px) & Light/Dark Mode | **PARTIAL** | All 6 viewports had 0 page-level horizontal overflow | Light mode clean; Dark mode `.dark` class toggled but visual background remained light in screenshot |
| Draft Industry-Specific Mandatory Gates | **POLICY BLOCKED** | `provisional_draft` / `draft_internal_approval` | Intentionally non-blocking pending management sign-off (OQ-066) |

## Related Notes
- [[Phase 8.1 Source Reconciliation Report]]
- [[Phase 8.1 Role-Based Access Verification Report]]
- [[Phase 8.1 Multiuser Synchronization Report]]
- [[Phase 8.1 Browser Verification Report]]
- [[Phase 8.1 Completion Report]]
- [[Phase 9 Stakeholder UAT Preparation]]
