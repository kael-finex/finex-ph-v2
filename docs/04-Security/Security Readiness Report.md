---
title: Security Readiness Report
tags: [finex, security, audit]
status: complete
---

# Security Readiness Report

## Summary by Severity

### Critical / High
- **None identified** in the current Phase 0 baseline.
- `composer audit` (`No security vulnerability advisories found`) and `npm.cmd audit --omit=dev` (`found 0 vulnerabilities`) both passed.

### Medium
1. **Apache Virtual Host Directives (`envkit-apache.conf`)**
   - `finex.test` (`DocumentRoot "C:/Users/it/Documents/Sites/Finex/public"`) is configured with `Options Indexes FollowSymLinks ExecCGI`. `Indexes` (directory browsing) and `ExecCGI` should be removed (`Options -Indexes +FollowSymLinks`) for stricter hardening.
2. **Apache All-Interface Binding**
   - `httpd.conf` binds `Listen 0.0.0.0:80` and `Listen 0.0.0.0:443`. Windows Firewall is enabled (`Domain`, `Private`, `Public` = `True`), which mitigates external exposure, but binding to `127.0.0.1` is safer for local-only dev.
3. **`APP_DEBUG=true` in `.env`**
   - Expected for `APP_ENV=local`, but must be enforced as `APP_DEBUG=false` in staging/production.

### Low
1. **PowerShell `ExecutionPolicy` (`Restricted`)**
   - Blocks `.ps1` shims (`npm.ps1`, `verify-environment.ps1`). Mitigated via `npm.cmd` and `scripts/verify-environment.cmd` without bypassing system security policies.

### Informational
1. **Document Root:** Verified as `C:/Users/it/Documents/Sites/Finex/public` for `finex.test` (HTTP `:80` and HTTPS `:443`).
2. **Database & Redis Binding:** MariaDB (`127.0.0.1:3306`) and Redis (`127.0.0.1:6379`) are bound to loopback only.
3. **Git & Graphify Exclusions:** `.gitignore` excludes `.env*`, keys/certs, dumps, confidential/borrower/financial folders, `.obsidian/workspace*.json`, and `graphify-out/`. Graphify indexes only non-confidential `docs/`.
4. **Authentication Baseline:** Fortify + Passkeys + 2FA + `MustVerifyEmail` + `RequirePassword` + rate-limited password updates (`throttle:6,1`) + `#[Hidden]` sensitive attributes on `User`.
5. **Obsidian Vault:** Community plugins disabled (`[]` in `community-plugins.json`).

## Related
- [[Home]]
- [[Security Principles]]
- [[Risk Register]]
- [[Existing Application Audit]]
