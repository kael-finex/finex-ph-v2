---
doc_id: DOC-P3-ROLE-001
title: Role Assignment Rules
tags: [finex, phase-3, rbac, roles]
status: active
version: 1.0
---

# Role Assignment Rules

- **Privileged MFA Roles:** `System Administrator`, `Security Administrator`, `Executive Approver`, `Finance Approver`, `Credit Committee Approver`, `Compliance Officer`.
- **Last-Admin Protection:** `UserPolicy::canRemoveSystemAdminRole()` prevents suspending, disabling, or removing `System Administrator` from the last active System Administrator.
- **Password Confirmation:** Role assignment (`PUT /admin/users/{user}/roles`), status changes, and session revocation require `password.confirm` middleware.

## Related
- [[RBAC Implementation]]
- [[Segregation of Duties]]
