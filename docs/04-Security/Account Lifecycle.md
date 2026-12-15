---
doc_id: DOC-P3-LIFE-001
title: Account Lifecycle
tags: [finex, phase-3, auth, lifecycle]
status: active
version: 1.0
---

# Account Lifecycle (`AccountStatus` Enum & `AccountLifecycleService`)

- **States:** `pending_activation`, `active`, `suspended`, `disabled`, `locked`.
- **Provisioning:** Admin provisions user -> `AccountStatus::PendingActivation`, 64-char random token hashed with SHA-256 (`activation_token_hash`), 24h expiry (`activation_expires_at`).
- **Activation:** User visits `/activate-account/{token}` and sets password -> transitions to `active`, clears token hash.
- **Suspension / Disabling:** `AccountLifecycleService::transitionStatus()` updates status, revokes all database sessions (`revokeAllSessions()`), and logs both `AuditLog` and `SecurityEvent`.

## Related
- [[Authentication Implementation]]
- [[Audit Logging Implementation]]
