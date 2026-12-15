---
doc_id: DOC-ADR-PH1-001
title: Phase 1 Architecture Decisions
tags: [finex, phase-1, adr]
status: proposed
version: 1.0
---

# Phase 1 Proposed Architecture Decisions

| ADR ID | Decision | Rationale | Status |
|---|---|---|---|
| `ADR-0007` | Retain Inertia.js v3 + React 19 modular monolith with Wayfinder | Matches existing starter kit; avoids unnecessary REST API split | PROPOSED |
| `ADR-0008` | Use Laravel Fortify + existing Passkeys + 2FA for authentication | Already installed and verified in Phase 0 | PROPOSED |
| `ADR-0009` | Use Spatie Laravel Permission + Laravel Policies & Gates for RBAC/SoD | Approved stack for multi-layer backend authorization | PROPOSED |
| `ADR-0010` | Use Laravel Reverb + Echo + Predis + standard queue workers on Windows dev (Horizon on Linux) | Resolves Windows `ext-pcntl`/`ext-posix` and `ext-redis` constraints | PROPOSED |
| `ADR-0011` | Use MariaDB 11.8.10 for local dev; finalize production DB before Phase 2 | Preserves working `envkit` DB; avoids premature engine switch | PROPOSED |
| `ADR-0012` | Use Apache 2.4.68 (`public/` root), Obsidian (`docs/`), and Graphify (`graphify-out/`) | Preserves Phase 0 infrastructure and knowledge workflow | PROPOSED |

## Related
- [[Decision Log]]
- [[Technology Stack]]
- [[Dependency Compatibility Report]]
