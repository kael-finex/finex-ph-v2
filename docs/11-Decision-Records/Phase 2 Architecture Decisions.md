---
doc_id: DOC-P2-ADR-001
title: Phase 2 Architecture Decisions
tags: [finex, phase-2, adr]
status: proposed
version: 1.0
---

# Phase 2 Architecture Decision Records (ADRs)

| ADR ID | Topic | Decision | Status |
|---|---|---|---|
| `ADR-0013` | Modular Monolith | Single Laravel 13 + Inertia v3 deployable with 20 bounded domains | PROPOSED (Confirmed direction) |
| `ADR-0014` | Inertia Preservation | Keep Inertia.js v3 + React 19 + Wayfinder; no separate REST API split | PROPOSED |
| `ADR-0015` | Domain Boundaries | Consolidate 45 logical modules into 20 acyclic domains | PROPOSED |
| `ADR-0016` | MariaDB vs Oracle MySQL | Use MariaDB 11.8.10 in dev; align prod engine (`Q-0058`) before Phase 3 | PROPOSED (`Q-0058`) |
| `ADR-0017` | Database Identifier Strategy | `BIGINT UNSIGNED` PK + `CHAR(36)` UUID public identifiers | PROPOSED |
| `ADR-0018` | Monetary Precision | `DECIMAL(15,2)` currency, `DECIMAL(19,4)` rates; never `FLOAT`/`DOUBLE` | PROPOSED |
| `ADR-0019` | Financial Transaction Integrity | `DB::transaction()`, `UQ(idempotency_key)`, `FOR UPDATE`, reversals only | PROPOSED |
| `ADR-0020` | Workflow Versioning | Pin active `workflow_instances` to their starting `workflow_version_id` | PROPOSED |
| `ADR-0021` | RBAC Implementation | Spatie Laravel Permission + Policies + Gates + SoD guards | PROPOSED |
| `ADR-0022` | Authentication Policy | Fortify + Passkeys + 2FA; evaluate disabling public self-registration | PROPOSED |
| `ADR-0023` | Redis Driver | `predis/predis` initial client (`phpredis` optional on Linux) | PROPOSED (`Q-0060`) |
| `ADR-0024` | Queue Worker Strategy | `queue:work` on Windows dev; Laravel Horizon on Linux prod | PROPOSED |
| `ADR-0025` | Reverb Architecture | Private channels + `ShouldBroadcastAfterCommit` + minimal payloads | PROPOSED |
| `ADR-0026` | Document Storage | Private non-public disk + SHA-256 + quarantine malware scan + audit | PROPOSED |
| `ADR-0027` | Audit Logging | Immutable append-only `audit_logs` table | PROPOSED |
| `ADR-0028` | Deployment Environment | Apache + PHP-FPM + Linux prod target (`Q-0059`) | PROPOSED (`Q-0059`) |
| `ADR-0029` | Data Privacy | Field masking, private storage, no PII in Graphify/WebSockets/AI | PROPOSED |
| `ADR-0030` | Backup and Recovery | Daily encrypted DB + doc backups; quarterly restore drills (`Q-0064`) | PROPOSED (`Q-0064`) |

## Related
- [[Decision Log]]
- [[Phase 1 Architecture Decisions]]
- [[Domain Architecture]]
