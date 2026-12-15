---
title: Enterprise Authorization Architecture
tags: [finex, phase-6.1, authorization]
date: 2026-12-15
---

# Enterprise Authorization Architecture

`App\Domain\Auth\EnterpriseAuthorizationService` is the single authoritative source of truth shared into Inertia via `HandleInertiaRequests`:
- `auth.primary_role` — Resolved primary role
- `auth.default_dashboard` — Role-specific dashboard route (or authorized `user.default_workspace`)
- `auth.applications` — Server-filtered enterprise application catalog
- `auth.sod_restrictions` — Active Separation-of-Duties notices
- `diagnoseUser()` — Read-only Access Diagnostics payload (`/admin/access-diagnostics`)
