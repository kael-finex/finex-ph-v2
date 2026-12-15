---
doc_id: DOC-SEC-PRE-001
title: Preliminary Security Requirements
tags: [finex, phase-1, security]
status: proposed
version: 1.0
---

# Preliminary Security Requirements (10-Layer Defense-in-Depth)

| Sec ID | Layer | Requirement | Status |
|---|---|---|---|
| `SEC-0001` | L1 Network | HTTPS/TLS, firewall restrictions, private `127.0.0.1`/VPC DB & Redis bindings, environment isolation. | PROPOSED |
| `SEC-0002` | L2 Apache | Laravel `public/` document root, disable `Indexes` & `ExecCGI`, security headers, request limits. | PROPOSED |
| `SEC-0003` | L3 Auth | Fortify + Passkeys + 2FA, login rate limiting, password confirmation, evaluate disabling public self-registration. | PROPOSED |
| `SEC-0004` | L4 AuthZ | Spatie Permission + Policies/Gates, backend deny-by-default across role/dept/record/field/document/action. | PROPOSED |
| `SEC-0005` | L5 App | CSRF, XSS, SQLi, IDOR prevention, server-side validation, secure file upload & malware scan strategy. | PROPOSED |
| `SEC-0006` | L6 Financial | DB transactions, idempotency, concurrency locks, maker-checker, controlled reversals. | PROPOSED |
| `SEC-0007` | L7 Data | Classification, encryption in transit/at rest, field masking, private storage, signed/authorized downloads. | PROPOSED |
| `SEC-0008` | L8 WebSocket | Authenticated private Reverb channels, dept/record scoping, minimal payloads, no financial docs in broadcasts. | PROPOSED |
| `SEC-0009` | L9 Audit | Immutable audit logs for auth, failed logins, permissions, transitions, approvals, exports, financial events. | PROPOSED |
| `SEC-0010` | L10 DR | Encrypted DB & document backups, tested restores (`RPO/RTO/retention: PENDING VERIFICATION`). | PENDING VERIFICATION |

## Related
- [[Security Principles]]
- [[Security Requirements Matrix]]
- [[Threat Model]]
