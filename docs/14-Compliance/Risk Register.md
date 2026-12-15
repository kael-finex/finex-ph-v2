---
title: Risk Register
tags: [finex, risk, compliance]
status: active
---

# Risk Register

| ID | Risk | Impact | Mitigation | Status |
|---|---|---|---|---|
| R-01 | PowerShell ExecutionPolicy blocks `.ps1` shims (e.g., `npm.ps1`) | Medium | Use `npm.cmd` in scripts and document in [[Installation Guide]] | Mitigated |
| R-02 | Confidential borrower data indexed by AI or Git | High | Strict `.gitignore` exclusions + `AGENTS.md` rules + Graphify exclusions | Active |
| R-03 | Unintended service port conflicts on Windows | Medium | Verify port ownership before starting services; never kill existing services | Mitigated |
| R-04 | Self-approval or duplicate financial transactions | Critical | Enforce SoD, DB transactions, and idempotency keys in Phase 1+ | Planned |
| R-05 | Laravel Horizon incompatible with native Windows PHP (`ext-pcntl`/`ext-posix` missing) | High | Run Horizon workers in WSL2 or Docker in Phase 1+ | Identified |
| R-06 | Apache `envkit-apache.conf` has `Indexes` and `ExecCGI` on `finex.test` | Medium | Harden vhost options (`-Indexes`) before non-local exposure | Identified |

## Related
- [[Home]]
- [[Security Principles]]
- [[RBAC Principles]]
