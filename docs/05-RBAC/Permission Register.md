---
doc_id: DOC-P3-PERM-001
title: Permission Register
tags: [finex, phase-3, rbac, permissions]
status: active
version: 1.0
---

# Implemented Permission Register (`RolePermissionSeeder`)

- **Phase 3 Active Permissions (28):** `users.view`, `users.create`, `users.update`, `users.activate`, `users.suspend`, `users.disable`, `users.reset-password`, `users.revoke-sessions`, `users.assign-roles`, `departments.view`, `departments.create`, `departments.update`, `departments.deactivate`, `positions.view`, `positions.manage`, `roles.view`, `roles.create`, `roles.update`, `roles.assign`, `permissions.view`, `permissions.manage`, `audit-logs.view`, `audit-logs.export`, `security-events.view`, `security-events.review`, `settings.view`, `settings.manage`, `notifications.view`.
- **Seeded Future Business Capabilities (14, inactive until Phase 4+):** `loan-applications.*`, `credit-assessment.review`, `compliance.screen`, `credit-committee.approve`, `disbursements.*`, `collections.assign`, `extensions.approve`, `documents.download`, `reports.export`.

## Related
- [[RBAC Implementation]]
- [[Preliminary Permission Matrix]]
