---
doc_id: DOC-P3-AUD-001
title: Audit Logging Implementation
tags: [finex, phase-3, audit, security]
status: active
version: 1.0
---

# Audit Logging Implementation

- **Tables:** `audit_logs` and `security_events` (with `nullOnDelete()` on user FKs so historical logs survive test/account cleanup).
- **Application-Level Append-Only:** `AuditLog::updating` and `AuditLog::deleting` throw `LogicException`; `AuditLogPolicy` returns `false` for `update` and `delete`.
- **Redaction (`AuditLogger::redact`):** Automatically replaces `password`, `token`, `secret`, `recovery_codes`, `activation_token`, `private_key`, and `api_key` with `[REDACTED]`.
- **Limitation:** Application-level `LogicException` guards do not prevent direct SQL `UPDATE`/`DELETE` by a DBA; future production hardening should add database-level privilege separation and cryptographic hash chaining.

## Related
- [[Security Test Report]]
- [[Multi-Layer Security Architecture]]
