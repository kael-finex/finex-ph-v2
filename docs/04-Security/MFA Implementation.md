---
doc_id: DOC-P3-MFA-001
title: MFA Implementation
tags: [finex, phase-3, mfa, security]
status: active
version: 1.0
---

# MFA Implementation

- **Supported Methods:** Fortify TOTP (`two_factor_confirmed_at`) and WebAuthn Passkeys (`passkeys` table).
- **Privileged Enforcement (`EnsureMfaEnrolled`):** Users with `mfa_enforced = true` or privileged roles (`System Administrator`, `Security Administrator`, `Executive Approver`, `Finance Approver`, `Credit Committee Approver`, `Compliance Officer`) are redirected to `/settings/security` until MFA is enrolled.
- **Recovery:** Fortify recovery codes remain hidden (`#[Hidden]`) and encrypted by Fortify; administrative resets require `password.confirm` and audit logging.

## Related
- [[Authentication Implementation]]
- [[Administrator Provisioning Guide]]
