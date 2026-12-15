---
title: RBAC Principles
tags: [finex, rbac, security]
status: confirmed
---

# RBAC Principles

## Confirmed Requirements
- **Role-Based Access Control (RBAC):** Users receive permissions via roles managed through Spatie Laravel Permission (to be installed in Phase 1+).
- **Record-Level Permissions:** Access to loan records, borrower profiles, and tasks must be scoped by ownership, branch/unit, or assignment rules.
- **Field-Level Permissions:** Sensitive borrower and financial fields must be masked or restricted by role/permission.
- **Segregation of Duties (SoD):** Conflicting duties (e.g., loan origination vs. approval vs. disbursement) must be enforced so the same actor cannot self-approve.

## Proposed Implementation Approach
- *Proposed:* Implement Laravel Policies + dedicated SoD guards in backend domain services, never relying solely on frontend UI hiding.

## Related
- [[Home]]
- [[Security Principles]]
- [[Architecture Overview]]
