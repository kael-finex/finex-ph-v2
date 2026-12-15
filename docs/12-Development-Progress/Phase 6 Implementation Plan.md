---
title: Phase 6 Implementation Plan
tags: [finex, phase-6, plan]
date: 2026-12-15
---

# Phase 6 Implementation Plan

1. **Batch 1 — Baseline & Branch:** Create `feature/phase-6-functional-completion-uat`, verify full regression suite, clean temporary credential scripts.
2. **Batch 2 — Admin/CEO SoD & Official Org Chart:** Enforce Separation of Duties between `System Administrator` and `Chief Executive Officer` in `EnterpriseOrgAndRbacSeeder`, implement `OrganizationChartController` + `/organization/chart`.
3. **Batch 3 — Enterprise View System & Reports Workspace:** Implement `EnterpriseViewShell` (`list`, `kanban`, `calendar`, `activity`, `timeline`, `graph`, `pivot`, search, group-by, sort, column visibility, CSV export, print) and `ReportsAnalyticsController` (`/reports`).
4. **Batch 4 — Source Document Forms & Disclosures:** Implement `OriginationExtendedController::formsIndex` (`/lending/applications/{id}/forms`) with structured forms for 4-Page KYC, External CI, CAM, Pioneer Insurance, and printable Truth in Lending Disclosure.
5. **Batch 5 — Executive Dashboard:** Expand `ExecutiveDashboardController` with real DB-backed portfolio, servicing, collections, SLA, approval, and legal KPIs.
6. **Batch 6 — E2E Scenarios A–N & Browser Verification:** Implement `Phase6ScenariosTest` and run full regression + authenticated browser verification.
7. **Batch 7 — UAT Package, Production Hardening, Obsidian & Graphify:** Document UAT scenarios, production readiness checklist, outstanding policy decisions, and sync Graphify.
