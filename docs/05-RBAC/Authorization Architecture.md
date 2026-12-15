---
doc_id: DOC-P2-RBAC-ARCH
title: Authorization Architecture
tags: [finex, phase-2, rbac, authorization]
status: proposed
version: 1.0
---

# Authorization Architecture

Uses **Spatie Laravel Permission**, **Laravel Policies**, and **Laravel Gates** (installed in Phase 3+; not installed in Phase 2).

## Ten Authorization Enforcement Levels
1. **Module-Level:** Route middleware (`can:<module>.view`) + Policy `viewAny`.
2. **Department-Level:** `DepartmentMembership` scope in Policies & Eloquent query scopes.
3. **Record-Level:** Ownership/assignment checks (`assigned_to`, `endorsed_by`, department).
4. **Field-Level:** Inertia DTO/Resource filtering masking restricted financial/PII fields unless permitted.
5. **Document-Level:** `ApplicationDocumentPolicy::download` checking document type classification + role.
6. **Action-Level:** Explicit Policy methods (`return`, `endorse`, `disburse`, `reconcile`).
7. **Workflow Transition-Level:** `WorkflowTransitionGate` validating both step preconditions and actor permission.
8. **Approval Authority-Level:** Tiered limits (pending `Q-0016`) + committee/manager role checks.
9. **Export-Level:** `reports.export` permission + mandatory `AuditLogger` entry.
10. **WebSocket Channel-Level:** `routes/channels.php` callback using the same Policy checks.

## Segregation of Duties & Dual-Signature Enforcement
- **Deny-by-Default & Least Privilege:** `Gate::before` is not granted blanket bypasses; every permission is explicit.
- **No Self-Approval:** `disbursements` (`CHECK(prepared_by <> approved_by)`), `extensions` (screener != Finance Manager), and `deposit_requests` (`CHECK(prepared_by <> countersigned_by)` + `deposit_request_approvals` distinct `signer_id`).
- **Temporary Delegations:** Time-bounded `temporary_delegations` table (`starts_at`, `ends_at`, `revoked_at`) audited on grant and use.
- **No Hardcoded Names:** Zero employee names in code, seeders, or policies.

## Related
- [[Preliminary Permission Matrix]]
- [[Segregation of Duties]]
- [[Maker-Checker Requirements]]
