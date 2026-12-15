---
doc_id: DOC-P3-RBAC-001
title: RBAC Implementation
tags: [finex, phase-3, rbac]
status: active
version: 1.0
---

# RBAC Implementation

- **Package:** `spatie/laravel-permission` `8.6.3` with `PermissionRegistrar` and Eloquent `HasRoles` on `User`.
- **Policies:** `UserPolicy`, `DepartmentPolicy`, `RolePolicy`, `AuditLogPolicy`, `SecurityEventPolicy`, `AppSettingPolicy` registered in `AppServiceProvider`.
- **SoD Foundation:** `SegregationOfDutiesService` enforces `maker != checker`, independent multi-approver counts, department-scoped approvals, `ApprovalAuthority` amount/validity checks, and `TemporaryDelegation` window checks.
- **Deny-by-Default:** No global admin bypass; `System Administrator` and `Security Administrator` have distinct, scoped permissions.

## Related
- [[Permission Register]]
- [[Role Assignment Rules]]
- [[Authorization Architecture]]
