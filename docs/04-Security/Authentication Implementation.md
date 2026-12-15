---
doc_id: DOC-P3-AUTH-001
title: Authentication Implementation
tags: [finex, phase-3, auth, fortify]
status: active
version: 1.0
---

# Authentication Implementation

- **Stack:** Laravel Fortify + Passkeys (`@laravel/passkeys`) + Two-Factor Authentication (`TwoFactorAuthenticatable`).
- **Public Registration Disabled:** `Features::registration()` commented out in `config/fortify.php`; `/register` returns `404` and `register.tsx` displays internal provisioning notice.
- **Email Verification Disabled:** `Features::emailVerification()` removed for internal admin-provisioned accounts; replaced by single-use expiring activation tokens.
- **Middleware:** `EnsureActiveAccount`, `EnsurePasswordChanged`, `EnsureMfaEnrolled`, `SecurityHeadersMiddleware`.

## Related
- [[Account Lifecycle]]
- [[MFA Implementation]]
- [[Administrator Provisioning Guide]]
