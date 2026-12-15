---
title: Phase 8 Acceptance Matrix
tags: [finex, phase-8, acceptance]
date: 2026-12-15
---

# Phase 8 Acceptance Matrix

| Module / Capability | Status | Automated Test | Notes |
|---|---|---|---|
| Leads 7-Stage Provisional Kanban & List | Fully Functional | `PipelineDrivenLendingTest` | Configurable in `pipeline_stages` (`OQ-PIPELINE-01`) |
| Lead Detail Workspace & Duplicate Detection | Fully Functional | `PipelineDrivenLendingTest` | `/crm/leads/{id}` |
| Idempotent Lead-to-Opportunity Conversion | Fully Functional | `PipelineDrivenLendingTest` | Preserves notes & creates `Client` + `LoanApplication` |
| Opportunities 8-Stage Canonical Kanban & List | Fully Functional | `PipelineDrivenLendingTest` | Strict approval & insurance gates enforced |
| 15-Tab Opportunity Detail Workspace | Fully Functional | `Phase7UnifiedLifecycleTest` | Backend forms & unified progress strip |
| Departmental Kanban Workspaces | Fully Functional | `Phase7UnifiedLifecycleTest` | `/departments/workspace` |
| Loan Servicing, PDCs, AR Projections, Extensions, Collections | Fully Functional | `LoanComputationAndServicingTest`, `CollectionsAndExtensionsTest` | Exact centavo precision |
| Accounting GL & COA | Policy-Blocked (Foundation) | `AccountingLegalPrivacyOpsTest` | `pending_accounting_policy` |
| Legal, Compliance, DPO Privacy, HR, Mktg, IT | Fully Functional | `AccountingLegalPrivacyOpsTest` | Legal-hold blocks DPO erasure |
| Role-Based Dashboards, Navigation & Access Diagnostics | Fully Functional | `EnterpriseRbacArchitectureTest` | All 22 roles verified |
