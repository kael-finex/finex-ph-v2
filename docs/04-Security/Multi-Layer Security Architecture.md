---
doc_id: DOC-P2-SEC-15
title: Multi-Layer Security Architecture
tags: [finex, phase-2, security]
status: proposed
version: 1.0
---

# Multi-Layer Security Architecture (15 Layers)

| # | Layer | Controls & Threat Mitigations |
|---|---|---|
| 1 | **Network** | TLS 1.2/1.3, Windows/Linux Firewall enabled, MariaDB (`127.0.0.1:3306`) & Redis (`127.0.0.1:6379`) loopback/VPC-only. |
| 2 | **Apache** | DocumentRoot `Finex/public`; remove `Indexes` & `ExecCGI` from `envkit-apache.conf`; bind `127.0.0.1` locally; add CSP/HSTS/X-Frame-Options/X-Content-Type-Options. |
| 3 | **Authentication** | Fortify + Passkeys + 2FA + `RequirePassword` + login throttling. **Enterprise Review:** Disable public self-registration (`Features::registration()`) and restore email verification or admin-provisioned onboarding before production. |
| 4 | **Authorization** | Spatie Permission + Policies + Gates across all 10 levels (prevents IDOR, broken access control, privilege escalation). |
| 5 | **Application** | Laravel CSRF tokens, React auto-escaping + CSP (XSS), Eloquent parameter binding (SQLi), FormRequest validation, explicit `$fillable` (mass assignment). |
| 6 | **Database** | Least-privilege DB user, `STRICT_ALL_TABLES` / `strict => true`, `RESTRICT` FKs, TLS DB connections in production. |
| 7 | **Financial Transactions** | `DB::transaction()`, `UQ(idempotency_key)`, `SELECT ... FOR UPDATE` (race conditions), maker-checker, immutable ledger + reversals. |
| 8 | **Document Storage** | Private non-public disk, MIME/size validation, malware scan hook, SHA-256 hashes, authorized streaming downloads. |
| 9 | **Redis** | Loopback/private bind, `AUTH` password in production, TLS if networked, never used as financial source of truth. |
| 10 | **WebSockets** | Reverb private channels, `routes/channels.php` auth, origin check, minimal non-PII payloads, `ShouldBroadcastAfterCommit`. |
| 11 | **Audit Logging** | Immutable append-only `audit_logs` for auth, failures, role/permission changes, transitions, approvals, downloads, exports, financial events. |
| 12 | **Monitoring** | Failed login alerts, SLA breach alerts, failed job alerts, anomaly tracking for insider threats. |
| 13 | **Backup & Recovery** | Automated encrypted MariaDB/MySQL dumps + private document backups; periodic restore drills (`RPO/RTO: Q-0064`). |
| 14 | **Deployment** | `APP_DEBUG=false`, `APP_ENV=production`, secret rotation, zero `.env` or keys in Git. |
| 15 | **Data Privacy** | PII/financial data classification, field masking, no confidential data in Graphify or external AI. |

## Related
- [[Security Readiness Report]]
- [[Authorization Architecture]]
- [[Threat Model]]


## Phase 8.3.2 implementation update (2026-12-16)

Universal Developer authorization removed. Technical negative rules supplement effective RBAC; canonical Opportunity/document scope and HR/CI projections apply server-side. Clean-only evidence gates and shared readiness are domain invariants. Minimal sync occurs after commit; rollback emits nothing. See [[Phase 8.3.2 Security Remediation Report]].
