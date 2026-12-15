---
title: RBAC Root Cause Analysis
tags: [finex, phase-6.1, rbac, rca]
date: 2026-12-15
---

# RBAC Root Cause Analysis (Phase 6.1)

1. **Hardcoded Sidebar Whitelist (`resources/js/components/navigation-rail.tsx`):** `primaryItems` filtered `APPLICATION_REGISTRY` with `.includes(app.id)` restricted to 10 hardcoded IDs, hiding Executive, CRM, Servicing, Collections, Accounting, Legal, Compliance, Operations, Org Chart, Reports, Roles, Permissions, Departments, Audit Logs, Security Events, and Settings.
2. **Hardcoded `/dashboard` Redirects (`DevQuickLoginController.php`, `FortifyServiceProvider.php`, `routes/web.php`):** Login, 2FA, Quick Login, and `/dashboard` always routed to generic `AdminDashboardController` instead of resolving role-specific dashboards (e.g., CEO -> `/executive/dashboard`, System Administrator -> `/admin`).
3. **Incomplete Role Permission Grants (`EnterpriseOrgAndRbacSeeder.php`):** `System Administrator` had 30 permissions (missing `roles.*`, `permissions.*`, `departments.manage`, `positions.*`, `audit-logs.view`, `security-events.*`, `settings.*`, `workflows.*`, `sla.*`), and `CAD Manager` (3), `Compliance Officer` (3), `IT Technician` (2) lacked full workspace permissions.
4. **14 Active Departments vs 10 Official REV. 2026.13 Departments:** Phase 3 `DepartmentSeeder` created `DEPT-EXEC`, `DEPT-CR`, `DEPT-LDOC`, `DEPT-ADM` alongside the 10 official REV. 2026.13 departments. Added `departments.unit_type` (`official_department` vs `executive_unit` / `legacy_unit`) without breaking FKs.
5. **Client-Side Registry Drift:** Frontend `app-registry.ts` maintained its own visibility rules instead of consuming server-authorized capabilities via `HandleInertiaRequests`.
