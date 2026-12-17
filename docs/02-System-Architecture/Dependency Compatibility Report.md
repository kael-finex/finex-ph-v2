---
title: Dependency Compatibility Report
tags: [finex, audit, compatibility, dependencies]
status: complete
---

# Dependency Compatibility Report

## Verified Versions
- **Backend:** PHP `8.5.13` (NTS VC2022 x64), Laravel `13.17`, Composer `2.11.3`
- **Frontend:** Node.js `v26.4.0`, npm `11.17.0`, React `19.2.0`, TypeScript `5.7.2`, Inertia `^3.0.0`
- **Services:** Apache `2.4.68`, MariaDB `11.8.10`, Redis `7.4.2`

## Compatibility Findings & Risks

### 0. Dependency security remediation (2026-12-17)
- The previously reported high-severity Guzzle advisory `PKSA-m2sm-vwsc-j9wy` affected Guzzle `8.7.0` and was resolved with the compatible lock-file update to Guzzle `8.8.1` (and PSR-7 `3.7.0`).
- The affected Symfony components were updated from `8.2.1` to `8.2.2` (`error-handler`, `http-foundation`, `http-kernel`, `mailer`, `mime`, `routing`, and `serializer`).
- `composer audit --no-interaction` now reports no advisories. No audit suppression, TLS weakening, or unrelated major-version upgrade was used.

### 1. Laravel Horizon on Native Windows PHP (High Risk)
- `php -m` confirms `ext-pcntl` and `ext-posix` are **not available** on native Windows PHP `8.5.13`.
- **Impact:** Laravel Horizon requires `pcntl` and `posix` and **cannot run natively on Windows PHP**.
- **Recommendation:** Run Horizon workers inside **WSL2** or **Docker** (both already present on the host) during Phase 1+, or use standard `php artisan queue:work` for simple local testing.

### 2. PHP Redis Extension (Medium Risk)
- `php -m` shows `phpredis` (`ext-redis`) is not currently loaded in `envkit` PHP `8.5.13`.
- **Impact:** Redis `7.4.2` is running on `127.0.0.1:6379`, but PHP cannot use the `phpredis` driver until either `predis/predis` is installed in Phase 1+ or `php_redis.dll` is enabled.

### 3. Node.js v26.4.0 vs Node.js LTS (Low / Medium Risk)
- `Node.js v26.4.0` is a current/non-LTS release; `npm run types:check` works today, but enterprise teams typically standardize on **Node.js LTS** (e.g., v22/v24 LTS) for predictable native addon (`rollup`, `lightningcss`, `tailwindcss/oxide`) ABI compatibility.
- *No runtime replacement performed in Phase 0 without approval.*

### 4. MariaDB 11.8.10 vs Oracle MySQL 8.x/8.4 (Informational / Medium)
- `envkit` provides **MariaDB 11.8.10** under `DB_CONNECTION=mysql`.
- **Differences relevant to Finex:**
  - `JSON` is an alias for `LONGTEXT` with `JSON_VALID()` in MariaDB (vs native binary JSON in Oracle MySQL); Laravel JSON casts work, but raw SQL JSON path syntax/functions differ slightly.
  - Sequence/lock behavior, `CHECK` constraints, and default `sql_mode` / `utf8mb4` collations (`utf8mb4_unicode_ci` vs `utf8mb4_0900_ai_ci`) should be tested consistently if production targets Oracle MySQL.
  - Recommended: standardize production & CI on the same engine (MariaDB 11.8 or MySQL 8.4) before Phase 1 migrations.

### 5. Laravel Reverb & RBAC (Compatible)
- `sockets`, `openssl`, `mbstring`, `pdo_mysql`, `sodium`, and `bcmath` are all loaded in PHP `8.5.13` — compatible with **Laravel Reverb**, **Laravel Sanctum**, and **Spatie Laravel Permission** in Phase 1+.

### 6. Graphify MCP Python Version (Resolved)
- `uv run` without `--python 3.12` attempted Python 3.14/3.15 wheel builds for `tree-sitter==0.25.2` and failed without MSVC Build Tools. Pinning `--python 3.12` in `mcp_config.json` resolves this cleanly.

## Related
- [[Home]]
- [[Technology Stack]]
- [[Existing Application Audit]]
- [[Phase 1 Preparation]]
