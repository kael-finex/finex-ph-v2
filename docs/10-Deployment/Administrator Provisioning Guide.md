---
doc_id: DOC-P3-PROV-001
title: Administrator Provisioning Guide
tags: [finex, phase-3, admin, guide]
status: active
version: 1.0
---

# Administrator Provisioning Guide

Run the interactive Artisan command from `C:\Users\it\Documents\Sites\Finex`:

```cmd
php artisan finex:provision-admin
```

- Prompts interactively for display name, email, and hidden strong password (min 12 chars, mixed case, numbers, symbols).
- Assigns `System Administrator` role, primary `DEPT-IT` membership, `mfa_enforced = true`, and logs `admin.provisioned_cli` to `audit_logs`.
- Requires TOTP or Passkey enrollment on first sign-in (`EnsureMfaEnrolled`).

## Related
- [[Authentication Implementation]]
- [[MFA Implementation]]
